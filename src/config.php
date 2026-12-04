<?php
declare(strict_types=1);

/**
 * Konfigurasi Model Sistem Pendukung Keputusan Fuzzy Sugeno (Orde-Nol)
 * Proyek: SIKEBAS — Sistem Kelayakan Beasiswa Mahasiswa
 */

const APP_NAME  = 'SIKEBAS';
const APP_TITLE = 'SIKEBAS — Sistem Kelayakan Beasiswa Berbasis Fuzzy Logic (Sugeno)';

/**
 * Konfigurasi Koneksi Database MySQL (standar XAMPP / Laragon).
 * Ubah host, port, user, atau password sesuai pengaturan MySQL lokal Anda.
 */
const DB_CONFIG = [
    'host'    => '127.0.0.1',
    'port'    => 3306,
    'dbname'  => 'sikebas_db',
    'user'    => 'root',
    'pass'    => '',
    'charset' => 'utf8mb4',
];

const COURSE_IDENTITY = [
    'course_name' => 'Sistem Pakar (Expert Systems)',
    'course_code' => 'COM620305',
    'credits'     => '3 SKS (2 Teori – 1 Praktikum/Responsi)',
    'semester'    => 'Semester 5 / S1 Sistem Informasi',
    'university'  => 'Universitas Lampung — FMIPA Jurusan Ilmu Komputer',
    'lecturers'   => [
        'Riska Amalia Praptiwi, S.Kom., M.Cs.',
        'Sandi Badiwibowo Atim, M.Kom.',
    ],
    'method'      => 'Fuzzy Inference System — Metode Sugeno Orde-Nol (MIN & Defuzzifikasi Weighted Average)',
];

/**
 * Identitas Kelompok & Pembagian Tugas 4 Anggota (sesuai petunjuk UAS).
 * Edit nama & NPM sesuai anggota kelompok Anda sebelum dikumpulkan.
 */
const GROUP_IDENTITY = [
    'group_name' => 'Kelompok [Isi Nomor] — SIKEBAS (Sistem Kelayakan Beasiswa)',
    'members'    => [
        [
            'name' => 'Anggota 1 (Ketua) [Isi Nama Lengkap]',
            'npm'  => '221705XXXX',
            'role' => 'Perumusan Masalah, Akuisisi Kriteria Beasiswa & Validasi Rule Base',
        ],
        [
            'name' => 'Anggota 2 [Isi Nama Lengkap]',
            'npm'  => '221705XXXX',
            'role' => 'Perancangan Matematis Kurva Keanggotaan & Hitungan Manual Sugeno',
        ],
        [
            'name' => 'Anggota 3 [Isi Nama Lengkap]',
            'npm'  => '221705XXXX',
            'role' => 'Pengembangan Mesin Inferensi Fuzzy Sugeno (PHP), MySQL & API JSON',
        ],
        [
            'name' => 'Anggota 4 [Isi Nama Lengkap]',
            'npm'  => '221705XXXX',
            'role' => 'Antarmuka Web, Visualisasi Kurva & Pengujian 10 Skenario Data Uji',
        ],
    ],
];

/**
 * Definisi Variabel Input & Konsekuen Output (Konstan / Singleton untuk Sugeno Orde-Nol).
 * Tipe Kurva Input:
 * - left_shoulder : [a, b, c, d] -> bernilai 1 pada [a, c], turun linear c..d
 * - triangle      : [a, b, c]    -> naik a..b, turun b..c
 * - trapezoid     : [a, b, c, d] -> naik a..b, datar b..c (nilai 1), turun c..d
 * - right_shoulder: [a, b, c, d] -> naik linear a..b, bernilai 1 pada [b, d]
 */
