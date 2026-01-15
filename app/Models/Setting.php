<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    protected $fillable = [
        'company_name',
        'manager',
        'logo',
        'address',
        'phone_number',
        'email',
        'website',
        'language'
    ];
}
