<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TestimoniManual extends Model
{
    protected $table = 'testimoni_manual';

    protected $fillable = [
        'nama',
        'rating',
        'komentar',
        'jas',
        'tanggal',
    ];

    protected function casts(): array
    {
        return [
            'rating' => 'integer',
            'tanggal' => 'date',
        ];
    }
}
