<?php

namespace App\Support;

class PesanWhatsApp
{
    /** Pesan reminder pengembalian dengan data yang diambil otomatis dari transaksi. */
    public static function pengembalian(string $nama, string $barang, string $jatuhTempo, int $telat): string
    {
        return 'Halo Kak '.$nama.', MinJas reminder bahwa sewa '.$barang.' jatuh tempo pada '.$jatuhTempo.'.'."\n"
            .'Saat ini pengembalian sudah terlambat '.$telat.' hari. Mohon segera dikembalikan sesuai ketentuan. Jika melewati tenggat pengembalian, akan dikenakan denda keterlambatan sebesar 50% per hari.'."\n"
            .'Mohon konfirmasinya ya, Kak. Terima kasih sudah menggunakan layanan MinJas!';
    }

    /**
     * Pesan checkout mempertahankan template lama. Hanya daftar barang
     * yang diisi otomatis sesuai item yang dipilih customer.
     *
     * @param  array<int, \App\Models\Pesanan>  $daftarPesanan
     */
    public static function checkout(array $daftarPesanan): string
    {
        $baris = [];

        foreach ($daftarPesanan as $index => $pesanan) {
            $baris[] = ($index + 1).'. '.$pesanan->jas->nama
                .' | Ukuran: '.($pesanan->ukuran ?: '-')
                .' | Sewa: '.$pesanan->tanggal_mulai->format('d/m/Y').' s.d. '.$pesanan->tanggal_selesai->format('d/m/Y')
                .' ('.$pesanan->lama_sewa.' hari)'
                .' | Jumlah: '.$pesanan->jumlah.' barang'
                .' | Harga sewa: Rp '.number_format((int) $pesanan->total_harga, 0, ',', '.');
        }

        return config('sewajas.whatsapp_text')
            ."Haloo MinJas!\n\n"
            ."Saya baru melakukan checkout di website dan ingin menanyakan terkait:\n\n"
            .implode("\n", $baris)."\n\n"
            .'Apakah pesanannya masih tersedia Min? Mohon konfirmasinya, terima kasih.';
    }
}
