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

    /** Pesan konfirmasi pesanan setelah checkout. */
    public static function pemesanan(): string
    {
        return "Haloo MinJas!\n"
            ."Saya baru melakukan checkout di website dan ingin menanyakan terkait:\n"
            ."1.\n2.\n3.\ndst\n\n"
            .'Apakah pesanannya masih tersedia Min? Mohon konfirmasinya, terima kasih.';
    }
}
