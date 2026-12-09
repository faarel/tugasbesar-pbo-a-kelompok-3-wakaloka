<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Domain\Contracts\DapatDihitung;
use App\Domain\Tagihan\ItemProdukUmkm;
use App\Domain\Tagihan\ItemTiket;
use App\Domain\Tagihan\Tagihan;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class TagihanTest extends TestCase
{
    /** Sembilan skenario total dari Figma (halaman Checkout A sampai I). Format: harga tiket, orang, [produk], total. */
    public static function skenarioFigma(): array
    {
        $tenun = [[1, 'Tenun Gelo', 190000, 1]];

        return [
            'A Tomia 1 orang + 1 Tenun Gelo' => [25000, 1, $tenun, 215000],
            'B Tomia 1 orang tanpa UMKM' => [25000, 1, [], 25000],
            'C Tomia 2 orang + 1 Tenun Gelo' => [25000, 2, $tenun, 240000],
            'D Tomia 3 orang + 2 Tenun Gelo' => [25000, 3, [[1, 'Tenun Gelo', 190000, 2]], 455000],
            'E Mangrove Sombano 3 orang' => [25000, 3, [], 75000],
            'F Pantai Pulau Anano 2 orang' => [59000, 2, [], 118000],
            'G Pulau Binongko 5 orang' => [50000, 5, [], 250000],
            'H Pulau Hoga 4 orang' => [150000, 4, [], 600000],
            'I Goa Kontamale 2 orang' => [20000, 2, [], 40000],
        ];
    }

    #[DataProvider('skenarioFigma')]
    public function test_total_sesuai_rumus(int $hargaTiket, int $orang, array $produk, int $total): void
    {
        $t = Tagihan::untuk('Destinasi', $hargaTiket, $orang);
        foreach ($produk as [$id, $nama, $harga, $jumlah]) {
            $t->tambahProduk($id, $nama, $harga, $jumlah);
        }

        $this->assertSame($total, $t->subtotal());
    }

    public function test_tagihan_memiliki_barisnya_sebagai_komposisi(): void
    {
        $t = Tagihan::untuk('Tomia', 25000, 2);
        $this->assertCount(1, $t->items());
        $this->assertInstanceOf(ItemTiket::class, $t->items()[0]);

        $t->tambahProduk(1, 'Tenun Gelo', 190000, 1);
        $t->tambahProduk(1, 'Tenun Gelo', 190000, 0); // jumlah nol diabaikan
        $this->assertCount(2, $t->items());
        $this->assertCount(1, $t->produk());
        $this->assertInstanceOf(ItemProdukUmkm::class, $t->produk()[0]);
        $this->assertSame(1, $t->produk()[0]->idProduk());
    }

    public function test_banyak_kelas_mengimplementasikan_interface_dapat_dihitung(): void
    {
        $this->assertInstanceOf(DapatDihitung::class, new ItemTiket('Tiket', 1000, 1));
        $this->assertInstanceOf(DapatDihitung::class, new ItemProdukUmkm(1, 'Produk', 1000, 1));
        $this->assertInstanceOf(DapatDihitung::class, Tagihan::untuk('Tomia', 1000, 1));
    }

    public function test_item_turunan_memakai_perhitungan_induk(): void
    {
        $this->assertSame(75000, (new ItemTiket('Tiket', 25000, 3))->subtotal());
        $this->assertSame(380000, (new ItemProdukUmkm(1, 'Tenun Gelo', 190000, 2))->subtotal());
        $this->assertSame('tiket', (new ItemTiket('Tiket', 25000, 3))->jenis());
        $this->assertSame('produk_umkm', (new ItemProdukUmkm(1, 'Tenun Gelo', 190000, 2))->jenis());
    }

    public function test_jumlah_nol_ditolak(): void
    {
        $this->expectException(InvalidArgumentException::class);
        new ItemTiket('Tiket', 25000, 0);
    }
}
