<<<<<<< HEAD
# SIKEBAS — Sistem Pendukung Keputusan Kelayakan Beasiswa Mahasiswa (Fuzzy Sugeno)

Aplikasi Web **SIKEBAS** dibangun menggunakan **PHP 8** dan **MySQL** untuk memenuhi proyek **Ujian Akhir Semester (UAS) — Sistem Pakar (COM620305)**, Program Studi S1 Sistem Informasi, FMIPA Universitas Lampung.

## 1. Fitur Utama Aplikasi
1. **Alur Input – Proses Sugeno – Output Transparan:**
   - **Input Crisp:** IPK (`0.00–4.00`), Penghasilan Orang Tua (`0–15` juta Rp/bulan), dan Skor Prestasi & Keaktifan (`0–100` poin).
   - **Fuzzifikasi:** Menampilkan derajat keanggotaan $\mu(x)$ tiap himpunan fuzzy input.
   - **Evaluasi Basis Aturan (27 Rule IF–THEN Sugeno Orde-Nol):** Menampilkan seluruh aturan yang terpicu (*fired rules*) lengkap dengan operator `MIN` ($\alpha_i$), nilai konsekuen konstan $z_i \in \{20, 55, 90\}$, dan hasil kali $\alpha_i \cdot z_i$.
   - **Defuzzifikasi Weighted Average:** Menghitung $z^* = \frac{\sum (\alpha_i \cdot z_i)}{\sum \alpha_i}$ secara deterministik.
   - **Output & Rekomendasi:** Kategori kelayakan (*Tidak Layak*, *Dipertimbangkan*, *Sangat Layak*) dan rekomendasi tindakan bagi panitia seleksi.
2. **Visualisasi Kurva Interaktif (HTML5 Canvas):**
   - Menampilkan kurva keanggotaan 3 variabel input beserta titik potong $\mu(x)$, serta diagram **Singleton Output Sugeno** (`z = 20, 55, 90`) dengan tinggi bobot aturan aktif dan garis vertikal hasil **Weighted Average ($z^*$)**.
3. **Database MySQL (PDO):**
   - Menyimpan hasil evaluasi pendaftar ke `sikebas_db.evaluations` dan menampilkan **Peringkat Kelayakan Beasiswa** secara otomatis (tertinggi ke terendah).
4. **Pemodelan Matematis & Validasi 10 Skenario Uji:**
   - Tabel lengkap 10 skenario uji (ekstrem bawah, normal, transisi antar-himpunan, ekstrem atas) + **2 Kasus Uji Manual** (`UJI-01` & `UJI-02`) dengan lembar perhitungan step-by-step dan bukti galat `< 1%`.

## 2. Struktur Direktori
```text
sikebas-fuzzy-php/
├── index.php                  # Antarmuka web utama (5 tab: Simulasi, Model, Uji 10 Data, Riwayat MySQL, Identitas)
├── api.php                    # Endpoint JSON (evaluasi Sugeno real-time & CRUD MySQL)
├── database/
│   └── schema.sql             # Skema database MySQL (sikebas_db.evaluations)
├── src/
│   ├── config.php             # Identitas kelompok, DB_CONFIG, variabel fuzzy, 27 rule base, dan 10 data uji
│   ├── Database.php           # Koneksi PDO MySQL + auto-init tabel & CRUD peringkat
│   └── FuzzySugeno.php        # Kelas mesin inferensi Sugeno Orde-Nol (Fuzzifikasi -> MIN -> Weighted Average)
├── assets/
│   ├── css/style.css          # Desain antarmuka responsif
│   └── js/app.js              # Fetch API, sinkronisasi slider, CRUD riwayat, dan visualisasi Canvas
├── tests/
│   └── verify_test_cases.php  # Skrip CLI verifikasi 10 data uji & akurasi < 1% terhadap manual
└── README.md                  # Petunjuk instalasi dan eksekusi
```

## 3. Petunjuk Instalasi & Eksekusi
**Prasyarat:** PHP 8.0+ dan MySQL/MariaDB (bawaan XAMPP atau Laragon).

### Opsi A — Menggunakan PHP Built-in Server + MySQL (XAMPP/Laragon)
1. Nyalakan service **MySQL** di XAMPP/Laragon.
2. (Opsional) Sesuaikan `DB_CONFIG` di `src/config.php` bila host/user/password MySQL berbeda dari default (`127.0.0.1`, `root`, tanpa password). Database `sikebas_db` dan tabel `evaluations` otomatis dibuat saat pertama kali diakses, atau Anda dapat mengimpor `database/schema.sql` lewat phpMyAdmin.
3. Buka terminal / PowerShell di dalam folder proyek `sikebas-fuzzy-php` dan jalankan:
   ```powershell
   php -S localhost:8000
   ```
4. Buka browser dan kunjungi `http://localhost:8000`.

### Opsi B — Menggunakan XAMPP / Laragon Apache
1. Salin folder `sikebas-fuzzy-php` ke `htdocs/` (XAMPP) atau `www/` (Laragon).
2. Nyalakan service Apache & MySQL.
3. Buka `http://localhost/sikebas-fuzzy-php`.

### Menjalankan Skrip Uji Validasi CLI
```powershell
php tests/verify_test_cases.php
```

## 4. Kustomisasi Identitas Kelompok
Buka `src/config.php` lalu ubah konstanta `GROUP_IDENTITY` dengan Nama Lengkap, NPM, dan pembagian tugas 4 anggota kelompok Anda.
=======
# SIKEBAS
>>>>>>> bf65c91855516e187e26d856824c3ca9ad72fd34
