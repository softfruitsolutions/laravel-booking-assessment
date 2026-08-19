<?php

namespace App\Models;

use Jenssegers\Mongodb\Eloquent\Model;

class LoyaltyTransaction extends Model
{
    protected $connection = 'mongodb';
    protected $collection = 'loyalty_transactions';

    protected $fillable = [
        'user_id', 'type', 'points', 'booking_id', 'reference', 'note', 'expired',
    ];
}
