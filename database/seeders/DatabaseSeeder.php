<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/** Data dummy dirancang sendiri oleh kelompok (bukan dataset publik). */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $wisata = [
            [1, 'Tomia Puncak Khayangan', 'Sabana & laut', 'Sabana hijau dan laut lepas di Pulau Tomia. Nikmati panorama saat matahari terbit atau terbenam.', 25000, 5.0, 'tomia'],
            [2, 'Mangrove Sombano', 'Hutan mangrove', 'Alur air di tengah hutan mangrove Sombano, Pulau Kaledupa, untuk mengenal sisi Wakatobi yang tenang.', 25000, 4.7, 'mangrove'],
            [3, 'Pantai Pulau Anano', 'Pantai & pulau', 'Pasir putih dan perairan biru jernih di sekitar pulau kecil Anano.', 59000, 5.0, 'anano'],
            [4, 'Pulau Binongko', 'Pantai & budaya', 'Lanskap karang, perairan dangkal dan deretan kelapa di ujung tenggara Wakatobi.', 50000, 5.0, 'binongko'],
            [5, 'Pulau Hoga', 'Dunia bawah laut', 'Terumbu karang dekat permukaan, air jernih, dan pantai berpasir putih.', 150000, 5.0, 'hoga'],
            [6, 'Goa Kontamale', 'Gua air alami', 'Kolam alami dari batuan kapur dengan air biru kehijauan yang jernih.', 20000, 4.8, 'kontamale'],
        ];
        foreach ($wisata as [$id, $nama, $kategori, $deskripsi, $harga, $rating, $foto]) {
            DB::table('wisata')->updateOrInsert(['id_wisata' => $id], [
                'nama_wisata' => $nama, 'kategori' => $kategori, 'deskripsi' => $deskripsi,
                'harga_tiket' => $harga, 'rating' => $rating, 'foto' => "assets/img/$foto.jpg",
            ]);
        }

        DB::table('produk_umkm')->updateOrInsert(['id_produk' => 1], ['id_wisata' => 1, 'nama_produk' => 'Tenun Gelo', 'harga' => 190000]);
    }
}
