<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Detection extends Model
{
    protected $fillable = [
        'user_id',
        'camera_id',
        'timestamp',
        'person_count',
        'helmet_count',
        'vest_count',
        'glove_count',
        'eyeglasses_count',
        'status',
        'image_path',
    ];

    protected function casts(): array
    {
        return [
            'timestamp' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function camera(): BelongsTo
    {
        return $this->belongsTo(Camera::class);
    }

        public function details(): HasMany
    {
        return $this->hasMany(DetectionDetail::class);
    }

    public function personResults(): HasMany
    {
        return $this->hasMany(PersonResult::class);
    }
}