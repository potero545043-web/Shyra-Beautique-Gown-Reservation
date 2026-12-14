<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class VacationPeriod extends Model
{
    protected $fillable = ['start_date', 'end_date', 'description', 'is_active', 'created_by'];

    protected $casts = ['start_date' => 'date', 'end_date' => 'date', 'is_active' => 'boolean'];

    public function conflictsWith(string $start, string $end): bool
    {
        return $this->start_date->toDateString() <= $end && $this->end_date->toDateString() >= $start;
    }
}
