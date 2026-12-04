<?php
declare(strict_types=1);

/**
 * Mesin Inferensi Fuzzy Sugeno Orde-Nol (SIKEBAS)
 * Mengimplementasikan alur eksplisit:
 * 1. Fuzzifikasi: menghitung derajat keanggotaan μ(x) setiap himpunan fuzzy input
 * 2. Evaluasi Basis Aturan: operator logika AND (MIN) untuk α-predikat & nilai konsekuen konstan z_i
 * 3. Defuzzifikasi: Weighted Average (Rata-Rata Terbobot): z* = Σ(α_i * z_i) / Σ(α_i)
 * 4. Interpretasi Keputusan & Rekomendasi Seleksi Beasiswa
 */
class FuzzySugeno
{
    private array $config;
    private array $rules;

    public function __construct(array $config, array $rules)
    {
        $this->config = $config;
        $this->rules  = $rules;
    }

    /**
     * Menghitung derajat keanggotaan μ(x) untuk suatu himpunan fuzzy input.
     */
    public function evaluateMembership(float $x, array $set): float
    {
        $p = $set['params'];
        switch ($set['type']) {
            case 'left_shoulder':
                [$a, $b, $c, $d] = $p;
                if ($x <= $c) {
                    return 1.0;
                }
                if ($x >= $d) {
                    return 0.0;
                }
                return ($d - $x) / ($d - $c);

            case 'right_shoulder':
                [$a, $b, $c, $d] = $p;
                if ($x <= $a) {
                    return 0.0;
                }
                if ($x >= $b) {
                    return 1.0;
                }
                return ($x - $a) / ($b - $a);

            case 'triangle':
                [$a, $b, $c] = $p;
                if ($x <= $a || $x >= $c) {
                    return 0.0;
                }
                if (abs($x - $b) < 1e-12) {
                    return 1.0;
                }
                if ($x < $b) {
                    return ($x - $a) / ($b - $a);
                }
                return ($c - $x) / ($c - $b);

            case 'trapezoid':
                [$a, $b, $c, $d] = $p;
                if ($x <= $a || $x >= $d) {
                    return 0.0;
                }
                if ($x >= $b && $x <= $c) {
                    return 1.0;
                }
                if ($x < $b) {
                    return ($x - $a) / ($b - $a);
                }
                return ($d - $x) / ($d - $c);

            default:
                throw new InvalidArgumentException('Tipe kurva tidak dikenali: ' . $set['type']);
        }
    }

    /**
     * Memastikan seluruh input berada dalam rentang semesta pembicaraan.
     */
    public function sanitizeInputs(array $rawInputs): array
    {
        $clean = [];
        foreach ($this->config['inputs'] as $key => $var) {
            $val = isset($rawInputs[$key]) ? (float) $rawInputs[$key] : (float) $var['default'];
            $clean[$key] = max($var['min'], min($var['max'], $val));
        }
        return $clean;
    }

    /**
     * Tahap 1: Fuzzifikasi seluruh variabel input crisp.
     */
    public function fuzzify(array $inputs): array
    {
        $result = [];
        foreach ($this->config['inputs'] as $varKey => $varMeta) {
            $x = $inputs[$varKey];
            $memberships = [];
            foreach ($varMeta['sets'] as $setKey => $setMeta) {
                $mu = $this->evaluateMembership($x, $setMeta);
                $memberships[$setKey] = [
                    'label' => $setMeta['label'],
                    'mu'    => round($mu, 6),
                    'color' => $setMeta['color'],
                ];
            }
            $result[$varKey] = [
                'label' => $varMeta['label'],
                'value' => $x,
                'unit'  => $varMeta['unit'],
                'sets'  => $memberships,
            ];
        }
        return $result;
    }

    /**
     * Tahap 2: Evaluasi Basis Aturan (operator AND = MIN) & Nilai Konsekuen Konstan z_i.
     */
    public function evaluateRules(array $fuzzified): array
    {
        $firedRules = [];
        $outputSets = $this->config['output']['kelayakan']['sets'];
        $singletonWeights = [];

        foreach ($outputSets as $outKey => $outMeta) {
            $singletonWeights[$outKey] = [
                'label'      => $outMeta['label'],
                'z'          => (float) $outMeta['value'],
                'color'      => $outMeta['color'],
                'sum_alpha'  => 0.0,
                'max_alpha'  => 0.0,
                'rule_count' => 0,
            ];
        }

        foreach ($this->rules as $rule) {
            $muIpk         = $fuzzified['ipk']['sets'][$rule['ipk']]['mu'];
            $muPenghasilan = $fuzzified['penghasilan']['sets'][$rule['penghasilan']]['mu'];
            $muPrestasi    = $fuzzified['prestasi']['sets'][$rule['prestasi']]['mu'];

            // Operator AND pada Sugeno menggunakan fungsi MIN
            $alpha = min($muIpk, $muPenghasilan, $muPrestasi);

            if ($alpha > 0.0) {
                $outKey = $rule['output'];
                $zi     = (float) $outputSets[$outKey]['value'];
                $prod   = $alpha * $zi;

                $firedRules[] = [
                    'id'          => $rule['id'],
                    'antecedents' => [
                        'ipk'         => ['set' => $rule['ipk'],         'mu' => $muIpk],
                        'penghasilan' => ['set' => $rule['penghasilan'], 'mu' => $muPenghasilan],
                        'prestasi'    => ['set' => $rule['prestasi'],    'mu' => $muPrestasi],
                    ],
                    'consequent' => $outKey,
                    'alpha'      => round($alpha, 6),
                    'z_i'        => $zi,
                    'weighted'   => round($prod, 6),
                ];

                $singletonWeights[$outKey]['sum_alpha'] += $alpha;
                $singletonWeights[$outKey]['rule_count']++;
                if ($alpha > $singletonWeights[$outKey]['max_alpha']) {
                    $singletonWeights[$outKey]['max_alpha'] = $alpha;
                }
            }
        }

        foreach ($singletonWeights as $k => $w) {
            $singletonWeights[$k]['sum_alpha'] = round($w['sum_alpha'], 6);
            $singletonWeights[$k]['max_alpha'] = round($w['max_alpha'], 6);
        }

        return [
            'fired_rules'       => $firedRules,
            'singleton_weights' => $singletonWeights,
        ];
    }

