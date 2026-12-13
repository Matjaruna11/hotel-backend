<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Room extends Model
{
    protected $fillable = [
        'room_number',
        'floor',
        'room_type',
        'operational_status',
        'maintenance_notes',
        'is_active',
    ];

        protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }
    
    public function qrCodes(): HasMany
    {
        return $this->hasMany(RoomQrCode::class);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }
}
