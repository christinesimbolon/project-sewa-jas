<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Jas extends Model
{
    /** Ukuran yang dikenakan tambahan biaya (XL ke atas). */
    public const UKURAN_TAMBAHAN = ['XL', 'XXL', 'XXXL'];

    /** Nominal tambahan untuk ukuran XL ke atas, per item per hari. */
    public const TARIF_UKURAN_TAMBAHAN = 10000;

    /**
     * Kategori yang disewa langsung tanpa pengelolaan stok.
     * Ketersediaan semua kategori dikonfirmasi lewat WhatsApp saat checkout.
     */
    public const KATEGORI_TANPA_STOK = ['jas-formal', 'vest', 'dasi', 'kemeja', 'pantofel', 'celanarok', 'bross'];

    /** Kategori yang fotonya ditampilkan utuh agar tidak terpotong. */
    public const KATEGORI_FOTO_UTUH = ['kemeja', 'pantofel'];

    protected $table = 'jas';

    protected $fillable = [
        'kategori_id',
        'nama',
        'deskripsi',
        'ukuran',
        'harga_sewa',
        'stok',
        'gambar',
        'is_aktif',
    ];

    protected function casts(): array
    {
        return [
            'harga_sewa' => 'integer',
            'stok' => 'integer',
            'is_aktif' => 'boolean',
        ];
    }

    public function kategori(): BelongsTo
    {
        return $this->belongsTo(Kategori::class, 'kategori_id'); //Data jas terhubung ke kategori
    }

    public function pesanan(): HasMany
    {
        return $this->hasMany(Pesanan::class, 'jas_id');
    }

    public function testimoni(): HasMany
    {
        return $this->hasMany(Testimoni::class, 'jas_id');
    }

    public function keranjang(): HasMany
    {
        return $this->hasMany(Keranjang::class, 'jas_id');
    }

    public function scopeAktif(Builder $query): Builder
    {
        return $query->where('is_aktif', true);
    }

    public function scopeCari(Builder $query, ?string $kata): Builder
    {
        return $query->when($kata, function (Builder $q) use ($kata) {
            $q->where(function (Builder $w) use ($kata) {
                $w->where('nama', 'like', "%{$kata}%")
                    ->orWhere('deskripsi', 'like', "%{$kata}%");
            });
        });
    }

    public function tanpaStok(): bool
    {
        return in_array($this->kategori?->slug, self::KATEGORI_TANPA_STOK, true);
    }

    public function fotoUtuh(): bool
    {
        return in_array($this->kategori?->slug, self::KATEGORI_FOTO_UTUH, true);
    }

    /** @return array<int, string> */
    public function getUkuranListAttribute(): array
    {
        return array_values(array_filter(array_map('trim', explode(',', $this->ukuran))));
    }

    public static function tambahanUkuran(?string $ukuran): int
    {
        $ukuran = strtoupper(trim((string) $ukuran));

        return in_array($ukuran, self::UKURAN_TAMBAHAN, true) ? self::TARIF_UKURAN_TAMBAHAN : 0;
    }

    public function hargaUntukUkuran(?string $ukuran): int
    {
        return $this->harga_sewa + self::tambahanUkuran($ukuran);
    }

    public function getGambarUrlAttribute(): ?string
    {
        if (! $this->gambar) {
            return null;
        }

        // Foto bawaan disimpan di public/img, unggahan admin di storage/app/public.
        if (str_starts_with($this->gambar, 'img/')) {
            return asset($this->gambar);
        }

        return asset('storage/'.$this->gambar);
    }

    public function getRataRatingAttribute(): float
    {
        return round((float) ($this->testimoni_avg_rating ?? $this->testimoni()->avg('rating') ?? 0), 1);
    }
}
