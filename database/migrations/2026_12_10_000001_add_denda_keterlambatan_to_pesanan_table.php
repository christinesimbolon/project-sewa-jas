<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pesanan', function (Blueprint $table) {
            // Denda dihitung per baris pesanan (satu baris = satu item jas).
            $table->unsignedInteger('hari_terlambat')->default(0)->after('tanggal_dikembalikan');
            $table->unsignedBigInteger('denda_per_hari')->default(0)->after('hari_terlambat');
            $table->unsignedBigInteger('total_denda')->default(0)->after('denda_per_hari');
            // Penanda bahwa denda sudah final dan tidak boleh dihitung ulang.
            $table->timestamp('denda_dihitung_pada')->nullable()->after('total_denda');
            $table->index('denda_dihitung_pada');
        });
    }

    public function down(): void
    {
        Schema::table('pesanan', function (Blueprint $table) {
            $table->dropIndex(['denda_dihitung_pada']);
            $table->dropColumn([
                'hari_terlambat',
                'denda_per_hari',
                'total_denda',
                'denda_dihitung_pada',
            ]);
        });
    }
};
