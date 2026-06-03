<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class WolDevice extends Model
{
    use HasFactory;

    protected $table = 'wol_devices';

    protected $fillable = [
        'name',
        'mac_address',
        'broadcast_address',
        'status',
        'bemfa_topic',
    ];

    protected $casts = [
        'status' => 'boolean',
    ];
}
