<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('promo', function (Blueprint $table) {
            $table->id();
            $table->string('judul', 120);
            $table->text('deskripsi')->nullable();
            $table->string('gambar');                       // path banner di storage/app/public/promo
            $table->date('tanggal_mulai')->nullable();      // kosong = langsung berlaku
            $table->date('tanggal_selesai')->nullable();    // kosong = tanpa batas akhir
            $table->boolean('is_aktif')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('promo');
    }
};