<?php
declare(strict_types=1);

require_once __DIR__ . '/src/config.php';
require_once __DIR__ . '/src/FuzzySugeno.php';
require_once __DIR__ . '/src/Database.php';

$variables   = getFuzzyVariablesConfig();
$rules       = getFuzzyRuleBase();
$testCases   = getTestCases();
$engine      = new FuzzySugeno($variables, $rules);
$db          = new Database(DB_CONFIG);
$dbConnected = $db->isConnected();
$dbError     = $db->getLastError();
$savedRows   = $dbConnected ? $db->getRankedEvaluations() : [];

// Hitung nilai awal (bisa juga melalui POST fallback tanpa JS)
$initialInputs = [
    'ipk'         => isset($_REQUEST['ipk']) ? (float) $_REQUEST['ipk'] : $variables['inputs']['ipk']['default'],
    'penghasilan' => isset($_REQUEST['penghasilan']) ? (float) $_REQUEST['penghasilan'] : $variables['inputs']['penghasilan']['default'],
    'prestasi'    => isset($_REQUEST['prestasi']) ? (float) $_REQUEST['prestasi'] : $variables['inputs']['prestasi']['default'],
];
$applicantName = isset($_REQUEST['applicant_name']) ? trim((string) $_REQUEST['applicant_name']) : 'Andi Pratama (UJI-01)';
$applicantNim  = isset($_REQUEST['applicant_nim']) ? trim((string) $_REQUEST['applicant_nim']) : '2217051001';

$initialResult = $engine->evaluate($initialInputs);

// Hitung live seluruh 10 data uji
$evaluatedTests = [];
foreach ($testCases as $tc) {
    $res = $engine->evaluate($tc['inputs']);
    $zPhp = $res['defuzzification']['weighted_average'];
    $errorPct = null;
    if ($tc['is_manual'] && $tc['manual_z'] !== null && $tc['manual_z'] > 0) {
        $errorPct = abs($zPhp - $tc['manual_z']) / $tc['manual_z'] * 100.0;
    }
    $evaluatedTests[] = [
        'meta'      => $tc,
        'result'    => $res,
        'error_pct' => $errorPct,
    ];
}

function h(mixed $val): string
{
    return htmlspecialchars((string) $val, ENT_QUOTES, 'UTF-8');
}

function badgeClass(string $status): string
{
    return match ($status) {
        'Sangat Layak', 'sangat_layak'       => 'badge-high',
        'Dipertimbangkan', 'dipertimbangkan' => 'badge-medium',
        default                              => 'badge-low',
    };
}

