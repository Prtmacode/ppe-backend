<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PersonResult extends Model
{
    protected $fillable = [
        'detection_id',
        'person_number',
        'status',
        'detected_ppe',
        'missing_ppe',
        'x1',
        'y1',
        'x2',
        'y2',
    ];

    protected function casts(): array
    {
        return [
            'person_number' => 'integer',
            'detected_ppe' => 'array',
            'missing_ppe' => 'array',
        ];
    }

    public function detection(): BelongsTo
    {
        return $this->belongsTo(Detection::class);
    }
}