<?php

namespace App\Http\Controllers;

use App\Models\Offer;
use App\Models\Property;
use App\Models\Transaction;
use App\Services\AuditLogger;
use App\Services\Notifier;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class OfferController extends Controller
{
    public function __construct(
        private readonly AuditLogger $audit,
        private readonly Notifier $notifier,
    ) {
    }

    // ------------------------------------------------------------------
    // BUYER
    // ------------------------------------------------------------------

    /** Daftar penawaran milik buyer. */
    public function mine(Request $request)
    {
        abort_unless($request->user()->hasRole('BUYER'), 403, 'Halaman ini hanya untuk Pembeli.');

        $offers = Offer::with('property')
            ->where('buyer_id', $request->user()->id)
            ->orderByDesc('created_at')
            ->paginate(15);

        return view('offers.mine', compact('offers'));
    }

    /** Buyer mengajukan penawaran untuk listing yang sedang tayang. */
    public function store(Request $request, Property $property)
    {
        $user = $request->user();

        abort_unless($user->hasRole('BUYER'), 403, 'Hanya Pembeli yang dapat mengajukan penawaran.');

        $validated = $request->validate([
            'offer_price' => ['required', 'numeric', 'min:1', 'max:9999999999999.99'],
        ], [
            'offer_price.required' => 'Nominal penawaran wajib diisi.',
            'offer_price.numeric'  => 'Nominal penawaran harus berupa angka.',
            'offer_price.min'      => 'Nominal penawaran harus lebih dari 0.',
            'offer_price.max'      => 'Nominal penawaran terlalu besar.',
        ]);

        $result = DB::transaction(function () use ($user, $property, $validated) {
            // Kunci baris listing agar status dan penawaran ganda diperiksa secara konsisten.
            $locked = Property::whereKey($property->id)->lockForUpdate()->first();

            if (! $locked || $locked->status !== 'AVAILABLE') {
                return ['status' => 'unavailable'];
            }

            if ((int) $locked->seller_id === (int) $user->id) {
                return ['status' => 'own'];
            }

            $hasActive = Offer::where('property_id', $locked->id)
                ->where('buyer_id', $user->id)
                ->where('status', Offer::STATUS_SUBMITTED)
                ->exists();

            if ($hasActive) {
                return ['status' => 'duplicate'];
            }

            $offer = Offer::create([
                'property_id' => $locked->id,
                'buyer_id'    => $user->id,
                'offer_price' => $validated['offer_price'],
                'status'      => Offer::STATUS_SUBMITTED,
            ]);

            return ['status' => 'ok', 'offer' => $offer, 'property' => $locked];
        });

        if ($result['status'] !== 'ok') {
            $message = match ($result['status']) {
                'unavailable' => 'Listing ini sudah tidak tersedia untuk ditawar.',
                'own'         => 'Anda tidak dapat menawar listing milik sendiri.',
                default       => 'Anda masih memiliki penawaran yang menunggu untuk listing ini.',
            };

            return back()->with('error', $message);
        }

        /** @var Offer $offer */
        $offer = $result['offer'];

        $this->audit->log('OFFER_SUBMITTED', null, $user->id, null, null, [
            'offer_id'    => $offer->id,
            'property_id' => $offer->property_id,
            'offer_price' => $offer->offer_price,
            'status'      => Offer::STATUS_SUBMITTED,
        ], $request->ip());

        $this->notifier->offerReceived($offer, $result['property'], $user);

        return redirect()->route('offers.mine')
            ->with('success', 'Penawaran terkirim. Penjual akan menanggapinya.');
    }

    /** Buyer membatalkan penawaran yang masih menunggu. */
    public function withdraw(Request $request, Offer $offer)
    {
        $user = $request->user();

        abort_unless((int) $offer->buyer_id === (int) $user->id, 403, 'Penawaran ini bukan milik Anda.');

        $done = DB::transaction(function () use ($offer) {
            $locked = Offer::whereKey($offer->id)->lockForUpdate()->first();

            if (! $locked || ! $locked->isSubmitted()) {
                return false;
            }

            $locked->update(['status' => Offer::STATUS_WITHDRAWN]);

            return true;
        });

        if (! $done) {
            return back()->with('error', 'Penawaran ini sudah diproses dan tidak bisa dibatalkan.');
        }

        $this->audit->log('OFFER_WITHDRAWN', null, $user->id, null, [
            'offer_id' => $offer->id,
            'status'   => Offer::STATUS_SUBMITTED,
        ], [
            'offer_id' => $offer->id,
            'status'   => Offer::STATUS_WITHDRAWN,
        ], $request->ip());

        $property = $offer->property;
        if ($property) {
            $this->notifier->offerWithdrawn($offer, $property, $user);
        }

        return back()->with('success', 'Penawaran dibatalkan.');
    }

    // ------------------------------------------------------------------
    // SELLER
    // ------------------------------------------------------------------

    /** Daftar penawaran yang masuk ke listing milik seller. */
    public function received(Request $request)
    {
        $user = $request->user();

        abort_unless($user->isSeller(), 403, 'Halaman ini hanya untuk Seller.');

        $offers = Offer::with(['property', 'buyer'])
            ->whereHas('property', fn ($q) => $q->where('seller_id', $user->id))
            ->orderByRaw("FIELD(status, 'SUBMITTED', 'ACCEPTED', 'REJECTED', 'WITHDRAWN', 'COUNTERED', 'EXPIRED')")
            ->orderByDesc('created_at')
            ->paginate(15);

        return view('offers.received', compact('offers'));
    }

    /**
     * Seller menerima penawaran:
     * - transaksi dibuat dengan agent yang dipilih seller pada listing,
     * - listing menjadi RESERVED,
     * - penawaran lain yang masih menunggu otomatis ditolak.
     */
    public function accept(Request $request, Offer $offer)
    {
        $user = $request->user();

        abort_unless($user->isSeller(), 403, 'Hanya Seller yang dapat menerima penawaran.');

        try {
            $result = DB::transaction(function () use ($offer, $user) {
                $locked   = Offer::whereKey($offer->id)->lockForUpdate()->first();
                $property = $locked ? Property::whereKey($locked->property_id)->lockForUpdate()->first() : null;

                if (! $locked || ! $property || (int) $property->seller_id !== (int) $user->id) {
                    return ['status' => 'forbidden'];
                }

                if (! $locked->isSubmitted()) {
                    return ['status' => 'processed'];
                }

                if ($property->status !== 'AVAILABLE') {
                    return ['status' => 'unavailable'];
                }

                if (! $property->agent_id) {
                    return ['status' => 'no_agent'];
                }

                $transaction = Transaction::create([
                    'property_id'  => $property->id,
                    'buyer_id'     => $locked->buyer_id,
                    'seller_id'    => $property->seller_id,
                    'agent_id'     => $property->agent_id,
                    'agreed_price' => $locked->offer_price,
                    'status'       => Transaction::STATUS_AWAITING_ESCROW,
                ]);

                $locked->update(['status' => Offer::STATUS_ACCEPTED]);

                $otherIds = Offer::where('property_id', $property->id)
                    ->where('id', '!=', $locked->id)
                    ->where('status', Offer::STATUS_SUBMITTED)
                    ->pluck('id')
                    ->all();

                if ($otherIds !== []) {
                    Offer::whereIn('id', $otherIds)->update(['status' => Offer::STATUS_REJECTED]);
                }

                $property->update(['status' => 'RESERVED']);

                return [
                    'status'      => 'ok',
                    'transaction' => $transaction,
                    'property'    => $property,
                    'offer'       => $locked,
                    'other_ids'   => $otherIds,
                ];
            });
        } catch (QueryException $e) {
            report($e);

            return back()->with('error', 'Transaksi gagal dibuat. Silakan coba lagi.');
        }

        if ($result['status'] === 'forbidden') {
            abort(403, 'Penawaran ini bukan untuk listing Anda.');
        }

        if ($result['status'] !== 'ok') {
            $message = match ($result['status']) {
                'processed'   => 'Penawaran ini sudah diproses.',
                'unavailable' => 'Listing tidak lagi berstatus tayang, penawaran tidak bisa diterima.',
                default       => 'Listing ini belum memiliki agent. Hubungi admin.',
            };

            return back()->with('error', $message);
        }

        /** @var Transaction $transaction */
        $transaction = $result['transaction'];
        $property    = $result['property'];
        $accepted    = $result['offer'];

        $this->audit->log('OFFER_ACCEPTED', $transaction->id, $user->id, null, [
            'offer_id' => $accepted->id,
            'status'   => Offer::STATUS_SUBMITTED,
        ], [
            'offer_id'       => $accepted->id,
            'status'         => Offer::STATUS_ACCEPTED,
            'transaction_id' => $transaction->id,
            'auto_rejected'  => count($result['other_ids']),
        ], $request->ip());

        $this->audit->log('TRANSACTION_CREATED', $transaction->id, $user->id, null, null, [
            'transaction_id' => $transaction->id,
            'property_id'    => $transaction->property_id,
            'buyer_id'       => $transaction->buyer_id,
            'seller_id'      => $transaction->seller_id,
            'agent_id'       => $transaction->agent_id,
            'agreed_price'   => $transaction->agreed_price,
            'status'         => $transaction->status,
        ], $request->ip());

        $this->notifier->offerAccepted($accepted, $property);
        $this->notifier->transactionStarted($transaction, $property);

        if ($result['other_ids'] !== []) {
            foreach (Offer::whereIn('id', $result['other_ids'])->get() as $other) {
                $this->notifier->offerRejected($other, $property, true);
            }
        }

        return redirect()->route('transactions.index')
            ->with('success', 'Penawaran diterima. Transaksi dimulai dan listing kini berstatus Dipesan.');
    }

    /** Seller menolak penawaran. */
    public function reject(Request $request, Offer $offer)
    {
        $user = $request->user();

        abort_unless($user->isSeller(), 403, 'Hanya Seller yang dapat menolak penawaran.');

        $result = DB::transaction(function () use ($offer, $user) {
            $locked   = Offer::whereKey($offer->id)->lockForUpdate()->first();
            $property = $locked ? Property::find($locked->property_id) : null;

            if (! $locked || ! $property || (int) $property->seller_id !== (int) $user->id) {
                return ['status' => 'forbidden'];
            }

            if (! $locked->isSubmitted()) {
                return ['status' => 'processed'];
            }

            $locked->update(['status' => Offer::STATUS_REJECTED]);

            return ['status' => 'ok', 'offer' => $locked, 'property' => $property];
        });

        if ($result['status'] === 'forbidden') {
            abort(403, 'Penawaran ini bukan untuk listing Anda.');
        }

        if ($result['status'] === 'processed') {
            return back()->with('error', 'Penawaran ini sudah diproses.');
        }

        $this->audit->log('OFFER_REJECTED', null, $user->id, null, [
            'offer_id' => $offer->id,
            'status'   => Offer::STATUS_SUBMITTED,
        ], [
            'offer_id' => $offer->id,
            'status'   => Offer::STATUS_REJECTED,
        ], $request->ip());

        $this->notifier->offerRejected($result['offer'], $result['property'], false);

        return back()->with('success', 'Penawaran ditolak.');
    }
}
