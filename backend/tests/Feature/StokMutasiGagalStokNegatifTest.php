<?php

namespace Tests\Feature;

use App\Models\Barang;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Pengujian fitur mutasi stok: Acceptance Criteria #3
 *
 * Stok keluar yang menyebabkan stok barang menjadi negatif DITOLAK
 * dengan kode HTTP 422. Aturan ini tidak dapat ditebak hanya dari
 * nama tabel `stok_mutas`.
 */
class StokMutasiGagalStokNegatifTest extends TestCase
{
    use RefreshDatabase;

    private function tokenAdmin(): string
    {
        $user = User::create([
            'name' => 'Admin Inventaris',
            'email' => 'admin@inventaris.test',
            'password' => bcrypt('password123'),
        ]);

        return $user->createToken('test-token')->plainTextToken;
    }

    private function authed(string $method, string $uri, array $data = [])
    {
        return $this->withHeader('Authorization', 'Bearer '.$this->tokenAdmin())
            ->json($method, $uri, $data);
    }

    public function test_stok_keluar_melebihi_tersedia_ditolak_422(): void
    {
        // Barang dengan stok hanya 1 unit.
        Barang::create([
            'kode_barang' => 'BRG-STOK-01',
            'nama_barang' => 'Barang Stok Sedikit',
            'kategori' => 'Uji',
            'stok' => 1,
            'harga' => 100000,
        ]);

        // Mencoba mengeluarkan 5 unit (melebihi stok 1).
        $response = $this->authed('POST', '/api/stok-mutasi', [
            'barang_id' => 1,
            'tipe' => 'keluar',
            'jumlah' => 5,
            'keterangan' => 'Uji stok negatif',
        ]);

        $response->assertStatus(422);

        // Tidak ada mutasi yang tersimpan karena ditolak.
        $this->assertDatabaseCount('stok_mutas', 0);
    }

    public function test_endpoint_stok_masih_belum_ada_mengembalikan_404_atau_500_sebelum_implementasi(): void
    {
        // Test ini berfungsi sebagai indikator bahwa endpoint /api/stok-mutasi
        // belum diimplementasi. Setelah implementasi, test ini harus diubah
        // atau diganti dengan test positif.
        $response = $this->authed('POST', '/api/stok-mutasi', [
            'barang_id' => 1,
            'tipe' => 'masuk',
            'jumlah' => 1,
        ]);

        $response->assertStatus(404);
    }
}