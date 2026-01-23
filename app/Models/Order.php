<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Order extends Model
{
    public function cake()
    {
        return $this->belongsTo(Cake::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    protected $fillable = [
        'user_id', 
        'cake_id', 
        'quantity', 
        'total_price', 
        'status',
        'checkout_url',     
        'payment_number', 
        'payment_channel',
        'external_id',
    ];
}