function getFuzzyVariablesConfig(): array
{
    return [
        'inputs' => [
            'ipk' => [
                'label'   => 'Indeks Prestasi Kumulatif (IPK)',
                'symbol'  => 'X₁',
                'unit'    => 'skala 0–4',
                'min'     => 0.00,
                'max'     => 4.00,
                'step'    => 0.01,
                'default' => 3.65,
                'desc'    => 'Capaian akademik kumulatif mahasiswa pada semester berjalan.',
                'sets'    => [
                    'rendah' => [
                        'label'   => 'Rendah',
                        'type'    => 'left_shoulder',
                        'params'  => [0.00, 0.00, 2.50, 3.00],
                        'color'   => '#ef4444',
                        'formula' => '1 (x ≤ 2.50); (3.00 − x) / 0.50 (2.50 < x < 3.00); 0 (x ≥ 3.00)',
                    ],
                    'sedang' => [
                        'label'   => 'Sedang',
                        'type'    => 'triangle',
                        'params'  => [2.75, 3.25, 3.75],
                        'color'   => '#f59e0b',
                        'formula' => '(x − 2.75) / 0.50 (2.75 < x ≤ 3.25); (3.75 − x) / 0.50 (3.25 < x < 3.75); 0 (lainnya)',
                    ],
                    'tinggi' => [
                        'label'   => 'Tinggi',
                        'type'    => 'right_shoulder',
                        'params'  => [3.45, 3.85, 4.00, 4.00],
                        'color'   => '#10b981',
                        'formula' => '0 (x ≤ 3.45); (x − 3.45) / 0.40 (3.45 < x < 3.85); 1 (x ≥ 3.85)',
                    ],
                ],
            ],
            'penghasilan' => [
                'label'   => 'Penghasilan Orang Tua / Bulan',
                'symbol'  => 'X₂',
                'unit'    => 'juta Rp',
                'min'     => 0.0,
                'max'     => 15.0,
                'step'    => 0.1,
                'default' => 4.1,
                'desc'    => 'Total penghasilan kotor gabungan orang tua atau wali per bulan (dalam juta Rupiah).',
                'sets'    => [
                    'rendah' => [
                        'label'   => 'Rendah',
                        'type'    => 'left_shoulder',
                        'params'  => [0.0, 0.0, 2.5, 4.5],
                        'color'   => '#10b981',
                        'formula' => '1 (x ≤ 2.5); (4.5 − x) / 2.0 (2.5 < x < 4.5); 0 (x ≥ 4.5)',
                    ],
                    'sedang' => [
                        'label'   => 'Sedang',
                        'type'    => 'trapezoid',
                        'params'  => [3.5, 5.5, 7.0, 9.0],
                        'color'   => '#3b82f6',
                        'formula' => '(x − 3.5) / 2.0 (3.5 < x < 5.5); 1 (5.5 ≤ x ≤ 7.0); (9.0 − x) / 2.0 (7.0 < x < 9.0); 0 (lainnya)',
                    ],
                    'tinggi' => [
                        'label'   => 'Tinggi',
                        'type'    => 'right_shoulder',
                        'params'  => [8.0, 10.0, 15.0, 15.0],
                        'color'   => '#ef4444',
                        'formula' => '0 (x ≤ 8.0); (x − 8.0) / 2.0 (8.0 < x < 10.0); 1 (x ≥ 10.0)',
                    ],
                ],
            ],
            'prestasi' => [
                'label'   => 'Skor Prestasi & Keaktifan',
                'symbol'  => 'X₃',
                'unit'    => 'poin',
                'min'     => 0.0,
                'max'     => 100.0,
                'step'    => 1.0,
                'default' => 69.0,
                'desc'    => 'Akumulasi poin prestasi lomba, karya ilmiah, dan keaktifan organisasi kemahasiswaan (0–100).',
                'sets'    => [
                    'kurang' => [
                        'label'   => 'Kurang',
                        'type'    => 'left_shoulder',
                        'params'  => [0.0, 0.0, 25.0, 45.0],
                        'color'   => '#ef4444',
                        'formula' => '1 (x ≤ 25); (45 − x) / 20 (25 < x < 45); 0 (x ≥ 45)',
                    ],
                    'cukup' => [
                        'label'   => 'Cukup',
                        'type'    => 'triangle',
                        'params'  => [35.0, 55.0, 75.0],
                        'color'   => '#f59e0b',
                        'formula' => '(x − 35) / 20 (35 < x ≤ 55); (75 − x) / 20 (55 < x < 75); 0 (lainnya)',
                    ],
                    'baik' => [
                        'label'   => 'Baik',
                        'type'    => 'right_shoulder',
                        'params'  => [65.0, 85.0, 100.0, 100.0],
                        'color'   => '#10b981',
                        'formula' => '0 (x ≤ 65); (x − 65) / 20 (65 < x < 85); 1 (x ≥ 85)',
                    ],
                ],
            ],
        ],
        'output' => [
            'kelayakan' => [
                'label'  => 'Skor Kelayakan Beasiswa (Sugeno Orde-Nol)',
                'symbol' => 'Z',
                'unit'   => 'poin',
                'min'    => 0.0,
                'max'    => 100.0,
                'desc'   => 'Konsekuen konstanta tegas (singleton) yang digabungkan menggunakan Weighted Average.',
                'sets'   => [
                    'tidak_layak' => [
                        'label'   => 'Tidak Layak',
                        'type'    => 'singleton',
                        'value'   => 20.0,
                        'color'   => '#ef4444',
                        'formula' => 'z = 20 (Konsekuen Konstan Sugeno Orde-Nol)',
                    ],
                    'dipertimbangkan' => [
                        'label'   => 'Dipertimbangkan',
                        'type'    => 'singleton',
                        'value'   => 55.0,
                        'color'   => '#f59e0b',
                        'formula' => 'z = 55 (Konsekuen Konstan Sugeno Orde-Nol)',
                    ],
                    'sangat_layak' => [
                        'label'   => 'Sangat Layak',
                        'type'    => 'singleton',
                        'value'   => 90.0,
                        'color'   => '#10b981',
                        'formula' => 'z = 90 (Konsekuen Konstan Sugeno Orde-Nol)',
                    ],
                ],
            ],
        ],
    ];
}

