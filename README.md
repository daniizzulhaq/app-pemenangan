# Koncone Dede — Pendataan Tim Pemenangan

Aplikasi pendataan pendukung berjenjang tingkat kabupaten (Kabupaten > Kecamatan > Desa > RT/TPS).
Laravel 12 · Blade + Tailwind · spatie/laravel-permission · maatwebsite/excel · Pest.

## Menjalankan

```bash
composer install
npm install && npm run build
cp .env.example .env   # atur DB_* ke MySQL
php artisan key:generate
php artisan migrate --seed
php artisan serve
```

Tes: `php artisan test`

## Akun contoh (seeder)

Password semua akun: `password`

| Role    | Username           | Wilayah                              |
|---------|--------------------|--------------------------------------|
| admin   | `admin`            | Semua                                |
| korkab  | `082324327280`     | Kabupaten Pemalang                   |

Wilayah awal mencakup 14 kecamatan Kabupaten Pemalang beserta 223 desa/kelurahan (212 desa dan 11 kelurahan), termasuk Sodong Basari di Kecamatan Belik. Pilihan desa otomatis mengikuti kecamatan. Setiap desa/kelurahan dilengkapi pilihan **RT/TPS 01–50** (total 11.150 pilihan) untuk penempatan akun Korte dan anggota. Admin dapat menambahkan/mengubah desa/kelurahan serta RT/TPS melalui **Master Wilayah**. Seluruh role tersedia sejak awal.

Daftar nama mengacu pada [Peta Desa Puspindes Pemalang](https://puspindes.pemalangkab.go.id/peta-desa-kabupaten-pemalang/), diperbarui dengan [daftar 13 desa Kecamatan Belik](https://belik.pemalangkab.go.id/potensi-wilayah/) dan dicocokkan dengan [jumlah 212 desa dan 11 kelurahan dari Pemkab Pemalang](https://pemalangkab.go.id/2026/11/pilkades-serentak-di-pemalang-berjalan-aman-dan-lancar). Verifikasi: 6 Desember 2026. Jalankan `php artisan db:seed --class=WilayahSeeder` untuk melengkapi database yang sudah ada, tanpa menghapus data manual atau membuat duplikat pada pasangan kecamatan/nama yang sama.
Data anggota awal kosong; seeder standar tidak membuat anggota dummy. Role anggota tetap tersedia untuk pendaftaran anggota baru.
Pengisian wilayah anggota mengikuti jenjang: Korkab memilih kecamatan tanpa desa/RT, Korcam memilih desa tanpa RT/TPS, Kordes memilih RT/TPS, dan Korte otomatis memakai RT/TPS akunnya. Korcam dapat melengkapi desa anggota dari Korkab, lalu Kordes melengkapi RT/TPS. Data yang belum lengkap ditandai pada rekap dashboard. Saat atasan mengedit, rincian desa/RT yang sudah terisi dipertahankan selama wilayah induknya tidak berubah. Admin tetap dapat memilih wilayah hingga RT/TPS.
Pembuatan akun melalui **Kelola Akun > Buat Akun** mengikuti jenjang: Admin dapat membuat Korkab, Korcam, Kordes, dan Korte; Korkab dapat membuat Korcam, Kordes, dan Korte; Korcam membuat Kordes di kecamatannya; Kordes membuat Korte di desanya. Akun baru tercatat sebagai bawahan pembuatnya dan wajib mengganti password saat login pertama.
Foto anggota bersifat opsional dan bisa diunggah saat tambah/ubah anggota (JPG, PNG, WebP; maksimal 2 MB). Foto disimpan di penyimpanan privat dan hanya dapat diakses oleh akun yang berhak melihat anggota tersebut.
Menu **Upload C1** berada di atas **Kelola Akun** pada sidebar dan di menu **Lainnya** pada ponsel. Hanya Admin dan Kordes yang dapat mengaksesnya. Admin dapat mengunggah foto untuk seluruh desa; Kordes hanya untuk desanya sendiri. Pilih kecamatan, desa, dan RT/TPS, lalu unggah foto JPG, PNG, atau WebP maksimal 2 MB dengan catatan opsional. Satu RT/TPS dapat memiliki beberapa foto/halaman. Daftar foto dapat difilter berdasarkan wilayah, dilihat, dan diunduh melalui akses privat. Untuk pemasangan yang sudah ada, jalankan `php artisan migrate --force` dan sertakan `public/build` terbaru.
Foto profil Admin, Korkab, Korcam, Kordes, dan Korte ditampilkan di bawah sapaan nama pada dashboard. Pemilik akun dapat memilih foto lalu menekan **Simpan Foto** di dashboard; admin/atasan yang berwenang juga dapat mengisi foto saat membuat atau mengedit akun melalui **Kelola Akun**. Format JPG, PNG, atau WebP, maksimal 2 MB. Untuk memperbarui hosting yang sudah terpasang, sertakan file aplikasi dan `public/build` terbaru lalu jalankan `php artisan migrate --force` dan `php artisan view:clear`.
Nomor rekening anggota juga opsional, dapat ditambah/diubah/dikosongkan, serta ditampilkan pada detail, profil, dan export Excel. Nomor rekening disimpan sebagai teks agar angka nol di depan tetap utuh.
Tanggal lahir pada anggota dan akun koordinator bersifat opsional. Isian tersedia pada tambah/ubah data, ditampilkan pada detail dan profil, serta ikut dalam export anggota. Tanggal yang tidak valid atau berada di masa depan ditolak.
**Ganti/hapus akun contoh sebelum dipakai sungguhan.**

## Struktur kode

- `app/Enums/Role.php` — daftar role, jenjang, role yang boleh dibuat.
- `app/Models/*` — scope `visibleTo(User)` di `User` & `Anggota` (data sesuai wilayah).
- `app/Policies/*` — hak edit/hapus anggota & kelola akun.
- `app/Actions/*` — logika bisnis (buat anggota + akun otomatis, buat koordinator, reset password, import wilayah).
- `app/Services/WilayahScope.php` — cakupan wilayah user (dropdown berjenjang & validasi).
- `app/Services/DashboardService.php` — kartu, rekap drill-down, ranking.
- `app/Services/ActivityLogger.php` — pencatatan ke `activity_logs`.
- `app/Exports/AnggotaExport.php` — export `FromQuery` (dibaca per chunk).

## Hak export

Export Excel memakai permission `export anggota` (default: admin & korkab).
Bisa diberikan ke user lain: `$user->givePermissionTo('export anggota')`.
