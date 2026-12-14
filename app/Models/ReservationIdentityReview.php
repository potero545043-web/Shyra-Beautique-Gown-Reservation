<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ReservationIdentityReview extends Model
{
    protected $fillable = [
        'reservation_id',
        'reviewer_id',
        'status',
        'reason',
    ];

    public function reservation()
    {
        return $this->belongsTo(Reservation::class);
    }

    public function reviewer()
    {
        return $this->belongsTo(User::class, 'reviewer_id');
    }
}