    /**
     * Tahap 3: Defuzzifikasi Weighted Average (Rata-Rata Terbobot).
     * z* = Σ(α_i · z_i) / Σ(α_i)
     */
    public function defuzzifyWeightedAverage(array $firedRules): array
    {
        $numerator   = 0.0; // Σ (α_i * z_i)
        $denominator = 0.0; // Σ α_i

        foreach ($firedRules as $fr) {
            $numerator   += $fr['alpha'] * $fr['z_i'];
            $denominator += $fr['alpha'];
        }

        $score = $denominator > 1e-12 ? ($numerator / $denominator) : 0.0;

        return [
            'weighted_average' => round($score, 4),
            'numerator'        => round($numerator, 4),
            'denominator'      => round($denominator, 4),
        ];
    }

    /**
     * Menjalankan keseluruhan pipeline Fuzzy Sugeno & menyusun rekomendasi keputusan.
     */
    public function evaluate(array $rawInputs): array
    {
        $inputs    = $this->sanitizeInputs($rawInputs);
        $fuzzified = $this->fuzzify($inputs);
        $inference = $this->evaluateRules($fuzzified);
        $defuzz    = $this->defuzzifyWeightedAverage($inference['fired_rules']);
        $score     = $defuzz['weighted_average'];
        $decision  = $this->interpretDecision($score, $inputs);

        return [
            'inputs'            => $inputs,
            'fuzzification'     => $fuzzified,
            'fired_rules'       => $inference['fired_rules'],
            'singleton_weights' => $inference['singleton_weights'],
            'defuzzification'   => $defuzz,
            'decision'          => $decision,
        ];
    }

    /**
     * Interpretasi nilai crisp akhir (z*) menjadi status kelayakan & rekomendasi panitia seleksi.
     */
    private function interpretDecision(float $score, array $inputs): array
    {
        if ($score < 45.0) {
            $status  = 'Tidak Layak';
            $badge   = 'low';
            $summary = 'Mahasiswa belum memenuhi ambang batas prioritas penerimaan beasiswa pada periode ini.';
            $actions = [
                'Fokus meningkatkan IPK melalui bimbingan akademik rutin bersama Dosen PA.',
                'Ikuti kegiatan lomba atau organisasi kemahasiswaan untuk menambah poin prestasi.',
                'Dapat mengajukan kembali pada periode seleksi semester berikutnya setelah memenuhi syarat minimum.',
            ];
        } elseif ($score < 70.0) {
            $status  = 'Dipertimbangkan';
            $badge   = 'medium';
            $summary = 'Mahasiswa memenuhi kriteria moderat dan direkomendasikan masuk daftar cadangan / verifikasi berkas lanjutan.';
            $actions = [
                'Lakukan verifikasi faktual berkas penghasilan orang tua (slip gaji/SKTM) dan bukti prestasi.',
                'Tempatkan pada daftar tunggu prioritas apabila kuota penerima utama masih tersedia.',
                'Pertimbangkan skema beasiswa parsial (bantuan UKT atau stimulan prestasi) sesuai anggaran.',
            ];
        } else {
            $status  = 'Sangat Layak';
            $badge   = 'high';
            $summary = 'Mahasiswa sangat layak dan direkomendasikan sebagai penerima prioritas utama beasiswa.';
            $actions = [
                'Tetapkan sebagai kandidat penerima prioritas pada rapat pleno panitia seleksi beasiswa.',
                'Lanjutkan proses verifikasi administrasi akhir dan penetapan SK penerima beasiswa.',
                'Pantau evaluasi IPK dan keaktifan per semester sebagai syarat keberlanjutan beasiswa.',
            ];
        }

        if ($inputs['ipk'] < 2.75) {
            $actions[] = 'Catatan Akademik: IPK di bawah 2.75 menjadi faktor penahan utama skor kelayakan.';
        }
        if ($inputs['penghasilan'] <= 3.5 && $score >= 45.0) {
            $actions[] = 'Catatan Ekonomi: Kondisi penghasilan orang tua termasuk kelompok prioritas afirmatif.';
        }

        return [
            'score'   => round($score, 2),
            'status'  => $status,
            'badge'   => $badge,
            'summary' => $summary,
            'actions' => $actions,
        ];
    }
}
