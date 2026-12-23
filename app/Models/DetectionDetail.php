<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DetectionDetail extends Model
{
    protected $fillable = [
        'detection_id',
        'class_name',
        'confidence',
        'x1',
        'y1',
        'x2',
        'y2',
    ];

    public function detection(): BelongsTo
    {
        return $this->belongsTo(Detection::class);
    }
}