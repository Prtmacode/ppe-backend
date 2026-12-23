<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Employee extends Model
{
    protected $fillable = [
        'user_id',
        'employee_code',
        'name',
        'department',
        'position',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    // Relasi ke akun User Laravel
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    // Relasi ke kartu RFID
    public function rfidCards(): HasMany
    {
        return $this->hasMany(RfidCard::class);
    }

    // Relasi ke riwayat absensi
    public function attendances(): HasMany
    {
        return $this->hasMany(Attendance::class);
    }
}
