<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

use App\Models\Order;
use App\Models\User;

class Cake extends Model
{
    public function orders()
    {
        return $this->hasMany(Order::class);
    }
    
    protected $fillable = [
        'name', 
        'slug', 
        'price', 
        'stock', 
        'image', 
        'description', 
        'best_seller'
    ];
}