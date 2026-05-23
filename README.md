# Sistem Pendaftaran Mahasiswa Baru (SI-PMB)

Aplikasi web sederhana untuk memfasilitasi proses pendaftaran mahasiswa baru, pencatatan nilai ujian, dan pemilihan fakultas. Aplikasi ini dibangun dengan PHP Native (Procedural) dan MySQL, dirancang agar memenuhi standar uji kompetensi (Sertikom) pengembangan web dasar.

## 1. Daftar Aktor

Sistem ini melibatkan 3 (tiga) peran utama:
1. **Calon Mahasiswa (`mahasiswa`)**: Pendaftar yang akan melengkapi data pribadinya dan mendaftar ke fakultas pilihan.
2. **Petugas PMB (`petugas_pmb`)**: Staf operasional yang bertugas memverifikasi, mengubah data nilai pendaftar, dan mengurus pendaftaran fakultas.
3. **Sysadmin (`sysadmin`)**: Administrator sistem yang mengelola pengguna (akun), mengatur data secara penuh, dan memantau kesehatan server.

---

## 2. Functional Requirements (Kebutuhan Fungsional)

1. **Otentikasi & Otorisasi:** Sistem harus menyediakan fitur Login dan Logout dengan pembagian hak akses menu (Role-Based Access Control) yang ketat.
2. **Manajemen Akun (Sysadmin):** Sistem harus memungkinkan Sysadmin untuk melihat, menambah, memperbarui, dan menghapus seluruh akun di dalam sistem.
3. **Otomatisasi Profil:** Sistem harus secara otomatis membuatkan profil mahasiswa (membuat `NIM/No. Pendaftaran` dan set `Nilai Ujian` awal 0) di tabel mahasiswa setiap kali Sysadmin membuatkan Akun dengan role `mahasiswa`.
4. **Manajemen Data Mahasiswa (Sysadmin & Petugas):** 
   - Sysadmin dapat melihat, mengubah nama/nilai ujian, dan menghapus pendaftar.
   - Petugas PMB dapat melihat dan mengubah nama/nilai ujian pendaftar (tanpa akses hapus).
5. **Pendaftaran Fakultas:** Sistem harus memungkinkan pendaftaran fakultas untuk mahasiswa. Pendaftaran harus divalidasi ketersediaan kuotanya. Jika kuota `terisi` telah mencapai `kuota` maksimal, sistem akan menolak pendaftaran.
6. **Manajemen Data Mandiri (Mahasiswa):** Sistem harus memberikan keleluasaan bagi mahasiswa yang telah login untuk memperbarui data pribadinya sendiri (Nama dan Nilai Ujian/IPK) dan memperbarui kata sandinya.
7. **Pemantauan Resource (Monitoring):** Sistem harus menyediakan dashboard pemantauan kondisi koneksi *database* (MySQL) dan *CPU Load* server (khusus diakses oleh Sysadmin).

---

## 3. Non-Functional Requirements (Kebutuhan Non-Fungsional)

1. **Security (Keamanan):** 
   - Password di dalam database tidak boleh disimpan dalam *plain-text*. Harus dienkripsi menggunakan metode `password_hash()` (Bcrypt).
   - Akses halaman dan menu wajib diproteksi dari by-pass URL berdasarkan *role session*.
2. **Usability (Kebergunaan):**
   - Sistem harus memiliki antarmuka yang bersih, intuitif, dan responsif (berbasis Bootstrap 5) sehingga nyaman diakses di PC maupun perangkat genggam.
3. **Performance (Kinerja):**
   - Waktu muat (*load time*) sistem harus cepat karena ditulis menggunakan alur PHP prosedural yang langsung mengeksekusi *query* tanpa *overhead framework*.
4. **Data Integrity (Integritas Data):**
   - Akun user (`akun`) dan Profil user (`mahasiswa`) harus terhubung menggunakan relasi *Foreign Key* (`akun_id`).
   - Apabila akun mahasiswa dihapus, data profil dan riwayat pendaftarannya harus ikut terhapus (*Cascade Delete*).

---

## 4. Daftar Use Case

| Use Case | Aktor Terlibat | Deskripsi |
| :--- | :--- | :--- |
| **Login / Logout** | Sysadmin, Petugas PMB, Mahasiswa | Masuk dan keluar dari sistem sesuai peran. |
| **Manajemen Akun** | Sysadmin | Menambah, Mengedit, dan Menghapus akun user lain. |
| **Manajemen Profil Mandiri** | Sysadmin, Petugas PMB, Mahasiswa | Mengganti nama diri sendiri, kata sandi, dan (khusus Mahasiswa) memperbarui Nilai Ujian. |
| **Kelola Data Pendaftar** | Sysadmin, Petugas PMB | Memantau daftar pendaftar dan memverifikasi (mengedit) Nama serta Nilai Ujian pendaftar. |
| **Hapus Data Pendaftar** | Sysadmin | Menghapus pendaftar yang mengundurkan diri secara permanen. |
| **Pendaftaran Fakultas** | Sysadmin, Petugas PMB, Mahasiswa | Mendaftarkan mahasiswa ke suatu fakultas, dibatasi oleh kontrol *trigger* kuota di MySQL. |
| **Monitoring Server** | Sysadmin | Membaca metrik kapasitas CPU dan koneksi MySQL untuk mencegah *down/overload*. |

---

## 5. Struktur Database Singkat

- **Tabel `akun`**: Menyimpan kredensial (`id`, `username`, `password`, `role`, `nama`).
- **Tabel `mahasiswa`**: Menyimpan profil akademik (`nim`, `nama`, `ipk/nilai_ujian`, `akun_id` yang terhubung ke tabel `akun`).
- **Tabel `fakultas`**: Menyimpan daftar prodi/fakultas beserta batas `kuota` dan jumlah `terisi`.
- **Tabel `pendaftaran_fakultas`**: Tabel relasi mencatat mahasiswa yang mendaftar ke fakultas tertentu (memiliki *Database Trigger* untuk mencegah over-kuota).

---

## 6. Class Diagram / Data Model

Karena sistem ini ditulis menggunakan PHP Prosedural, diagram di bawah merepresentasikan entitas basis data sebagai _Class_ beserta atribusi dan relasi operasionalnya.

```mermaid
classDiagram
    direction BT

    class Akun {
        +int id [PK]
        +varchar username
        +varchar password
        +varchar nama
        +enum role
        +login()
        +updateAkun()
        +tambahAkun()
    }

    class Mahasiswa {
        +varchar nim [PK]
        +varchar nama
        +decimal ipk
        +int akun_id [FK]
        +updateProfil()
    }

    class Fakultas {
        +varchar kode_fakultas [PK]
        +varchar nama_fakultas
        +int kuota
        +int terisi
        +cekKetersediaan()
    }

    class PendaftaranFakultas {
        +int id_daftar [PK]
        +varchar nim [FK]
        +varchar kode_fakultas [FK]
        +timestamp tanggal_daftar
        +prosesDaftar()
        +batalDaftar()
    }

    Mahasiswa "1" --> "1" Akun : memiliki
    PendaftaranFakultas "*" --> "1" Mahasiswa : dimiliki oleh
    PendaftaranFakultas "*" --> "1" Fakultas : memilih
```