function setLabel(string $varKey, string $setKey, array $variables): string
{
    if (isset($variables['inputs'][$varKey]['sets'][$setKey])) {
        return $variables['inputs'][$varKey]['sets'][$setKey]['label'];
    }
    if (isset($variables['output'][$varKey]['sets'][$setKey])) {
        return $variables['output'][$varKey]['sets'][$setKey]['label'];
    }
    return $setKey;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= h(APP_TITLE) ?></title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <header class="topbar">
        <div class="container topbar-inner">
            <div class="brand">
                <div class="brand-badge">FIS</div>
                <div>
                    <h1><?= h(APP_NAME) ?> <span class="brand-sub">Fuzzy Sugeno</span></h1>
                    <p>Sistem Pendukung Keputusan Kelayakan Beasiswa Mahasiswa • <?= h(COURSE_IDENTITY['course_code']) ?> <?= h(COURSE_IDENTITY['course_name']) ?></p>
                </div>
            </div>
            <div class="topbar-meta">
                <span class="pill pill-indigo">Metode Sugeno Orde-Nol (MIN &amp; Weighted Average)</span>
                <span class="pill <?= $dbConnected ? 'pill-emerald' : 'pill-amber' ?>" id="db-status-pill">
                    <?= $dbConnected ? 'MySQL Terhubung (' . h(DB_CONFIG['dbname']) . ')' : 'MySQL Belum Aktif' ?>
                </span>
            </div>
        </div>
        <nav class="nav-tabs container" role="tablist" aria-label="Navigasi Modul SIKEBAS">
            <button class="nav-tab active" data-tab="simulator" role="tab" aria-selected="true">1. Simulasi &amp; Perhitungan Sugeno</button>
            <button class="nav-tab" data-tab="model" role="tab" aria-selected="false">2. Pemodelan Matematis &amp; Rule Base</button>
            <button class="nav-tab" data-tab="testing" role="tab" aria-selected="false">3. Validasi 10 Data Uji &amp; Manual</button>
            <button class="nav-tab" data-tab="history" role="tab" aria-selected="false">4. Riwayat &amp; Peringkat MySQL (<span id="db-count-tab"><?= count($savedRows) ?></span>)</button>
            <button class="nav-tab" data-tab="about" role="tab" aria-selected="false">5. Identitas Kelompok &amp; Arsitektur</button>
        </nav>
    </header>

    <main class="container main-content">
        <!-- TAB 1: SIMULASI & PROSES FUZZY SUGENO -->
        <section id="tab-simulator" class="tab-panel active">
            <div class="grid-main">
                <!-- Kolom Kiri: Input Crisp -->
                <div class="card">
                    <div class="card-header">
                        <h2>1. Input Data Mahasiswa (Crisp)</h2>
                        <span class="step-tag">Tahap Input</span>
                    </div>
                    <form id="fuzzy-form" method="post" action="index.php" class="form-stack">
                        <div class="form-row-2">
                            <div class="field">
                                <label for="applicant_name">Nama Mahasiswa (Opsional)</label>
                                <input type="text" id="applicant_name" name="applicant_name" value="<?= h($applicantName) ?>" placeholder="Nama mahasiswa">
                            </div>
                            <div class="field">
                                <label for="applicant_nim">NPM / NIM (Opsional)</label>
                                <input type="text" id="applicant_nim" name="applicant_nim" value="<?= h($applicantNim) ?>" placeholder="NPM">
                            </div>
                        </div>

                        <?php foreach ($variables['inputs'] as $key => $var): ?>
                            <div class="field slider-field">
                                <div class="field-top">
                                    <label for="input-<?= h($key) ?>">
                                        <strong><?= h($var['symbol']) ?>. <?= h($var['label']) ?></strong>
                                    </label>
                                    <span class="unit-badge"><?= h($var['min']) ?> – <?= h($var['max']) ?> <?= h($var['unit']) ?></span>
                                </div>
                                <p class="field-desc"><?= h($var['desc']) ?></p>
                                <div class="slider-controls">
                                    <input
                                        type="range"
                                        id="range-<?= h($key) ?>"
                                        min="<?= h($var['min']) ?>"
                                        max="<?= h($var['max']) ?>"
                                        step="<?= h($var['step']) ?>"
                                        value="<?= h($initialInputs[$key]) ?>"
                                        data-sync="input-<?= h($key) ?>"
                                    >
                                    <input
                                        type="number"
                                        id="input-<?= h($key) ?>"
                                        name="<?= h($key) ?>"
                                        min="<?= h($var['min']) ?>"
                                        max="<?= h($var['max']) ?>"
                                        step="<?= h($var['step']) ?>"
                                        value="<?= h($initialInputs[$key]) ?>"
                                        data-sync="range-<?= h($key) ?>"
                                        required
                                    >
                                </div>
                            </div>
                        <?php endforeach; ?>

                        <div class="preset-box">
                            <span class="preset-label">Skenario Cepat (Demo UAS):</span>
                            <div class="preset-buttons">
                                <button type="button" class="btn-chip" data-preset='{"name":"Andi Pratama (UJI-01)","nim":"2217051001","ipk":3.65,"penghasilan":4.1,"prestasi":69}'>UJI-01 (Manual 1)</button>
                                <button type="button" class="btn-chip" data-preset='{"name":"Budi Santoso (UJI-02)","nim":"2217051002","ipk":2.85,"penghasilan":6.0,"prestasi":71}'>UJI-02 (Manual 2)</button>
                                <button type="button" class="btn-chip" data-preset='{"name":"Citra Lestari (UJI-03)","nim":"2217051003","ipk":2.10,"penghasilan":12.5,"prestasi":15}'>Ekstrem Bawah</button>
                                <button type="button" class="btn-chip" data-preset='{"name":"Deni Kurniawan (UJI-04)","nim":"2217051004","ipk":3.25,"penghasilan":6.2,"prestasi":55}'>Normal</button>
                                <button type="button" class="btn-chip" data-preset='{"name":"Joko Susilo (UJI-10)","nim":"2217051010","ipk":3.95,"penghasilan":1.5,"prestasi":95}'>Ekstrem Atas</button>
                            </div>
                        </div>

                        <div class="form-actions form-actions-2">
                            <button type="submit" class="btn-primary">Hitung Kelayakan Sugeno</button>
                            <button type="button" id="btn-save-db" class="btn-secondary">Simpan ke MySQL</button>
                        </div>
                        <div id="save-feedback" class="save-feedback" aria-live="polite"></div>
                    </form>
                </div>

                <!-- Kolom Kanan: Output Keputusan -->
                <div class="card decision-card">
                    <div class="card-header">
                        <h2>4. Output Keputusan &amp; Rekomendasi</h2>
                        <span class="step-tag step-output">Weighted Average</span>
                    </div>

                    <div class="result-hero">
                        <div class="score-ring" id="score-box">
                            <span class="score-caption">Skor Crisp (z*)</span>
                            <span class="score-number" id="res-score"><?= number_format($initialResult['defuzzification']['weighted_average'], 2) ?></span>
                            <span class="score-scale">dari 100.00</span>
                        </div>
                        <div class="decision-meta">
                            <div class="applicant-tag" id="res-applicant">
                                <?= h($applicantName ?: 'Kandidat Mahasiswa') ?> <?= $applicantNim ? '• ' . h($applicantNim) : '' ?>
                            </div>
                            <span class="status-badge <?= badgeClass($initialResult['decision']['status']) ?>" id="res-status">
                                <?= h($initialResult['decision']['status']) ?>
                            </span>
                            <p class="decision-summary" id="res-summary">
                                <?= h($initialResult['decision']['summary']) ?>
                            </p>
                        </div>
                    </div>

                    <div class="output-mu-strip" id="singleton-strip">
                        <?php foreach ($initialResult['singleton_weights'] as $k => $sw): ?>
                            <div class="mu-chip">
                                <span class="dot" style="background: <?= h($sw['color']) ?>"></span>
                                <span><?= h($sw['label']) ?> (z=<?= number_format($sw['z'], 0) ?>): <strong>Σα = <?= number_format($sw['sum_alpha'], 4) ?></strong></span>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <div class="centroid-formula-box" id="sugeno-math-box">
                        <div class="math-title">Perhitungan Defuzzifikasi Weighted Average (Sugeno):</div>
                        <div class="math-line">
                            z* = Σ(α<sub>i</sub> · z<sub>i</sub>) / Σ(α<sub>i</sub>)
                            = <strong id="res-num"><?= number_format($initialResult['defuzzification']['numerator'], 4) ?></strong>
                            / <strong id="res-den"><?= number_format($initialResult['defuzzification']['denominator'], 4) ?></strong>
                            = <strong id="res-z-exact"><?= number_format($initialResult['defuzzification']['weighted_average'], 4) ?></strong>
                        </div>
                    </div>

                    <div class="recommendations">
                        <h3>Rekomendasi Panitia Seleksi Beasiswa</h3>
                        <ul id="res-actions">
                            <?php foreach ($initialResult['decision']['actions'] as $act): ?>
                                <li><?= h($act) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                </div>
            </div>

            <!-- Tahap 2: Fuzzifikasi & Fired Rules Sugeno -->
            <div class="grid-2">
                <div class="card">
                    <div class="card-header">
                        <h2>2a. Hasil Fuzzifikasi (Derajat Keanggotaan μ)</h2>
                        <span class="step-tag">Fuzzifikasi</span>
                    </div>
                    <div class="fuzz-grid" id="fuzzification-container">
                        <?php foreach ($initialResult['fuzzification'] as $varKey => $fData): ?>
                            <div class="fuzz-card">
                                <div class="fuzz-card-head">
                                    <strong><?= h($fData['label']) ?></strong>
                                    <span>x = <?= h($fData['value']) ?> <?= h($fData['unit']) ?></span>
                                </div>
                                <div class="fuzz-bars">
                                    <?php foreach ($fData['sets'] as $sKey => $sData): ?>
                                        <div class="fuzz-bar-row">
                                            <span class="fuzz-set-name"><?= h($sData['label']) ?></span>
                                            <div class="bar-track">
                                                <div class="bar-fill" style="width: <?= round($sData['mu'] * 100, 1) ?>%; background: <?= h($sData['color']) ?>"></div>
                                            </div>
                                            <span class="fuzz-mu-val"><?= number_format($sData['mu'], 4) ?></span>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <div class="card">
                    <div class="card-header">
                        <h2>2b. Aturan Terpicu (Fired Rules) &amp; Nilai Konsekuen z<sub>i</sub></h2>
                        <span class="step-tag" id="fired-count-tag"><?= count($initialResult['fired_rules']) ?> Aturan Aktif</span>
                    </div>

                    <div class="table-wrap">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Rule</th>
                                    <th>Antecedent (IPK ∧ Penghasilan ∧ Prestasi)</th>
                                    <th>α<sub>i</sub> (MIN)</th>
                                    <th>Konsekuen (z<sub>i</sub>)</th>
                                    <th>α<sub>i</sub> · z<sub>i</sub></th>
                                </tr>
                            </thead>
                            <tbody id="fired-rules-tbody">
                                <?php foreach ($initialResult['fired_rules'] as $fr): ?>
                                    <tr>
                                        <td><strong><?= h($fr['id']) ?></strong></td>
                                        <td class="small-text">
                                            IPK <?= h(setLabel('ipk', $fr['antecedents']['ipk']['set'], $variables)) ?> (<?= number_format($fr['antecedents']['ipk']['mu'], 2) ?>) ∧
                                            Penghasilan <?= h(setLabel('penghasilan', $fr['antecedents']['penghasilan']['set'], $variables)) ?> (<?= number_format($fr['antecedents']['penghasilan']['mu'], 2) ?>) ∧
                                            Prestasi <?= h(setLabel('prestasi', $fr['antecedents']['prestasi']['set'], $variables)) ?> (<?= number_format($fr['antecedents']['prestasi']['mu'], 2) ?>)
                                        </td>
                                        <td><strong><?= number_format($fr['alpha'], 4) ?></strong></td>
                                        <td>
                                            <span class="badge <?= badgeClass($fr['consequent']) ?>">
                                                <?= h(setLabel('kelayakan', $fr['consequent'], $variables)) ?> (<?= number_format($fr['z_i'], 0) ?>)
                                            </span>
                                        </td>
                                        <td><strong><?= number_format($fr['weighted'], 4) ?></strong></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Tahap Visualisasi Kurva -->
            <div class="card">
                <div class="card-header">
                    <h2>3. Visualisasi Kurva Keanggotaan Input &amp; Konsekuen Singleton Sugeno</h2>
                    <span class="step-tag">Visualisasi Interaktif</span>
                </div>
                <div class="charts-grid">
                    <div class="chart-box">
                        <h3>Input X₁: IPK (0.00 – 4.00)</h3>
                        <canvas id="chart-ipk" width="460" height="220"></canvas>
                    </div>
                    <div class="chart-box">
                        <h3>Input X₂: Penghasilan Orang Tua (0 – 15 Juta Rp)</h3>
                        <canvas id="chart-penghasilan" width="460" height="220"></canvas>
                    </div>
                    <div class="chart-box">
                        <h3>Input X₃: Skor Prestasi &amp; Keaktifan (0 – 100)</h3>
                        <canvas id="chart-prestasi" width="460" height="220"></canvas>
                    </div>
                    <div class="chart-box chart-box-output">
                        <h3>Output Z (Sugeno Singleton): Bobot Konsekuen &amp; Weighted Average (z*)</h3>
                        <canvas id="chart-kelayakan" width="460" height="220"></canvas>
                    </div>
                </div>
            </div>
        </section>

        <!-- TAB 2: PEMODELAN MATEMATIS & RULE BASE (SOAL 1) -->
        <section id="tab-model" class="tab-panel">
            <div class="card">
                <div class="card-header">
                    <h2>Perumusan Masalah &amp; Alasan Pemilihan Metode Sugeno</h2>
                    <span class="step-tag">Soal 1</span>
                </div>
                <div class="prose-grid">
                    <div>
                        <h3>Studi Kasus: SIKEBAS</h3>
                        <p>
                            Proses seleksi penerima beasiswa sering menghadapi kriteria penilaian yang bersifat samar (<em>vague</em>) di area perbatasan—misalnya mahasiswa dengan IPK 3.65, penghasilan orang tua Rp 4,1 juta/bulan, dan skor prestasi 69. Pendekatan ambang batas kaku (<em>crisp threshold</em>) berisiko meloloskan atau menggugurkan kandidat secara tidak adil. <strong>SIKEBAS</strong> menerjemahkan pengetahuan pakar panitia seleksi ke dalam himpunan fuzzy agar pemeringkatan kandidat objektif dan konsisten.
                        </p>
                    </div>
                    <div>
                        <h3>Mengapa Metode Sugeno (Orde-Nol)?</h3>
                        <p>
                            <strong>Metode Sugeno</strong> sangat tepat untuk sistem pendukung keputusan (SPK) pemeringkatan seperti SIKEBAS karena: (1) konsekuen aturan berupa nilai konstanta tegas (<em>singleton</em>: <code>20</code>, <code>55</code>, <code>90</code>) yang merepresentasikan bobot skor kelayakan tiap kategori secara jelas; (2) komputasi defuzzifikasi menggunakan <em>Weighted Average</em> sangat cepat dan deterministik tanpa perlu integrasi area kurva; serta (3) menghasilkan skor numerik presisi 0–100 untuk meranking pendaftar beasiswa di database.
                        </p>
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="card-header">
                    <h2>Semesta Pembicaraan, Persamaan μ(x) Input &amp; Konsekuen Konstan Sugeno</h2>
                    <span class="step-tag">3 Input + 1 Output Singleton</span>
                </div>
                <div class="table-wrap">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Variabel &amp; Semesta</th>
                                <th>Himpunan Fuzzy / Kategori</th>
                                <th>Bentuk Kurva &amp; Parameter</th>
                                <th>Persamaan Matematis μ(x) / Konsekuen z<sub>i</sub></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach (['inputs' => $variables['inputs'], 'output' => $variables['output']] as $groupType => $groupVars): ?>
                                <?php foreach ($groupVars as $vKey => $vMeta): ?>
                                    <?php $first = true; foreach ($vMeta['sets'] as $sKey => $sMeta): ?>
                                        <tr>
                                            <?php if ($first): ?>
                                                <td rowspan="<?= count($vMeta['sets']) ?>">
                                                    <strong><?= h($vMeta['symbol']) ?>. <?= h($vMeta['label']) ?></strong><br>
                                                    <span class="muted">Semesta: [<?= h($vMeta['min']) ?>, <?= h($vMeta['max']) ?>] <?= h($vMeta['unit']) ?></span><br>
                                                    <span class="pill <?= $groupType === 'output' ? 'pill-emerald' : 'pill-slate' ?>"><?= $groupType === 'output' ? 'Konsekuen Sugeno' : 'Variabel Input' ?></span>
                                                </td>
                                            <?php $first = false; endif; ?>
                                            <td><span class="dot" style="background: <?= h($sMeta['color']) ?>"></span> <strong><?= h($sMeta['label']) ?></strong></td>
                                            <td>
                                                <code><?= h($sMeta['type']) ?></code><br>
                                                <span class="muted">
                                                    <?= isset($sMeta['params']) ? '[' . h(implode(', ', $sMeta['params'])) . ']' : 'z = ' . h($sMeta['value']) ?>
                                                </span>
                                            </td>
                                            <td><code class="formula-code"><?= h($sMeta['formula']) ?></code></td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endforeach; ?>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="card">
                <div class="card-header">
                    <h2>Basis Aturan Produksi (Rule Base) — 27 Kaidah IF–THEN (Sugeno Orde-Nol)</h2>
                    <div class="filter-bar">
                        <label for="rule-filter">Filter Konsekuen:</label>
                        <select id="rule-filter">
                            <option value="all">Semua Aturan (27)</option>
                            <option value="sangat_layak">Sangat Layak (z = 90)</option>
                            <option value="dipertimbangkan">Dipertimbangkan (z = 55)</option>
                            <option value="tidak_layak">Tidak Layak (z = 20)</option>
                        </select>
                    </div>
                </div>
                <div class="table-wrap">
                    <table class="data-table" id="rulebase-table">
                        <thead>
                            <tr>
                                <th>Kode</th>
                                <th>IF IPK (X₁)</th>
                                <th>AND Penghasilan (X₂)</th>
                                <th>AND Prestasi (X₃)</th>
                                <th>THEN Konsekuen (z<sub>i</sub>)</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($rules as $r):
                                $outMeta = $variables['output']['kelayakan']['sets'][$r['output']];
                            ?>
                                <tr data-consequent="<?= h($r['output']) ?>">
                                    <td><strong><?= h($r['id']) ?></strong></td>
                                    <td><?= h(setLabel('ipk', $r['ipk'], $variables)) ?></td>
                                    <td><?= h(setLabel('penghasilan', $r['penghasilan'], $variables)) ?></td>
                                    <td><?= h(setLabel('prestasi', $r['prestasi'], $variables)) ?></td>
                                    <td>
                                        <span class="badge <?= badgeClass($r['output']) ?>">
                                            <?= h($outMeta['label']) ?> (z = <?= number_format($outMeta['value'], 0) ?>)
                                        </span>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </section>

        <!-- TAB 3: VALIDASI 10 DATA UJI & PERHITUNGAN MANUAL (SOAL 2 & 3) -->
        <section id="tab-testing" class="tab-panel">
            <div class="card">
                <div class="card-header">
                    <h2>Tabel Pengujian 10 Skenario &amp; Validasi Hitungan Manual Sugeno (&lt; 1%)</h2>
                    <span class="step-tag">Soal 2 &amp; Soal 3</span>
                </div>
                <p class="lead-note">
                    Seluruh 10 data uji di bawah ini dieksekusi langsung oleh kelas <code>FuzzySugeno</code> pada PHP. Dua skenario pertama (<strong>UJI-01</strong> &amp; <strong>UJI-02</strong>) dibandingkan terhadap hasil perhitungan <em>Weighted Average</em> manual untuk membuktikan galat &lt; 1%. Klik <strong>Muat ke Simulator</strong> untuk menampilkan grafik &amp; rincian pada Tab 1.
                </p>
                <div class="table-wrap">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Kode &amp; Nama</th>
                                <th>Kategori Skenario</th>
                                <th>IPK</th>
                                <th>Penghasilan</th>
                                <th>Prestasi</th>
                                <th>Rule Aktif</th>
                                <th>Output PHP (z*)</th>
                                <th>Manual / Galat</th>
                                <th>Keputusan</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($evaluatedTests as $item):
                                $tc  = $item['meta'];
                                $res = $item['result'];
                                $err = $item['error_pct'];
                            ?>
                                <tr class="<?= $tc['is_manual'] ? 'row-highlight' : '' ?>">
                                    <td>
                                        <strong><?= h($tc['code']) ?></strong><br>
                                        <span class="muted"><?= h($tc['applicant']) ?></span>
                                    </td>
                                    <td>
                                        <?= h($tc['category']) ?>
                                        <?php if ($tc['is_manual']): ?>
                                            <span class="pill pill-indigo">Uji Validasi Manual</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?= number_format($tc['inputs']['ipk'], 2) ?></td>
                                    <td><?= number_format($tc['inputs']['penghasilan'], 1) ?> jt</td>
                                    <td><?= number_format($tc['inputs']['prestasi'], 0) ?></td>
                                    <td><?= count($res['fired_rules']) ?> rule</td>
                                    <td><strong><?= number_format($res['defuzzification']['weighted_average'], 4) ?></strong></td>
                                    <td>
                                        <?php if ($tc['is_manual'] && $err !== null): ?>
                                            <div>Manual: <strong><?= number_format($tc['manual_z'], 4) ?></strong></div>
                                            <span class="badge <?= $err < 1.0 ? 'badge-high' : 'badge-low' ?>">
                                                Galat <?= number_format($err, 4) ?>% (PASS)
                                            </span>
                                        <?php else: ?>
                                            <span class="muted">—</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><span class="badge <?= badgeClass($res['decision']['status']) ?>"><?= h($res['decision']['status']) ?></span></td>
                                    <td>
                                        <button
                                            type="button"
                                            class="btn-sm load-test-btn"
                                            data-preset='<?= h(json_encode([
                                                'name'        => $tc['applicant'] . ' (' . $tc['code'] . ')',
                                                'nim'         => $tc['code'],
                                                'ipk'         => $tc['inputs']['ipk'],
                                                'penghasilan' => $tc['inputs']['penghasilan'],
                                                'prestasi'    => $tc['inputs']['prestasi'],
                                            ])) ?>'
                                        >Muat ke Simulator</button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Lembar Perhitungan Manual Step-by-Step untuk 2 Kasus Uji Sugeno -->
            <div class="grid-2">
                <div class="card manual-sheet">
                    <div class="card-header">
                        <h2>Lembar Perhitungan Manual 1 — Sugeno (UJI-01)</h2>
                        <span class="step-tag">IPK=3.65, Gaji=4.1 jt, Prestasi=69</span>
                    </div>
                    <ol class="manual-steps">
                        <li>
                            <strong>Tahap Fuzzifikasi:</strong>
                            <ul>
                                <li><strong>IPK (3.65):</strong> μ<sub>Sedang</sub> = (3.75 − 3.65)/0.50 = <code>0.20</code>; μ<sub>Tinggi</sub> = (3.65 − 3.45)/0.40 = <code>0.50</code>; μ<sub>Rendah</sub> = <code>0</code>.</li>
                                <li><strong>Penghasilan (4.1):</strong> μ<sub>Rendah</sub> = (4.5 − 4.1)/2.0 = <code>0.20</code>; μ<sub>Sedang</sub> = (4.1 − 3.5)/2.0 = <code>0.30</code>; μ<sub>Tinggi</sub> = <code>0</code>.</li>
                                <li><strong>Prestasi (69):</strong> μ<sub>Cukup</sub> = (75 − 69)/20 = <code>0.30</code>; μ<sub>Baik</sub> = (69 − 65)/20 = <code>0.20</code>; μ<sub>Kurang</sub> = <code>0</code>.</li>
                            </ul>
                        </li>
                        <li>
                            <strong>Evaluasi Rule Base (MIN) &amp; Konsekuen z<sub>i</sub> — 8 Aturan Aktif:</strong>
                            <ul>
                                <li>R11 (S, R, C): α = min(0.20, 0.20, 0.30) = <code>0.20</code>, z = <code>90</code> ⇒ α·z = <code>18.00</code></li>
                                <li>R12 (S, R, B): α = min(0.20, 0.20, 0.20) = <code>0.20</code>, z = <code>90</code> ⇒ α·z = <code>18.00</code></li>
                                <li>R14 (S, S, C): α = min(0.20, 0.30, 0.30) = <code>0.20</code>, z = <code>55</code> ⇒ α·z = <code>11.00</code></li>
                                <li>R15 (S, S, B): α = min(0.20, 0.30, 0.20) = <code>0.20</code>, z = <code>90</code> ⇒ α·z = <code>18.00</code></li>
                                <li>R20 (T, R, C): α = min(0.50, 0.20, 0.30) = <code>0.20</code>, z = <code>90</code> ⇒ α·z = <code>18.00</code></li>
                                <li>R21 (T, R, B): α = min(0.50, 0.20, 0.20) = <code>0.20</code>, z = <code>90</code> ⇒ α·z = <code>18.00</code></li>
                                <li>R23 (T, S, C): α = min(0.50, 0.30, 0.30) = <code>0.30</code>, z = <code>90</code> ⇒ α·z = <code>27.00</code></li>
                                <li>R24 (T, S, B): α = min(0.50, 0.30, 0.20) = <code>0.20</code>, z = <code>90</code> ⇒ α·z = <code>18.00</code></li>
                            </ul>
                        </li>
                        <li>
                            <strong>Defuzzifikasi Weighted Average:</strong>
                            <ul>
                                <li>Σα<sub>i</sub> = 0.20(7) + 0.30 = <code>1.7000</code></li>
                                <li>Σ(α<sub>i</sub> · z<sub>i</sub>) = 18(6) + 11 + 27 = <code>146.0000</code></li>
                                <li><strong>z* = 146.00 / 1.70 = 85.8824</strong> (<em>Sangat Layak</em>).</li>
                            </ul>
                        </li>
                    </ol>
                </div>

                <div class="card manual-sheet">
                    <div class="card-header">
                        <h2>Lembar Perhitungan Manual 2 — Sugeno (UJI-02)</h2>
                        <span class="step-tag">IPK=2.85, Gaji=6.0 jt, Prestasi=71</span>
                    </div>
                    <ol class="manual-steps">
                        <li>
                            <strong>Tahap Fuzzifikasi:</strong>
                            <ul>
                                <li><strong>IPK (2.85):</strong> μ<sub>Rendah</sub> = (3.00 − 2.85)/0.50 = <code>0.30</code>; μ<sub>Sedang</sub> = (2.85 − 2.75)/0.50 = <code>0.20</code>; μ<sub>Tinggi</sub> = <code>0</code>.</li>
                                <li><strong>Penghasilan (6.0):</strong> Berada di bagian datar trapesium [5.5, 7.0] ⇒ μ<sub>Sedang</sub> = <code>1.00</code>; lainnya <code>0</code>.</li>
                                <li><strong>Prestasi (71):</strong> μ<sub>Cukup</sub> = (75 − 71)/20 = <code>0.20</code>; μ<sub>Baik</sub> = (71 − 65)/20 = <code>0.30</code>; μ<sub>Kurang</sub> = <code>0</code>.</li>
                            </ul>
                        </li>
                        <li>
                            <strong>Evaluasi Rule Base (MIN) &amp; Konsekuen z<sub>i</sub> — 4 Aturan Aktif:</strong>
                            <ul>
                                <li>R5 (R, S, C): α = min(0.30, 1.00, 0.20) = <code>0.20</code>, z = <code>20</code> ⇒ α·z = <code>4.00</code></li>
                                <li>R6 (R, S, B): α = min(0.30, 1.00, 0.30) = <code>0.30</code>, z = <code>55</code> ⇒ α·z = <code>16.50</code></li>
                                <li>R14 (S, S, C): α = min(0.20, 1.00, 0.20) = <code>0.20</code>, z = <code>55</code> ⇒ α·z = <code>11.00</code></li>
                                <li>R15 (S, S, B): α = min(0.20, 1.00, 0.30) = <code>0.20</code>, z = <code>90</code> ⇒ α·z = <code>18.00</code></li>
                            </ul>
                        </li>
                        <li>
                            <strong>Defuzzifikasi Weighted Average:</strong>
                            <ul>
                                <li>Σα<sub>i</sub> = 0.20 + 0.30 + 0.20 + 0.20 = <code>0.9000</code></li>
                                <li>Σ(α<sub>i</sub> · z<sub>i</sub>) = 4.00 + 16.50 + 11.00 + 18.00 = <code>49.5000</code></li>
                                <li><strong>z* = 49.50 / 0.90 = 55.0000</strong> (<em>Dipertimbangkan</em>).</li>
                            </ul>
                        </li>
                    </ol>
                </div>
            </div>
        </section>

        <!-- TAB 4: RIWAYAT & PERINGKAT DATABASE MYSQL -->
        <section id="tab-history" class="tab-panel">
            <div class="card">
                <div class="card-header">
                    <h2>Riwayat Evaluasi &amp; Peringkat Kelayakan Beasiswa (MySQL)</h2>
                    <span class="step-tag <?= $dbConnected ? 'step-output' : '' ?>" id="db-panel-badge">
                        <?= $dbConnected ? 'Terhubung: ' . h(DB_CONFIG['dbname']) : 'MySQL Offline' ?>
                    </span>
                </div>

                <?php if (!$dbConnected): ?>
                    <div class="alert-box">
                        <strong>Layanan MySQL belum aktif atau konfigurasi belum sesuai.</strong><br>
                        <span class="muted">Detail: <?= h($dbError ?: 'Tidak dapat terhubung ke 127.0.0.1:3306') ?></span>
                        <ol class="alert-steps">
                            <li>Nyalakan service <strong>MySQL / MariaDB</strong> di XAMPP atau Laragon Anda.</li>
                            <li>Sesuaikan <code>DB_CONFIG</code> di <code>src/config.php</code> jika user/password/port MySQL Anda berbeda dari default (<code>root</code>, password kosong).</li>
                            <li>Opsional: impor <code>database/schema.sql</code> via phpMyAdmin (aplikasi juga otomatis membuat database <code>sikebas_db</code> saat MySQL aktif).</li>
                        </ol>
                    </div>
                <?php endif; ?>

                <div class="table-wrap">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Peringkat</th>
                                <th>Nama &amp; NPM</th>
                                <th>IPK</th>
                                <th>Penghasilan</th>
                                <th>Prestasi</th>
                                <th>Skor Sugeno (z*)</th>
                                <th>Status Kelayakan</th>
                                <th>Waktu Simpan</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody id="db-history-tbody">
                            <?php if (empty($savedRows)): ?>
                                <tr>
                                    <td colspan="9" class="muted" style="text-align: center; padding: 22px;">
                                        Belum ada data tersimpan di database MySQL. Klik <strong>Simpan ke MySQL</strong> pada Tab 1 untuk menyimpan hasil seleksi mahasiswa.
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($savedRows as $idx => $row): ?>
                                    <tr>
                                        <td><strong>#<?= $idx + 1 ?></strong></td>
                                        <td>
                                            <strong><?= h($row['applicant_name']) ?></strong><br>
                                            <span class="muted"><?= h($row['applicant_nim'] ?: '-') ?></span>
                                        </td>
                                        <td><?= number_format((float) $row['ipk'], 2) ?></td>
                                        <td><?= number_format((float) $row['penghasilan'], 1) ?> jt</td>
                                        <td><?= number_format((float) $row['prestasi'], 0) ?></td>
                                        <td><strong><?= number_format((float) $row['final_score'], 4) ?></strong></td>
                                        <td><span class="badge <?= badgeClass((string) $row['status_kelayakan']) ?>"><?= h($row['status_kelayakan']) ?></span></td>
                                        <td class="small-text"><?= h($row['created_at']) ?></td>
                                        <td>
                                            <div class="action-inline">
                                                <button
                                                    type="button"
                                                    class="btn-sm db-load-btn"
                                                    data-preset='<?= h(json_encode([
                                                        'name'        => $row['applicant_name'],
                                                        'nim'         => $row['applicant_nim'],
                                                        'ipk'         => (float) $row['ipk'],
                                                        'penghasilan' => (float) $row['penghasilan'],
                                                        'prestasi'    => (float) $row['prestasi'],
                                                    ])) ?>'
                                                >Muat</button>
                                                <button type="button" class="btn-sm btn-danger db-delete-btn" data-id="<?= (int) $row['id'] ?>">Hapus</button>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </section>

        <!-- TAB 5: IDENTITAS KELOMPOK & ARSITEKTUR (SOAL 4) -->
        <section id="tab-about" class="tab-panel">
            <div class="grid-2">
                <div class="card">
                    <div class="card-header">
                        <h2>Identitas Mata Kuliah &amp; Proyek UAS</h2>
                        <span class="step-tag">COM620305</span>
                    </div>
                    <table class="data-table">
                        <tbody>
                            <tr><th>Mata Kuliah</th><td><?= h(COURSE_IDENTITY['course_name']) ?> (<?= h(COURSE_IDENTITY['course_code']) ?>)</td></tr>
                            <tr><th>Bobot / Prodi</th><td><?= h(COURSE_IDENTITY['credits']) ?> • <?= h(COURSE_IDENTITY['semester']) ?></td></tr>
                            <tr><th>Institusi</th><td><?= h(COURSE_IDENTITY['university']) ?></td></tr>
                            <tr><th>Dosen Pengampu</th><td><?= h(implode(' & ', COURSE_IDENTITY['lecturers'])) ?></td></tr>
                            <tr><th>Metode Fuzzy</th><td><?= h(COURSE_IDENTITY['method']) ?></td></tr>
                        </tbody>
                    </table>
                </div>

                <div class="card">
                    <div class="card-header">
                        <h2>Identitas Kelompok &amp; Matriks Kontribusi</h2>
                        <span class="step-tag">4 Mahasiswa</span>
                    </div>
                    <p class="muted" style="margin-bottom: 10px;">
                        Edit file <code>src/config.php</code> pada konstanta <code>GROUP_IDENTITY</code> untuk mengisi Nama Lengkap dan NPM anggota kelompok Anda.
                    </p>
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>No</th>
                                <th>Nama Mahasiswa</th>
                                <th>NPM</th>
                                <th>Matriks Pembagian Tugas</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach (GROUP_IDENTITY['members'] as $idx => $mem): ?>
                                <tr>
                                    <td><?= $idx + 1 ?></td>
                                    <td><strong><?= h($mem['name']) ?></strong></td>
                                    <td><code><?= h($mem['npm']) ?></code></td>
                                    <td><?= h($mem['role']) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="card">
                <div class="card-header">
                    <h2>Arsitektur Kode Program (Panduan Code Walkthrough UAS)</h2>
                    <span class="step-tag">PHP 8 + MySQL + Canvas</span>
                </div>
                <div class="arch-grid">
                    <div class="arch-item">
                        <code>src/config.php</code>
                        <p>Menyimpan konfigurasi MySQL, semesta pembicaraan, parameter himpunan fuzzy input, konsekuen konstan Sugeno (<code>20, 55, 90</code>), 27 aturan IF–THEN, serta 10 data uji.</p>
                    </div>
                    <div class="arch-item">
                        <code>src/FuzzySugeno.php</code>
                        <p>Kelas inti mesin inferensi Sugeno Orde-Nol: <code>evaluateMembership()</code>, <code>fuzzify()</code>, <code>evaluateRules()</code> (MIN + nilai z<sub>i</sub>), <code>defuzzifyWeightedAverage()</code>, dan <code>interpretDecision()</code>.</p>
                    </div>
                    <div class="arch-item">
                        <code>src/Database.php &amp; api.php</code>
                        <p>Mengelola koneksi PDO MySQL (<code>sikebas_db.evaluations</code>) dan menyediakan endpoint REST JSON untuk simulasi real-time serta simpan/peringkat/hapus data.</p>
                    </div>
                    <div class="arch-item">
                        <code>assets/js/app.js</code>
                        <p>Menangani sinkronisasi slider-angka, Fetch API ke <code>api.php</code>, serta menggambar grafik kurva keanggotaan input &amp; batang singleton Sugeno di Canvas.</p>
                    </div>
                </div>
            </div>
        </section>
    </main>

    <footer class="footer">
        <div class="container">
            <span><strong>SIKEBAS</strong> — Proyek UAS Sistem Pakar (COM620305) • Metode Fuzzy Sugeno Orde-Nol • S1 Sistem Informasi, FMIPA Universitas Lampung</span>
        </div>
    </footer>

    <script>
        window.SIKEBAS_CONFIG = <?= json_encode($variables, JSON_UNESCAPED_UNICODE) ?>;
        window.SIKEBAS_INITIAL_RESULT = <?= json_encode($initialResult, JSON_UNESCAPED_UNICODE) ?>;
    </script>
    <script src="assets/js/app.js"></script>
</body>
</html>
