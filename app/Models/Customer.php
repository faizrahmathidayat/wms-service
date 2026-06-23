<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Customer extends Model
{
    protected $fillable = [
        'oms_customer_id',
        'name',
        'channel',
        'priority',
        'is_active',
    ];
}
