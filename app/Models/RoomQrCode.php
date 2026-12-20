<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RoomQrCode extends Model
{
    protected $fillable = [
        'room_id',
        'token_hash',
        'is_active',
        'expires_at',
        'last_used_at',
    ];
    
    //إخفاء بصمة توكن هاش لمنع تسريب بصمة التشفير في ردود JSON
    protected $hidden = [
        'token_hash',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'expires_at' => 'datetime',
            'last_used_at' => 'datetime',
        ];
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }
}
