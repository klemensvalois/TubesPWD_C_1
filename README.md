# Sistem Informasi LMS (Learning Management System)

Aplikasi web manajemen pembelajaran berbasis PHP dan MySQL dengan tiga peran pengguna: Admin, Dosen, dan Mahasiswa.

## Fitur Utama

- **Admin:** Mengelola data fakultas, program studi, kelas, akun dosen/mahasiswa, serta menanggapi laporan pengguna.
- **Dosen:** Mengunggah materi perkuliahan, membuat tugas, mengatur perpanjangan deadline, dan memberi nilai.
- **Mahasiswa:** Mengakses materi, menandai materi selesai, mengumpulkan tugas, serta mengirim pesan.

## Persyaratan Sistem

- PHP 7.4 atau lebih baru
- MySQL / MariaDB
- Web Server (XAMPP, Laragon, atau sejenisnya)

## Langkah Instalasi

1. **Pindahkan Folder Proyek**
   Letakkan folder proyek ke direktori root server lokal Anda (misalnya `C:\xampp\htdocs\lms`).

2. **Import Database**
   - Buka phpMyAdmin (`http://localhost/phpmyadmin`).
   - Pilih tab **Import**, lalu pilih file `schema.sql`.
   - Klik **Import / Go**. File ini akan otomatis membuat 3 database (`lms_admin`, `lms_dosen`, dan `lms_mahasiswa`) beserta seluruh tabel dan data awalnya.

3. **Jalankan Aplikasi**
Buka browser dan akses `http://localhost/lms`.

## Akun Default

Gunakan akun berikut untuk login pertama kali sebagai Admin:

* **Username:** `admin`
* **Email:** `admin@lms.local`
* **Password:** `password`
