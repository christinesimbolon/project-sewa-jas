<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Kategori extends Model
{
    protected $table = 'kategori';

    protected $fillable = ['nama', 'slug'];

    /**
     * Foto kartu kategori di beranda, dipetakan dari Str::slug(nama kategori).
     * File disimpan di public/img/kategori agar ringan dan seragam.
     */
    private const GAMBAR_KARTU = [
        'bross' => 'img/kategori/bross.webp',
        'celanarok' => 'img/kategori/celana-rok.webp',
        'dasi' => 'img/kategori/dasi.webp',
        'jas-formal' => 'img/kategori/jas-formal.webp',
        'kemeja' => 'img/kategori/kemeja.webp',
        'pantofel' => 'img/kategori/pantofel.webp',
        'vest' => 'img/kategori/vest.webp',
    ];

    /**
     * Path foto kartu kategori, atau null bila foto belum tersedia
     * (kartu akan memakai fallback inisial huruf).
     */
    public function getGambarAttribute(): ?string
    {
        $path = self::GAMBAR_KARTU[Str::slug($this->nama)] ?? null;

        return $path !== null && is_file(public_path($path)) ? $path : null;
    }

    protected static function booted(): void
    {
        static::creating(function (Kategori $kategori) {
            if (blank($kategori->slug)) {
                $kategori->slug = static::slugUnik($kategori->nama);
            }
        });

        static::updating(function (Kategori $kategori) {
            if ($kategori->isDirty('nama')) {
                $kategori->slug = static::slugUnik($kategori->nama, $kategori->id);
            }
        });
    }

    public static function slugUnik(string $nama, ?int $abaikanId = null): string
    {
        $dasar = Str::slug($nama);
        $slug = $dasar;
        $i = 2;

        while (static::where('slug', $slug)->when($abaikanId, fn ($q) => $q->whereKeyNot($abaikanId))->exists()) {
            $slug = $dasar.'-'.$i++;
        }

        return $slug;
    }

    public function jas(): HasMany
    {
        return $this->hasMany(Jas::class, 'kategori_id');//Satu kategori bisa memiliki banyak jas
    }
}