/**
 * Basis Aturan (Rule Base) lengkap 27 kaidah produksi IF–THEN (3 x 3 x 3) Metode Sugeno.
 */
function getFuzzyRuleBase(): array
{
    return [
        // IPK = Rendah
        ['id' => 'R1',  'ipk' => 'rendah', 'penghasilan' => 'rendah', 'prestasi' => 'kurang', 'output' => 'tidak_layak'],
        ['id' => 'R2',  'ipk' => 'rendah', 'penghasilan' => 'rendah', 'prestasi' => 'cukup',  'output' => 'tidak_layak'],
        ['id' => 'R3',  'ipk' => 'rendah', 'penghasilan' => 'rendah', 'prestasi' => 'baik',   'output' => 'dipertimbangkan'],
        ['id' => 'R4',  'ipk' => 'rendah', 'penghasilan' => 'sedang', 'prestasi' => 'kurang', 'output' => 'tidak_layak'],
        ['id' => 'R5',  'ipk' => 'rendah', 'penghasilan' => 'sedang', 'prestasi' => 'cukup',  'output' => 'tidak_layak'],
        ['id' => 'R6',  'ipk' => 'rendah', 'penghasilan' => 'sedang', 'prestasi' => 'baik',   'output' => 'dipertimbangkan'],
        ['id' => 'R7',  'ipk' => 'rendah', 'penghasilan' => 'tinggi', 'prestasi' => 'kurang', 'output' => 'tidak_layak'],
        ['id' => 'R8',  'ipk' => 'rendah', 'penghasilan' => 'tinggi', 'prestasi' => 'cukup',  'output' => 'tidak_layak'],
        ['id' => 'R9',  'ipk' => 'rendah', 'penghasilan' => 'tinggi', 'prestasi' => 'baik',   'output' => 'tidak_layak'],

        // IPK = Sedang
        ['id' => 'R10', 'ipk' => 'sedang', 'penghasilan' => 'rendah', 'prestasi' => 'kurang', 'output' => 'dipertimbangkan'],
        ['id' => 'R11', 'ipk' => 'sedang', 'penghasilan' => 'rendah', 'prestasi' => 'cukup',  'output' => 'sangat_layak'],
        ['id' => 'R12', 'ipk' => 'sedang', 'penghasilan' => 'rendah', 'prestasi' => 'baik',   'output' => 'sangat_layak'],
        ['id' => 'R13', 'ipk' => 'sedang', 'penghasilan' => 'sedang', 'prestasi' => 'kurang', 'output' => 'tidak_layak'],
        ['id' => 'R14', 'ipk' => 'sedang', 'penghasilan' => 'sedang', 'prestasi' => 'cukup',  'output' => 'dipertimbangkan'],
        ['id' => 'R15', 'ipk' => 'sedang', 'penghasilan' => 'sedang', 'prestasi' => 'baik',   'output' => 'sangat_layak'],
        ['id' => 'R16', 'ipk' => 'sedang', 'penghasilan' => 'tinggi', 'prestasi' => 'kurang', 'output' => 'tidak_layak'],
        ['id' => 'R17', 'ipk' => 'sedang', 'penghasilan' => 'tinggi', 'prestasi' => 'cukup',  'output' => 'tidak_layak'],
        ['id' => 'R18', 'ipk' => 'sedang', 'penghasilan' => 'tinggi', 'prestasi' => 'baik',   'output' => 'dipertimbangkan'],

        // IPK = Tinggi
        ['id' => 'R19', 'ipk' => 'tinggi', 'penghasilan' => 'rendah', 'prestasi' => 'kurang', 'output' => 'dipertimbangkan'],
        ['id' => 'R20', 'ipk' => 'tinggi', 'penghasilan' => 'rendah', 'prestasi' => 'cukup',  'output' => 'sangat_layak'],
        ['id' => 'R21', 'ipk' => 'tinggi', 'penghasilan' => 'rendah', 'prestasi' => 'baik',   'output' => 'sangat_layak'],
        ['id' => 'R22', 'ipk' => 'tinggi', 'penghasilan' => 'sedang', 'prestasi' => 'kurang', 'output' => 'dipertimbangkan'],
        ['id' => 'R23', 'ipk' => 'tinggi', 'penghasilan' => 'sedang', 'prestasi' => 'cukup',  'output' => 'sangat_layak'],
        ['id' => 'R24', 'ipk' => 'tinggi', 'penghasilan' => 'sedang', 'prestasi' => 'baik',   'output' => 'sangat_layak'],
        ['id' => 'R25', 'ipk' => 'tinggi', 'penghasilan' => 'tinggi', 'prestasi' => 'kurang', 'output' => 'tidak_layak'],
        ['id' => 'R26', 'ipk' => 'tinggi', 'penghasilan' => 'tinggi', 'prestasi' => 'cukup',  'output' => 'dipertimbangkan'],
        ['id' => 'R27', 'ipk' => 'tinggi', 'penghasilan' => 'tinggi', 'prestasi' => 'baik',   'output' => 'sangat_layak'],
    ];
}

