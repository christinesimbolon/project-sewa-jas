<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Promo extends Model
{
    protected $table = 'promo';

    protected $fillable = [
        'judul',
        'deskripsi',
        'gambar',
        'tanggal_mulai',
        'tanggal_selesai',
        'is_aktif',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_mulai' => 'date',
            'tanggal_selesai' => 'date',
            'is_aktif' => 'boolean',
        ];
    }

    /**
     * Promo yang tampil di beranda: aktif dan hari ini masih dalam rentang tanggal.
     * Tanggal kosong berarti tanpa batas.
     */
    public function scopeBerlaku(Builder $query): Builder
    {
        $hariIni = now()->toDateString();

        return $query->where('is_aktif', true)
            ->where(fn ($q) => $q->whereNull('tanggal_mulai')->orWhere('tanggal_mulai', '<=', $hariIni))
            ->where(fn ($q) => $q->whereNull('tanggal_selesai')->orWhere('tanggal_selesai', '>=', $hariIni));
    }

    public function getGambarUrlAttribute(): ?string
    {
        return $this->gambar ? asset('storage/'.$this->gambar) : null;
    }

    public function getSedangBerlakuAttribute(): bool
    {
        return self::berlaku()->whereKey($this->getKey())->exists();
    }
}