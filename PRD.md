# PRD: Fitur Mutasi Stok Barang

## Masalah
Saat ini aplikasi Admin Inventaris Barang hanya menyimpan nilai stok saat ini (kolom `stok` pada tabel `barang`) tanpa mencatat riwayat perubahan stok. Admin tidak mengetahui kapan stok bertambah atau berkurang, siapa yang mengubahnya, dan alasan mengapa stok berubah. Hal ini menyebabkan kesulitan saat melakukan rekonﬁrmasi antara stok fisik dan stok sistem.

## Penggunanya siapa
Admin gudang atau admin inventaris yang bertanggung jawab mencatat setiap kali barang masuk (pembelian) atau keluar (peminjaman/pakai) ke dalam sistem inventaris.

## Out of scope
- Fitur transaksi pembelian atau penjualan lengkap dengan pembayaran.
- Fitur pengajuan persetujuan mutasi (workflow approval).
- Fitur laporan PDF atau export data.
- Modul manajemen user selain akun admin yang sudah ada.

## Acceptance Criteria
1. Admin dapat mencatat mutasi stok masuk melalui endpoint POST /api/stok-mutasi dengan kode HTTP 201.
2. Admin dapat mencatat mutasi stok keluar melalui endpoint POST /api/stok-mutasi dengan kode HTTP 201.
3. Permintaan stok keluar yang menyebabkan stok barang menjadi negatif DITOLAK dengan kode HTTP 422. Aturan bisnis: stok tidak boleh negatif; aturan ini tidak dapat ditebak hanya dari nama tabel `stok_mutas`.
4. Saat mencatat mutasi masuk, nilai `stok` pada tabel `barang` bertambah sesuai jumlah mutasi.
5. Saat mencatat mutasi keluar, nilai `stok` pada tabel `barang` berkurang sesuai jumlah mutasi.
6. Mencatat mutasi untuk barang yang tidak ada menghasilkan kode HTTP 404.