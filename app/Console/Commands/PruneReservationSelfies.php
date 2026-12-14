<?php

namespace App\Console\Commands;

use App\Models\Reservation;
use App\Services\VercelBlobStorage;
use Illuminate\Console\Command;
use Throwable;

class PruneReservationSelfies extends Command
{
    protected $signature = 'reservations:prune-selfies';

    protected $description = 'Securely delete customer selfie images after the configured retention period';

    public function handle(VercelBlobStorage $storage): int
    {
        $cutoff = now()->subDays(config('reservation_verification.selfie_retention_days', 365));
        $deleted = 0;

        Reservation::query()
            ->whereNotNull('customer_selfie_photo_path')
            ->where('created_at', '<=', $cutoff)
            ->orderBy('id')
            ->chunkById(100, function ($reservations) use ($storage, &$deleted) {
                foreach ($reservations as $reservation) {
                    try {
                        $storage->delete($reservation->customer_selfie_photo_path, 'private');
                        $reservation->forceFill(['customer_selfie_photo_path' => null])->save();
                        $deleted++;
                    } catch (Throwable) {
                        $this->warn('A selfie could not be deleted; it will be retried on the next run.');
                    }
                }
            });

        $this->info("Deleted {$deleted} expired customer selfie image(s).");

        return self::SUCCESS;
    }
}
