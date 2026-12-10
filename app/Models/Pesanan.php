<?php

namespace App\Models;

use App\Enums\StatusPesanan;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Str;

class Pesanan extends Model
{
    /** Persentase denda keterlambatan dari harga sewa item, per hari. */
    public const DENDA_PERSEN = 50;

    protected $table = 'pesanan';

    protected $fillable = [
        'kode_pesanan',
        'user_id',
        'jas_id',
        'admin_id',
        'tanggal_pesan',
        'tanggal_mulai',
        'tanggal_selesai',
        'tanggal_dikembalikan',
        'hari_terlambat',
        'denda_per_hari',
        'total_denda',
        'denda_dihitung_pada',
        'ukuran',
        'jumlah',
        'total_harga',
        'status',
        'catatan',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_pesan' => 'date',
            'tanggal_mulai' => 'date',
            'tanggal_selesai' => 'date',
            'tanggal_dikembalikan' => 'date',
            'hari_terlambat' => 'integer',
            'denda_per_hari' => 'integer',
            'total_denda' => 'integer',
            'denda_dihitung_pada' => 'datetime',
            'jumlah' => 'integer',
            'total_harga' => 'integer',
            'status' => StatusPesanan::class,
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Pesanan $pesanan) {
            if (blank($pesanan->kode_pesanan)) {
                $pesanan->kode_pesanan = static::buatKode();
            }
        });
    }

    public static function buatKode(): string
    {
        do {
            $kode = 'PJ-'.now()->format('Ymd').'-'.Str::upper(Str::random(5));
        } while (static::where('kode_pesanan', $kode)->exists());

        return $kode;
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);// Pesanan terhubung ke customer.
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function jas(): BelongsTo
    {
        return $this->belongsTo(Jas::class, 'jas_id');//Pesanan terhubung ke produk jas.
    }

    public function admin(): BelongsTo
    {
        return $this->belongsTo(User::class, 'admin_id');//Pesanan mencatat admin yang memprosesnya.
    }

    public function pembayaran(): HasOne
    {
        return $this->hasOne(Pembayaran::class, 'pesanan_id');//Pesanan terhubung ke pembayaran.
    }

    public function getLamaSewaAttribute(): int
    {
        return max(1, (int) Carbon::parse($this->tanggal_mulai)->diffInDays(Carbon::parse($this->tanggal_selesai)));
    }

    /**
     * Hitung denda untuk tanggal pengembalian tertentu tanpa menyimpan apa pun.
     *
     * Denda per item = harga sewa item (total baris) x 50% x jumlah hari terlambat.
     * Hari dihitung dari selisih tanggal kalender, sehingga jatuh tempo 10 Des
     * dan kembali 10 Des = 0 hari, kembali 12 Des = 2 hari.
     *
     * @return array{hari_terlambat: int, denda_per_hari: int, total_denda: int}
     */
    public function hitungDenda(Carbon $tanggalKembali): array
    {
        $jatuhTempo = Carbon::parse($this->tanggal_selesai)->startOfDay();
        $kembali = Carbon::parse($tanggalKembali)->startOfDay();

        $hari = $kembali->gt($jatuhTempo)
            ? (int) $jatuhTempo->diffInDays($kembali)
            : 0;

        $dendaPerHari = (int) round(((int) $this->total_harga) * self::DENDA_PERSEN / 100);

        return [
            'hari_terlambat' => $hari,
            'denda_per_hari' => $dendaPerHari,
            'total_denda' => $dendaPerHari * $hari,
        ];
    }

    /**
     * Catat pengembalian sekaligus menyimpan hasil denda secara final.
     * Mengembalikan false bila denda sudah pernah dihitung agar tidak dobel.
     */
    public function catatPengembalian(Carbon $tanggalKembali): bool
    {
        if ($this->denda_dihitung_pada !== null) {
            return false;
        }

        $hasil = $this->hitungDenda($tanggalKembali);

        $this->forceFill([
            'tanggal_dikembalikan' => Carbon::parse($tanggalKembali)->startOfDay(),
            'hari_terlambat' => $hasil['hari_terlambat'],
            'denda_per_hari' => $hasil['denda_per_hari'],
            'total_denda' => $hasil['total_denda'],
            'denda_dihitung_pada' => now(),
            'status' => StatusPesanan::Selesai,
        ])->save();

        return true;
    }

    /** Total tagihan akhir: total harga sewa + total denda item ini. */
    public function getTotalTagihanAttribute(): int
    {
        return (int) $this->total_harga + (int) $this->total_denda;
    }

    /**
     * Hari terlambat aktual. Untuk pesanan yang belum kembali dihitung dari
     * hari ini; untuk yang sudah kembali memakai nilai denda yang tersimpan.
     */
    public function getHariTerlambatAktualAttribute(): int
    {
        if ($this->tanggal_dikembalikan) {
            return (int) $this->hari_terlambat;
        }

        if ($this->status === StatusPesanan::Dibatalkan || ! $this->tanggal_selesai) {
            return 0;
        }

        $jatuhTempo = Carbon::parse($this->tanggal_selesai)->startOfDay();
        $hariIni = Carbon::today();

        return $hariIni->gt($jatuhTempo) ? (int) $jatuhTempo->diffInDays($hariIni) : 0;
    }

    /** Penanda status pengembalian yang dipakai di admin dan customer. */
    public function getStatusPengembalianAttribute(): string
    {
        if ($this->tanggal_dikembalikan) {
            return (int) $this->hari_terlambat > 0
                ? 'Sudah Dikembalikan Terlambat'
                : 'Sudah Dikembalikan Tepat Waktu';
        }

        if ($this->status === StatusPesanan::Dibatalkan) {
            return 'Dibatalkan';
        }

        return $this->hari_terlambat_aktual > 0 ? 'Terlambat' : 'Belum Dikembalikan';
    }

    public function getBadgePengembalianAttribute(): string
    {
        return match ($this->status_pengembalian) {
            'Sudah Dikembalikan Tepat Waktu' => 'success',
            'Sudah Dikembalikan Terlambat' => 'danger',
            'Terlambat' => 'danger',
            'Dibatalkan' => 'muted',
            default => 'warning',
        };
    }

    /** Pesanan yang terlambat: belum kembali melewati jatuh tempo atau kembali terlambat. */
    public function scopeTerlambat(Builder $query): Builder
    {
        return $query->where('status', '!=', StatusPesanan::Dibatalkan->value)
            ->where(function (Builder $w) {
                $w->where(function (Builder $x) {
                    $x->whereNull('tanggal_dikembalikan')
                        ->whereDate('tanggal_selesai', '<', Carbon::today());
                })->orWhere('hari_terlambat', '>', 0);
            });
    }

    /** Label status yang memperhitungkan status pembayaran. */
    public function getStatusTampilAttribute(): string
    {
        if ($this->status === StatusPesanan::Pending && $this->pembayaran?->status === \App\Enums\StatusPembayaran::Pending) {
            return 'Menunggu Verifikasi';
        }

        return $this->status->label();
    }

    public function getBadgeTampilAttribute(): string
    {
        if ($this->status === StatusPesanan::Pending && $this->pembayaran?->status === \App\Enums\StatusPembayaran::Pending) {
            return 'warning';
        }

        return $this->status->badge();
    }
}
