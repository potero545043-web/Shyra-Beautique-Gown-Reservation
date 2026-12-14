<?php

namespace App\Services;

use App\Models\VacationPeriod;
use Illuminate\Support\Carbon;

class VacationAvailability
{
    public static function conflict(string|Carbon $start, string|Carbon $end): ?VacationPeriod
    {
        $from = $start instanceof Carbon ? $start->toDateString() : $start;
        $through = $end instanceof Carbon ? $end->toDateString() : $end;

        return VacationPeriod::where('is_active', true)
            ->whereDate('start_date', '<=', $through)
            ->whereDate('end_date', '>=', $from)
            ->orderBy('start_date')->first();
    }

    public static function unavailableRanges(): array
    {
        return VacationPeriod::where('is_active', true)->whereDate('end_date', '>=', today())
            ->orderBy('start_date')->get(['start_date', 'end_date', 'description'])
            ->map(fn ($period) => [
                'start' => $period->start_date->toDateString(),
                'end' => $period->end_date->toDateString(),
                'description' => $period->description,
            ])->all();
    }
}
