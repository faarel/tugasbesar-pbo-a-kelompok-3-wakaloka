<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Enam tabel sesuai ERD Wakaloka (dbdiagram.io) (relasi M:N dipecah menjadi detail_produk_pesanan).
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pengguna', function (Blueprint $t) {
            $t->id('id_pengguna');
            $t->string('nama', 100);
            $t->string('email', 150)->unique();
            $t->string('no_telp', 20)->unique();
            $t->string('password_hash');
            $t->enum('peran', ['wisatawan', 'petugas'])->default('wisatawan');
            $t->char('token_hash', 64)->nullable()->index(); // hash SHA-256 dari token API
        });

        Schema::create('wisata', function (Blueprint $t) {
            $t->id('id_wisata');
            $t->string('nama_wisata', 100);
            $t->string('kategori', 50);
            $t->text('deskripsi');
            $t->unsignedInteger('harga_tiket');
            $t->decimal('rating', 2, 1);
            $t->string('foto');
        });

        Schema::create('produk_umkm', function (Blueprint $t) {
            $t->id('id_produk');
            $t->foreignId('id_wisata')->constrained('wisata', 'id_wisata')->cascadeOnDelete();
            $t->string('nama_produk', 100);
            $t->unsignedInteger('harga');
        });

        Schema::create('pemesanan', function (Blueprint $t) {
            $t->id('id_pemesanan');
            $t->foreignId('id_pengguna')->constrained('pengguna', 'id_pengguna');
            $t->foreignId('id_wisata')->constrained('wisata', 'id_wisata');
            $t->dateTime('tgl_pesan');
            $t->date('tgl_kunjungan');
            $t->unsignedSmallInteger('jumlah_orang');
            $t->unsignedInteger('harga_tiket'); // salinan harga saat dipesan (BR-09)
            $t->unsignedInteger('total');
        });

        Schema::create('tiket', function (Blueprint $t) {
            $t->uuid('id_tiket')->primary(); // BR-05
            $t->foreignId('id_pemesanan')->unique()->constrained('pemesanan', 'id_pemesanan');
            $t->enum('status_tiket', ['aktif', 'terpakai'])->default('aktif'); // kedaluwarsa dihitung dari tgl_berlaku
            $t->date('tgl_berlaku');
        });

        Schema::create('detail_produk_pesanan', function (Blueprint $t) {
            $t->foreignId('id_pemesanan')->constrained('pemesanan', 'id_pemesanan')->cascadeOnDelete();
            $t->foreignId('id_produk')->constrained('produk_umkm', 'id_produk');
            $t->unsignedSmallInteger('jumlah');
            $t->unsignedInteger('harga_satuan');
            $t->primary(['id_pemesanan', 'id_produk']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('detail_produk_pesanan');
        Schema::dropIfExists('tiket');
        Schema::dropIfExists('pemesanan');
        Schema::dropIfExists('produk_umkm');
        Schema::dropIfExists('wisata');
        Schema::dropIfExists('pengguna');
    }
};
