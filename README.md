# Create Eve Blog

Platform blog multi-penulis untuk [blog.create-eve.com](https://blog.create-eve.com), dibangun dengan Laravel. Penulis membuat artikel, admin meninjau dan menerbitkannya, dan pembaca bisa menjelajah, mencari, berkomentar, serta menyimpan artikel.

## Fitur

**Pembaca**
- Homepage: artikel featured, trending, paling banyak didiskusikan, topik populer, dan artikel terbaru.
- Search bar dan chip kategori di homepage, Editor's Pick (otomatis), Collections (3 tag teratas), dan Writer of the Week (otomatis).
- Halaman `/explore` dengan filter kategori, tag, dan pencarian; saran pencarian (autocomplete) di navbar.
- Komentar dan balasan, like, bookmark, serta notifikasi.
- Berlangganan weekly digest dengan konfirmasi email (double opt-in). Digest dikirim otomatis setiap **Senin pukul 08:00 WIB**: maksimal 5 artikel terpopuler dari 7 hari terakhir, lengkap dengan tautan unsubscribe. Tidak dikirim bila minggu itu tidak ada artikel baru.

**Penulis**
- Registrasi dengan verifikasi OTP email, reset password, dan profil (avatar, bio).
- Editor artikel berbasis section (teks Quill, gambar, video, GIF) dengan posisi gambar yang bisa digeser.
- Cover artikel juga bisa digeser (seret atau tombol panah) untuk memilih bagian yang tampil; titik fokusnya dipakai di semua ukuran tampilan cover (halaman baca, kartu, featured, thumbnail). Rasio yang disarankan 16:9, minimal 1200 × 675 px.
- Alur status artikel: `draft` → `pending` → `published` (atau `rejected` dengan catatan admin).

**Admin**
- Dashboard untuk menyetujui, menolak, menerbitkan, membatalkan terbit, dan menghapus artikel (termasuk aksi massal), menandai artikel featured, serta mengelola tag.
- Mengubah role pengguna (promote / demote), mengedit halaman About, Legal Notice, dan Privacy Policy.

## Teknologi

| Bagian | Teknologi |
|---|---|
| Backend | PHP 8.4, Laravel 13 |
| Frontend | Blade, Tailwind CSS 4, Vite 8, Quill 2 |
| Database | MySQL 8.4 |
| Queue dan cache | driver `database` |
| Email | SMTP (Mailpit saat development) |

> `composer.json` mensyaratkan `php: ^8.4`. Paket Symfony 8 di `composer.lock` butuh PHP 8.4.1 atau lebih baru, jadi gunakan PHP 8.4.1+ (di cPanel, pastikan domain memakai `alt-php84` dan ekstensi `pdo_mysql` aktif).

## Menjalankan dengan Podman (disarankan)

Tidak perlu memasang PHP, Node, atau MySQL di komputer Anda. Kebutuhan: `podman` dan `podman-compose`.

```bash
git clone git@github.com:Trstani/blogwebsite.git
cd blogwebsite
```

Bangun image (pakai `--network=host` karena jaringan bawaan podman rootless bisa macet saat `apt-get update`):

```bash
podman build --network=host --target app-dev  -t localhost/blogwebsite-app-dev:latest .
podman build --network=host --target vite-dev -t localhost/blogwebsite-vite-dev:latest .
```

Jalankan semua service:

```bash
podman-compose up -d
```

Pada start pertama, container `app` otomatis membuat `.env`, menjalankan `composer install`, membuat `APP_KEY`, dan menjalankan migrasi.

| Service | Alamat |
|---|---|
| Aplikasi | http://localhost:8000 |
| Vite (HMR) | http://localhost:5173 |
| Mailpit (semua email keluar) | http://localhost:8025 |
| MySQL dari host | `127.0.0.1:3307` (user `blog`, password `blogsecret`) |

Perintah yang sering dipakai:

```bash
podman-compose logs -f app                    # lihat log
podman-compose exec app php artisan <perintah>
podman-compose exec app composer <perintah>
podman-compose down                           # berhenti (data DB tetap di volume)
podman-compose down -v                        # berhenti dan hapus data DB, vendor, node_modules
```

Isi data awal (kategori dan halaman legal):

```bash
podman-compose exec app php artisan db:seed --class=CategorySeeder
podman-compose exec app php artisan db:seed --class=LegalPageSeeder
```

Menjadikan akun sebagai admin: daftar dulu lewat `/auth`, lalu ubah kolom `role` menjadi `admin` atau `super_admin`:

```bash
podman-compose exec app php artisan tinker --execute="App\Models\User::where('email','email@anda.com')->update(['role'=>'super_admin']);"
```

Setelah mengubah `composer.lock`, container `app` menyinkronkan `vendor/` sendiri saat restart. Setelah mengubah `package-lock.json`, jalankan `podman-compose down -v` lalu bangun ulang image `vite-dev`.

## Menjalankan tanpa container

Butuh PHP 8.4 (ekstensi `pdo_mysql`, `gd`, `zip`, `intl`, `mbstring`, `bcmath`), Composer, Node 22, dan MySQL.

```bash
composer setup            # install, salin .env, key:generate, migrate, npm build
# atur DB_* dan MAIL_* di .env, lalu:
composer dev              # artisan serve + queue:listen + vite
```

## Konfigurasi penting

Salinan lengkap ada di `.env.example`.

| Variabel | Keterangan |
|---|---|
| `DB_*` | Koneksi MySQL |
| `MAIL_*` | SMTP untuk OTP dan email konfirmasi subscribe |
| `QUEUE_CONNECTION=database` | Email dikirim lewat queue, jadi `php artisan queue:work` harus berjalan |
| `CACHE_STORE=database` | Highlight homepage di-cache 1 jam; `php artisan cache:clear` untuk melihat perubahan langsung |

Tugas terjadwal (`php artisan schedule:work`, atau cron `schedule:run` di server): `cleanup:expired-otp` (harian), `cleanup:orphan-images` (harian pukul 02:00), dan `digest:send-weekly` (Senin 08:00 WIB). Digest diantrekan, jadi `queue:work` juga harus berjalan.

Perintah digest bisa dijalankan manual:
```bash
php artisan digest:send-weekly --dry-run   # lihat artikel dan jumlah penerima, tanpa mengirim
php artisan digest:send-weekly             # antrekan sekarang (tiap pelanggan maksimal 1x per 6 hari)
php artisan digest:send-weekly --force --delay=15   # abaikan batas mingguan; jeda 15 detik antar email
php artisan digest:send-weekly --to=anda@example.com # kirim SATU email uji ke alamat itu saja
```
Opsi `--to` mengirim langsung (terlihat jika SMTP gagal), tidak mengantre ke pelanggan lain, dan tidak mengubah `last_digest_at`, jadi aman dipakai kapan saja tanpa mengganggu jadwal Senin. Bila alamat itu bukan pelanggan, tautan unsubscribe di emailnya tidak berfungsi.
Batas kirim email hosting bersama biasanya terbatas per jam; atur `--delay` bila jumlah pelanggan besar.

## Struktur singkat

```
app/Services/HomepageHighlights.php   Editor's Pick, Collections, Writer of the Week
app/Http/Controllers/                 Article, Search, Subscriber, dll.
routes/                               web, auth, writer, admin, dashboard, articles
resources/views/MainPage/             halaman utama
resources/views/components/           komponen Blade (<x-nama>)
Dockerfile, compose.yaml, container/  environment development Podman
```

Route sebagian besar berupa closure di `routes/*.php`. Folder `tests/` tidak dilacak di git (ada di `.gitignore` sejak commit `daa0512`), jadi repo ini belum menyertakan pengujian otomatis; pengujian dilakukan manual.

## Kontribusi

- Kembangkan setiap fitur di branch terpisah, lalu buat pull request ke `master` setelah diuji.
- Pesan commit memakai [Conventional Commits](https://www.conventionalcommits.org/), misalnya `feat(home): ...`, `fix(newsletter): ...`, `chore(docker): ...`.

## Lisensi

MIT, sesuai `composer.json`.