/**
 * 10 Skenario Data Uji (Ekstrem Bawah, Normal, Transisi Antar-Himpunan, Ekstrem Atas)
 * Termasuk 2 Kasus Uji Manual identik untuk Uji Validasi Sugeno (galat < 1%).
 */
function getTestCases(): array
{
    return [
        [
            'code'        => 'UJI-01',
            'applicant'   => 'Andi Pratama',
            'category'    => 'Kasus Uji Manual 1 (Transisi Dipertimbangkan–Sangat Layak)',
            'is_manual'   => true,
            'inputs'      => ['ipk' => 3.65, 'penghasilan' => 4.1, 'prestasi' => 69.0],
            'manual_note' => 'Memicu 8 aturan (R11, R12, R14, R15, R20, R21, R23, R24). ∑(α·z)=146.00, ∑α=1.70 ⇒ z*=85.8824.',
            'manual_z'    => 85.8824,
        ],
        [
            'code'        => 'UJI-02',
            'applicant'   => 'Budi Santoso',
            'category'    => 'Kasus Uji Manual 2 (Transisi Tidak Layak–Dipertimbangkan)',
            'is_manual'   => true,
            'inputs'      => ['ipk' => 2.85, 'penghasilan' => 6.0, 'prestasi' => 71.0],
            'manual_note' => 'Memicu 4 aturan (R5, R6, R14, R15). ∑(α·z)=49.50, ∑α=0.90 ⇒ z*=55.0000.',
            'manual_z'    => 55.0000,
        ],
        [
            'code'        => 'UJI-03',
            'applicant'   => 'Citra Lestari',
            'category'    => 'Ekstrem Bawah (Tidak Memenuhi Kriteria)',
            'is_manual'   => false,
            'inputs'      => ['ipk' => 2.10, 'penghasilan' => 12.5, 'prestasi' => 15.0],
            'manual_note' => 'IPK rendah, penghasilan tinggi, prestasi kurang (R7 aktif penuh α=1.0, z=20).',
            'manual_z'    => null,
        ],
        [
            'code'        => 'UJI-04',
            'applicant'   => 'Deni Kurniawan',
            'category'    => 'Kondisi Normal (Ekonomi Menengah, IPK Cukup)',
            'is_manual'   => false,
            'inputs'      => ['ipk' => 3.25, 'penghasilan' => 6.2, 'prestasi' => 55.0],
            'manual_note' => 'Ketiga variabel berada tepat di tengah himpunan Sedang/Cukup (R14 penuh, z=55).',
            'manual_z'    => null,
        ],
        [
            'code'        => 'UJI-05',
            'applicant'   => 'Eka Putri Wijaya',
            'category'    => 'Normal Prioritas Ekonomi Rendah',
            'is_manual'   => false,
            'inputs'      => ['ipk' => 3.30, 'penghasilan' => 4.3, 'prestasi' => 50.0],
            'manual_note' => 'Penghasilan transisi Rendah–Sedang, IPK sedang, prestasi cukup.',
            'manual_z'    => null,
        ],
        [
            'code'        => 'UJI-06',
            'applicant'   => 'Fajar Nugroho',
            'category'    => 'Transisi IPK Rendah–Sedang + Prestasi Baik',
            'is_manual'   => false,
            'inputs'      => ['ipk' => 2.82, 'penghasilan' => 7.6, 'prestasi' => 80.0],
            'manual_note' => 'IPK di area transisi Rendah–Sedang, penghasilan menengah, prestasi baik.',
            'manual_z'    => null,
        ],
        [
            'code'        => 'UJI-07',
            'applicant'   => 'Gita Rahmawati',
            'category'    => 'Transisi Penghasilan Sedang–Tinggi',
            'is_manual'   => false,
            'inputs'      => ['ipk' => 3.70, 'penghasilan' => 8.5, 'prestasi' => 60.0],
            'manual_note' => 'IPK tinggi namun penghasilan orang tua berada di area transisi Sedang–Tinggi.',
            'manual_z'    => null,
        ],
        [
            'code'        => 'UJI-08',
            'applicant'   => 'Hendra Saputra',
            'category'    => 'Prestasi Tinggi dengan IPK Sedang',
            'is_manual'   => false,
            'inputs'      => ['ipk' => 3.15, 'penghasilan' => 7.4, 'prestasi' => 88.0],
            'manual_note' => 'IPK sedang dengan prestasi tinggi dan ekonomi menengah-atas.',
            'manual_z'    => null,
        ],
        [
            'code'        => 'UJI-09',
            'applicant'   => 'Indah Permata',
            'category'    => 'Menjelang Ekstrem Atas (Kandidat Unggul)',
            'is_manual'   => false,
            'inputs'      => ['ipk' => 3.82, 'penghasilan' => 2.8, 'prestasi' => 80.0],
            'manual_note' => 'Hampir maksimal di seluruh kriteria prioritas penerima beasiswa.',
            'manual_z'    => null,
        ],
        [
            'code'        => 'UJI-10',
            'applicant'   => 'Joko Susilo',
            'category'    => 'Ekstrem Atas (Prioritas Utama Mutlak)',
            'is_manual'   => false,
            'inputs'      => ['ipk' => 3.95, 'penghasilan' => 1.5, 'prestasi' => 95.0],
            'manual_note' => 'IPK tinggi penuh, penghasilan rendah penuh, prestasi baik penuh (R21 penuh α=1.0, z=90).',
            'manual_z'    => null,
        ],
    ];
}
