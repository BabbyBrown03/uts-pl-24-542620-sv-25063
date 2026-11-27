# ERD: Tabel stok_mutas

## Tabel: stok_mutas
| Kolom | Tipe | Nullable | Keterangan |
|-------|------|----------|------------|
| id | bigInteger (PK) | No | Primary key auto-increment |
| barang_id | bigInteger (FK) | No | Referensi ke tabel barang.id |
| tipe | enum('masuk','keluar') | No | Tipe mutasi: masuk atau keluar |
| jumlah | unsignedInteger | No | Jumlah stok yang berubah |
| keterangan | text | Yes | Alasan atau catatan mutasi |
| created_at | timestamp | Yes | Waktu mutasi dicatat |
| updated_at | timestamp | Yes | Waktu mutasi terakhir diubah |

## Relasi
- `stok_mutas.barang_id` → `barang.id` (foreign key, on delete cascade)

## Aturan yang ditegakkan di database
- `barang_id` wajib diisi (NOT NULL) dan harus ada di tabel `barang` (foreign key constraint).
- `tipe` hanya bernilai `'masuk'` atau `'keluar'` (ENUM constraint di database).
- `jumlah` wajib diisi dan tidak boleh negatif (`unsignedInteger`).
- `keterangan` boleh kosong (nullable).

## Aturan bisnis di aplikasi (bukan di database)
- Stok keluar tidak boleh membuat nilai `stok` pada tabel `barang` menjadi negatif. Aturan ini tidak dapat ditebak hanya dari nama tabel `stok_mutas` dan ditegakkan pada lapisan aplikasi.