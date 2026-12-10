<?php

namespace App\Http\Controllers;

use App\Models\Offer;
use App\Models\OfferNegotiation;
use App\Models\Property;
use App\Models\Transaction;
use App\Services\AuditLogger;
use App\Services\Notifier;
use Illuminate\Contracts\View\View;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class OfferController extends Controller
{
    public function __construct(
        private readonly AuditLogger $audit,
        private readonly Notifier $notifier,
    ) {}

    // ------------------------------------------------------------------
    // BUYER
    // ------------------------------------------------------------------

    public function mine(Request $request): View
    {
        $user = $request->user();
        abort_unless($user->hasRole('BUYER') && ! $user->isAgent() && ! $user->isAdmin(), 403, 'Halaman ini hanya untuk Pembeli.');

        $this->expireDueOffersForUser($user->id, 'buyer_id');

        $offers = Offer::with(['property', 'negotiations'])
            ->where('buyer_id', $user->id)
            ->orderByDesc('created_at')
            ->paginate(15);

        return view('offers.mine', compact('offers'));
    }

    public function store(Request $request, Property $property): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user->hasRole('BUYER') && ! $user->isAgent() && ! $user->isAdmin(), 403, 'Hanya Pembeli yang dapat mengajukan penawaran.');

        $validated = $request->validate([
            'offer_price' => ['required', 'numeric', 'min:1', 'max:9999999999999.99'],
        ], [
            'offer_price.required' => 'Nominal penawaran wajib diisi.',
            'offer_price.numeric' => 'Nominal penawaran harus berupa angka.',
            'offer_price.min' => 'Nominal penawaran harus lebih dari 0.',
            'offer_price.max' => 'Nominal penawaran terlalu besar.',
        ]);

        $result = DB::transaction(function () use ($user, $property, $validated) {
            $locked = Property::whereKey($property->id)->lockForUpdate()->first();

            if (! $locked || $locked->status !== 'AVAILABLE') return ['status' => 'unavailable'];
            if ((int) $locked->seller_id === (int) $user->id) return ['status' => 'own'];

            $hasActive = Offer::where('property_id', $locked->id)
                ->where('buyer_id', $user->id)
                ->whereIn('status', [Offer::STATUS_SUBMITTED, Offer::STATUS_COUNTERED])
                ->where('expires_at', '>', now())
                ->exists();

            if ($hasActive) return ['status' => 'duplicate'];

            $offer = Offer::create([
                'property_id' => $locked->id,
                'buyer_id' => $user->id,
                'offer_price' => $validated['offer_price'],
                'status' => Offer::STATUS_SUBMITTED,
                'expires_at' => now()->addHours(Offer::VALIDITY_HOURS),
            ]);

            // Catat riwayat pertama
            OfferNegotiation::create([
                'offer_id' => $offer->id,
                'actor_id' => $user->id,
                'actor_role' => 'BUYER',
                'price' => $validated['offer_price'],
            ]);

            return ['status' => 'ok', 'offer' => $offer, 'property' => $locked];
        });

        if ($result['status'] !== 'ok') {
            $message = match ($result['status']) {
                'unavailable' => 'Listing ini sudah tidak tersedia untuk ditawar.',
                'own' => 'Anda tidak dapat menawar listing milik sendiri.',
                'duplicate' => 'Anda masih memiliki penawaran yang menunggu untuk listing ini.',
                default => 'Anda masih memiliki penawaran yang menunggu untuk listing ini.',
            };
            return back()->with('error', $message);
        }

        $offer = $result['offer'];
        $this->audit->log('OFFER_SUBMITTED', null, $user->id, null, null, ['offer_id' => $offer->id, 'offer_price' => $offer->offer_price], $request->ip());
        $this->notifier->offerReceived($offer, $result['property'], $user);

        return redirect()->route('offers.mine')->with('success', 'Penawaran terkirim. Penjual akan menanggapinya.');
    }

    public function withdraw(Request $request, Offer $offer): RedirectResponse
    {
        $user = $request->user();
        abort_unless((int) $offer->buyer_id === (int) $user->id, 403, 'Penawaran ini bukan milik Anda.');

        $result = DB::transaction(function () use ($offer, $user) {
            $property = Property::whereKey($offer->property_id)->lockForUpdate()->first();
            $locked = $property ? Offer::whereKey($offer->id)->lockForUpdate()->first() : null;

            if (! $locked || ! $property || (int) $locked->buyer_id !== (int) $user->id) return ['status' => 'forbidden'];
            if (! $locked->isActive()) {
                if (in_array($locked->status, [Offer::STATUS_SUBMITTED, Offer::STATUS_COUNTERED], true)) {
                    $locked->update(['status' => Offer::STATUS_EXPIRED]);
                    return ['status' => 'expired', 'offer' => $locked, 'property' => $property];
                }
                return ['status' => 'processed'];
            }
            if (! in_array($locked->status, [Offer::STATUS_SUBMITTED, Offer::STATUS_COUNTERED], true)) return ['status' => 'processed'];

            $declinedCounter = $locked->status === Offer::STATUS_COUNTERED;
            $locked->update(['status' => $declinedCounter ? Offer::STATUS_REJECTED : Offer::STATUS_WITHDRAWN]);

            return ['status' => $declinedCounter ? 'counter-declined' : 'ok', 'offer' => $locked, 'property' => $property];
        });

        if ($result['status'] === 'forbidden') abort(403, 'Penawaran ini bukan milik Anda.');
        if ($result['status'] === 'processed') return back()->with('error', 'Penawaran ini sudah diproses dan tidak bisa dibatalkan.');
        
        if ($result['status'] === 'expired') {
            $this->audit->log('OFFER_EXPIRED', null, $user->id, null, ['offer_id' => $offer->id, 'status' => $offer->status], ['offer_id' => $offer->id, 'status' => Offer::STATUS_EXPIRED], $request->ip());
            $this->notifier->offerExpired($result['offer'], $result['property']);
            return back()->with('error', 'Masa berlaku penawaran sudah berakhir.');
        }

        if ($result['status'] === 'counter-declined') {
            $this->audit->log('OFFER_COUNTER_DECLINED', null, $user->id, null, ['offer_id' => $offer->id, 'status' => Offer::STATUS_COUNTERED], ['offer_id' => $offer->id, 'status' => Offer::STATUS_REJECTED], $request->ip());
            $this->notifier->offerCounterDeclined($result['offer'], $result['property']);
            return back()->with('success', 'Tawaran balik ditolak.');
        }

        $this->audit->log('OFFER_WITHDRAWN', null, $user->id, null, ['offer_id' => $offer->id, 'status' => $offer->status], ['offer_id' => $offer->id, 'status' => Offer::STATUS_WITHDRAWN], $request->ip());
        $property = $result['property'];
        if ($property) $this->notifier->offerWithdrawn($result['offer'], $property, $user);

        return back()->with('success', 'Penawaran dibatalkan.');
    }

    // --- METHOD BARU: Buyer Menawar Balik ---
    public function buyerCounter(Request $request, Offer $offer): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user->hasRole('BUYER') && !$user->isAgent() && !$user->isAdmin(), 403);

        $validated = $request->validate([
            'counter_price' => ['required', 'numeric', 'min:1', 'max:9999999999999.99'],
        ]);

        $result = DB::transaction(function () use ($offer, $user, $validated) {
            $locked = Offer::whereKey($offer->id)->lockForUpdate()->first();
            
            if (!$locked || (int)$locked->buyer_id !== (int)$user->id) return ['status' => 'forbidden'];
            if ($locked->status !== Offer::STATUS_COUNTERED) return ['status' => 'processed'];

            OfferNegotiation::create([
                'offer_id' => $locked->id,
                'actor_id' => $user->id,
                'actor_role' => 'BUYER',
                'price' => $validated['counter_price'],
            ]);

            $locked->update([
                'offer_price' => $validated['counter_price'],
                'counter_price' => null,
                'status' => Offer::STATUS_SUBMITTED,
                'expires_at' => now()->addHours(Offer::VALIDITY_HOURS),
            ]);

            return ['status' => 'ok', 'offer' => $locked];
        });

        if ($result['status'] !== 'ok') return back()->with('error', 'Gagal menawar balik. Status penawaran mungkin sudah berubah.');
        
        $this->audit->log('OFFER_BUYER_COUNTERED', null, $user->id, null, null, ['offer_id' => $offer->id, 'new_price' => $validated['counter_price']], $request->ip());
        
        return back()->with('success', 'Tawaran balik terkirim ke Penjual.');
    }

    // ------------------------------------------------------------------
    // SELLER
    // ------------------------------------------------------------------

    public function received(Request $request): View
    {
        $user = $request->user();
        abort_unless($user->isSeller(), 403, 'Halaman ini hanya untuk Seller.');

        $offers = Offer::with(['property', 'buyer', 'negotiations'])
            ->whereHas('property', fn ($q) => $q->where('seller_id', $user->id))
            ->orderByRaw("FIELD(status, 'SUBMITTED', 'COUNTERED', 'ACCEPTED', 'REJECTED', 'WITHDRAWN', 'EXPIRED')")
            ->orderByDesc('created_at')
            ->paginate(15);

        return view('offers.received', compact('offers'));
    }

    public function counter(Request $request, Offer $offer): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user->isSeller() && ! $user->isAgent() && ! $user->isAdmin(), 403, 'Hanya Seller yang dapat mengajukan tawaran balik.');

        $validated = $request->validate([
            'counter_price' => ['required', 'numeric', 'min:1', 'max:9999999999999.99'],
        ]);

        $result = DB::transaction(function () use ($offer, $user, $validated): array {
            $property = Property::whereKey($offer->property_id)->lockForUpdate()->first();
            $locked = $property ? Offer::whereKey($offer->id)->lockForUpdate()->first() : null;

            if (! $locked || ! $property || (int) $property->seller_id !== (int) $user->id) return ['status' => 'forbidden'];
            if ($locked->status !== Offer::STATUS_SUBMITTED) return ['status' => 'processed'];
            
            if (! $locked->isActive()) {
                $locked->update(['status' => Offer::STATUS_EXPIRED]);
                return ['status' => 'expired', 'offer' => $locked, 'property' => $property];
            }
            if ($property->status !== 'AVAILABLE') return ['status' => 'unavailable'];

            OfferNegotiation::create([
                'offer_id' => $locked->id,
                'actor_id' => $user->id,
                'actor_role' => 'SELLER',
                'price' => $validated['counter_price'],
            ]);

            $locked->update([
                'counter_price' => $validated['counter_price'],
                'status' => Offer::STATUS_COUNTERED,
                'expires_at' => now()->addHours(Offer::VALIDITY_HOURS),
            ]);

            return ['status' => 'ok', 'offer' => $locked, 'property' => $property];
        });

        if ($result['status'] === 'forbidden') abort(403, 'Penawaran ini bukan untuk listing Anda.');

        if ($result['status'] !== 'ok') {
            if ($result['status'] === 'expired') {
                $this->audit->log('OFFER_EXPIRED', null, $user->id, null, ['offer_id' => $offer->id], ['offer_id' => $offer->id, 'status' => Offer::STATUS_EXPIRED], $request->ip());
                $this->notifier->offerExpired($result['offer'], $result['property']);
                return back()->with('error', 'Masa berlaku penawaran sudah berakhir.');
            }
            return back()->with('error', 'Penawaran ini sudah diproses atau listing tidak lagi tersedia.');
        }

        $this->audit->log('OFFER_COUNTERED', null, $user->id, null, ['offer_id' => $offer->id, 'offer_price' => $offer->offer_price], ['offer_id' => $offer->id, 'counter_price' => $result['offer']->counter_price], $request->ip());
        $this->notifier->offerCountered($result['offer'], $result['property']);

        return back()->with('success', 'Tawar-balik dikirim. Pembeli memiliki waktu 72 jam untuk menanggapi.');
    }

    private function expireDueOffersForUser(int $userId, string $partyColumn): void
    {
        $offers = Offer::query()
            ->whereIn('status', [Offer::STATUS_SUBMITTED, Offer::STATUS_COUNTERED])
            ->where('expires_at', '<=', now())
            ->where(function ($query) use ($partyColumn, $userId): void {
                if ($partyColumn === 'buyer_id') { $query->where('buyer_id', $userId); return; }
                $query->whereHas('property', fn ($propertyQuery) => $propertyQuery->where('seller_id', $userId));
            })
            ->with('property')->orderBy('id')->limit(100)->get();

        foreach ($offers as $offer) {
            $expiredResult = DB::transaction(function () use ($offer, $partyColumn, $userId): ?array {
                $property = Property::whereKey($offer->property_id)->lockForUpdate()->first();
                $locked = $property ? Offer::whereKey($offer->id)->lockForUpdate()->first() : null;

                if (! $locked || ! $property || ! in_array($locked->status, [Offer::STATUS_SUBMITTED, Offer::STATUS_COUNTERED], true) || $locked->expires_at?->isFuture()) return null;

                $belongsToUser = $partyColumn === 'buyer_id' ? (int) $locked->buyer_id === $userId : (int) $property->seller_id === $userId;
                if (! $belongsToUser) return null;

                $previousStatus = $locked->status;
                $locked->update(['status' => Offer::STATUS_EXPIRED]);

                return ['offer' => $locked->setRelation('property', $property), 'previous_status' => $previousStatus];
            });

            if (! $expiredResult) continue;

            $expired = $expiredResult['offer'];
            $this->audit->log('OFFER_EXPIRED', null, $userId, null, ['offer_id' => $expired->id, 'status' => $expiredResult['previous_status']], ['offer_id' => $expired->id, 'status' => Offer::STATUS_EXPIRED], request()->ip());

            if ($expired->property) $this->notifier->offerExpired($expired, $expired->property);
        }
    }

    public function accept(Request $request, Offer $offer): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user->isSeller() && ! $user->isAgent() && ! $user->isAdmin(), 403, 'Hanya Seller yang dapat menerima penawaran.');
        return $this->acceptOffer($request, $offer, false);
    }

    public function acceptCounter(Request $request, Offer $offer): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user->hasRole('BUYER') && ! $user->isAgent() && ! $user->isAdmin(), 403, 'Hanya Pembeli yang dapat menerima tawaran balik.');
        return $this->acceptOffer($request, $offer, true);
    }

    private function acceptOffer(Request $request, Offer $offer, bool $counterAcceptance): RedirectResponse
    {
        $user = $request->user();
        try {
            $result = DB::transaction(function () use ($offer, $user, $counterAcceptance) {
                $property = Property::whereKey($offer->property_id)->lockForUpdate()->first();
                $locked = $property ? Offer::whereKey($offer->id)->lockForUpdate()->first() : null;

                $isAuthorizedParty = $counterAcceptance ? (int) $locked?->buyer_id === (int) $user->id : (int) $property?->seller_id === (int) $user->id;
                if (! $locked || ! $property || ! $isAuthorizedParty) return ['status' => 'forbidden'];

                $expectedStatus = $counterAcceptance ? Offer::STATUS_COUNTERED : Offer::STATUS_SUBMITTED;
                if ($locked->status !== $expectedStatus) return ['status' => 'processed'];

                if (! $locked->isActive()) {
                    $previousStatus = $locked->status;
                    $locked->update(['status' => Offer::STATUS_EXPIRED]);
                    return ['status' => 'expired', 'offer' => $locked, 'property' => $property, 'previous_status' => $previousStatus];
                }

                if ($counterAcceptance && (float) $locked->counter_price <= 0) return ['status' => 'invalid_counter'];
                if ($property->status !== 'AVAILABLE') return ['status' => 'unavailable'];
                if (! $property->agent_id) return ['status' => 'no_agent'];

                // Catat riwayat final
                OfferNegotiation::create([
                    'offer_id' => $locked->id,
                    'actor_id' => $user->id,
                    'actor_role' => $counterAcceptance ? 'BUYER' : 'SELLER',
                    'price' => $counterAcceptance ? $locked->counter_price : $locked->offer_price,
                ]);

                $transaction = Transaction::create([
                    'property_id' => $property->id,
                    'buyer_id' => $locked->buyer_id,
                    'seller_id' => $property->seller_id,
                    'agent_id' => $property->agent_id,
                    'agreed_price' => $counterAcceptance ? $locked->counter_price : $locked->offer_price,
                    'status' => Transaction::STATUS_AWAITING_ESCROW,
                ]);

                $locked->update(['status' => Offer::STATUS_ACCEPTED]);

                $otherOffers = Offer::where('property_id', $property->id)->where('id', '!=', $locked->id)->whereIn('status', [Offer::STATUS_SUBMITTED, Offer::STATUS_COUNTERED])->get();
                foreach ($otherOffers as $otherOffer) {
                    $otherOffer->update(['status' => $otherOffer->expires_at?->isPast() ? Offer::STATUS_EXPIRED : Offer::STATUS_REJECTED]);
                }

                $property->update(['status' => 'RESERVED']);

                return ['status' => 'ok', 'transaction' => $transaction, 'property' => $property, 'offer' => $locked, 'other_offers' => $otherOffers];
            });
        } catch (QueryException $e) {
            report($e);
            return back()->with('error', 'Transaksi gagal dibuat. Silakan coba lagi.');
        }

        if ($result['status'] === 'forbidden') abort(403, $counterAcceptance ? 'Tawaran balik ini bukan untuk Anda.' : 'Penawaran ini bukan untuk listing Anda.');

        if ($result['status'] === 'expired') {
            $this->audit->log('OFFER_EXPIRED', null, $user->id, null, ['offer_id' => $offer->id, 'status' => $result['previous_status']], ['offer_id' => $offer->id, 'status' => Offer::STATUS_EXPIRED], $request->ip());
            $this->notifier->offerExpired($result['offer'], $result['property']);
            return back()->with('error', 'Masa berlaku penawaran sudah berakhir.');
        }

        if ($result['status'] !== 'ok') {
            $message = match ($result['status']) {
                'processed' => 'Penawaran ini sudah diproses.',
                'unavailable' => 'Listing tidak lagi berstatus tayang, penawaran tidak bisa diterima.',
                'invalid_counter' => 'Harga tawar-balik tidak valid. Hubungi penjual.',
                default => 'Listing ini belum memiliki agent. Hubungi admin.',
            };
            return back()->with('error', $message);
        }

        $transaction = $result['transaction'];
        $property = $result['property'];
        $accepted = $result['offer'];

        $this->audit->log('OFFER_ACCEPTED', $transaction->id, $user->id, null, ['offer_id' => $accepted->id], ['offer_id' => $accepted->id, 'transaction_id' => $transaction->id, 'agreed_price' => $transaction->agreed_price], $request->ip());
        $this->audit->log('TRANSACTION_CREATED', $transaction->id, $user->id, null, null, ['transaction_id' => $transaction->id, 'property_id' => $transaction->property_id], $request->ip());

        $this->notifier->offerAccepted($accepted, $property);
        $this->notifier->transactionStarted($transaction, $property);

        if ($result['other_offers']->isNotEmpty()) {
            foreach ($result['other_offers'] as $other) {
                if ($other->status === Offer::STATUS_EXPIRED) $this->notifier->offerExpired($other, $property);
                else $this->notifier->offerRejected($other, $property, true);
            }
        }

        return redirect()->route('transactions.index')->with('success', 'Penawaran diterima. Transaksi dimulai dan listing kini berstatus Dipesan.');
    }

    public function reject(Request $request, Offer $offer): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user->isSeller() && ! $user->isAgent() && ! $user->isAdmin(), 403, 'Hanya Seller yang dapat menolak penawaran.');

        $result = DB::transaction(function () use ($offer, $user) {
            $property = Property::whereKey($offer->property_id)->lockForUpdate()->first();
            $locked = $property ? Offer::whereKey($offer->id)->lockForUpdate()->first() : null;

            if (! $locked || ! $property || (int) $property->seller_id !== (int) $user->id) return ['status' => 'forbidden'];
            if ($locked->status !== Offer::STATUS_SUBMITTED) return ['status' => 'processed'];

            if (! $locked->isActive()) {
                $locked->update(['status' => Offer::STATUS_EXPIRED]);
                return ['status' => 'expired', 'offer' => $locked, 'property' => $property];
            }

            $locked->update(['status' => Offer::STATUS_REJECTED]);
            return ['status' => 'ok', 'offer' => $locked, 'property' => $property];
        });

        if ($result['status'] === 'forbidden') abort(403, 'Penawaran ini bukan untuk listing Anda.');
        if ($result['status'] === 'processed') return back()->with('error', 'Penawaran ini sudah diproses.');

        if ($result['status'] === 'expired') {
            $this->audit->log('OFFER_EXPIRED', null, $user->id, null, ['offer_id' => $offer->id], ['offer_id' => $offer->id, 'status' => Offer::STATUS_EXPIRED], $request->ip());
            $this->notifier->offerExpired($result['offer'], $result['property']);
            return back()->with('error', 'Masa berlaku penawaran sudah berakhir.');
        }

        $this->audit->log('OFFER_REJECTED', null, $user->id, null, ['offer_id' => $offer->id], ['offer_id' => $offer->id, 'status' => Offer::STATUS_REJECTED], $request->ip());
        $this->notifier->offerRejected($result['offer'], $result['property'], false);

        return back()->with('success', 'Penawaran ditolak.');
    }
}