<?php

namespace App\Console\Commands;

use App\Models\Offer;
use App\Services\AuditLogger;
use App\Services\Notifier;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

#[Signature('app:expire-offers')]
#[Description('Tandai penawaran yang melewati masa berlaku 72 jam sebagai kedaluwarsa.')]
class ExpireOffers extends Command
{
    public function handle(Notifier $notifier, AuditLogger $audit): int
    {
        $expiredCount = 0;

        Offer::query()
            ->whereIn('status', [Offer::STATUS_SUBMITTED, Offer::STATUS_COUNTERED])
            ->where('expires_at', '<=', now())
            ->orderBy('id')
            ->chunkById(500, function ($dueOffers) use ($notifier, $audit, &$expiredCount): void {
                $expiredOffers = DB::transaction(function () use ($dueOffers) {
                    $offers = Offer::query()
                        ->whereKey($dueOffers->modelKeys())
                        ->whereIn('status', [Offer::STATUS_SUBMITTED, Offer::STATUS_COUNTERED])
                        ->where('expires_at', '<=', now())
                        ->orderBy('id')
                        ->lockForUpdate()
                        ->get();

                    $expired = [];
                    foreach ($offers as $offer) {
                        $previousStatus = $offer->status;
                        $offer->update(['status' => Offer::STATUS_EXPIRED]);
                        $expired[] = ['offer' => $offer, 'previous_status' => $previousStatus];
                    }

                    return $expired;
                });

                foreach ($expiredOffers as $expiredOffer) {
                    $offer = $expiredOffer['offer'];
                    $audit->log('OFFER_EXPIRED', null, null, 'SYSTEM', [
                        'offer_id' => $offer->id,
                        'status' => $expiredOffer['previous_status'],
                    ], [
                        'offer_id' => $offer->id,
                        'status' => Offer::STATUS_EXPIRED,
                    ]);

                    if ($offer->property) {
                        $notifier->offerExpired($offer, $offer->property);
                    }

                    Log::info('Penawaran kedaluwarsa otomatis', ['offer_id' => $offer->id]);
                    $expiredCount++;
                }
            });

        $this->info("{$expiredCount} penawaran kedaluwarsa.");

        return self::SUCCESS;
    }
}
