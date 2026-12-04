(function () {
    'use strict';

    const config = window.SIKEBAS_CONFIG;
    let currentResult = window.SIKEBAS_INITIAL_RESULT;

    // --- Helper evaluasi kurva di JS (identik dengan PHP untuk visualisasi presisi) ---
    function evalMembership(x, set) {
        const p = set.params;
        switch (set.type) {
            case 'left_shoulder': {
                const [, , c, d] = p;
                if (x <= c) return 1;
                if (x >= d) return 0;
                return (d - x) / (d - c);
            }
            case 'right_shoulder': {
                const [a, b] = p;
                if (x <= a) return 0;
                if (x >= b) return 1;
                return (x - a) / (b - a);
            }
            case 'triangle': {
                const [a, b, c] = p;
                if (x <= a || x >= c) return 0;
                if (Math.abs(x - b) < 1e-12) return 1;
                return x < b ? (x - a) / (b - a) : (c - x) / (c - b);
            }
            case 'trapezoid': {
                const [a, b, c, d] = p;
                if (x <= a || x >= d) return 0;
                if (x >= b && x <= c) return 1;
                return x < b ? (x - a) / (b - a) : (d - x) / (d - c);
            }
            default:
                return 0;
        }
    }

    function badgeClass(keyOrLabel) {
        if (keyOrLabel === 'Sangat Layak' || keyOrLabel === 'sangat_layak') return 'badge-high';
        if (keyOrLabel === 'Dipertimbangkan' || keyOrLabel === 'dipertimbangkan') return 'badge-medium';
        return 'badge-low';
    }

    function escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = String(text);
        return div.innerHTML;
    }

    function setLabel(varKey, setKey) {
        if (config.inputs[varKey] && config.inputs[varKey].sets[setKey]) {
            return config.inputs[varKey].sets[setKey].label;
        }
        if (config.output[varKey] && config.output[varKey].sets[setKey]) {
            return config.output[varKey].sets[setKey].label;
        }
        return setKey;
    }

    // --- Tab Navigation ---
    const tabs = document.querySelectorAll('.nav-tab');
    const panels = document.querySelectorAll('.tab-panel');

    function activateTab(tabName) {
        tabs.forEach((btn) => {
            const active = btn.dataset.tab === tabName;
            btn.classList.toggle('active', active);
            btn.setAttribute('aria-selected', active ? 'true' : 'false');
        });
        panels.forEach((panel) => {
            panel.classList.toggle('active', panel.id === 'tab-' + tabName);
        });
        if (tabName === 'simulator') {
            renderAllCharts(currentResult);
        }
    }

    tabs.forEach((btn) => {
        btn.addEventListener('click', () => activateTab(btn.dataset.tab));
    });

    // --- Filter Rule Base ---
    const ruleFilter = document.getElementById('rule-filter');
    if (ruleFilter) {
        ruleFilter.addEventListener('change', () => {
            const val = ruleFilter.value;
            document.querySelectorAll('#rulebase-table tbody tr').forEach((row) => {
                row.style.display = (val === 'all' || row.dataset.consequent === val) ? '' : 'none';
            });
        });
    }

    // --- Sinkronisasi Range Slider & Number Input ---
    const form = document.getElementById('fuzzy-form');
    let debounceTimer = null;

    document.querySelectorAll('[data-sync]').forEach((el) => {
        el.addEventListener('input', () => {
            const target = document.getElementById(el.dataset.sync);
            if (target) {
                target.value = el.value;
            }
            clearTimeout(debounceTimer);
            debounceTimer = setTimeout(submitLiveEvaluation, 100);
        });
    });

    if (form) {
        form.addEventListener('submit', (e) => {
            e.preventDefault();
            submitLiveEvaluation();
        });
    }

    // --- Preset & Tombol Muat ke Simulator ---
    function applyPreset(preset) {
        const nameEl = document.getElementById('applicant_name');
        const nimEl = document.getElementById('applicant_nim');
        if (nameEl && preset.name !== undefined) nameEl.value = preset.name;
        if (nimEl && preset.nim !== undefined) nimEl.value = preset.nim;

        ['ipk', 'penghasilan', 'prestasi'].forEach((k) => {
            const num = document.getElementById('input-' + k);
            const rng = document.getElementById('range-' + k);
            if (num && preset[k] !== undefined) num.value = preset[k];
            if (rng && preset[k] !== undefined) rng.value = preset[k];
        });

        activateTab('simulator');
        submitLiveEvaluation();
        window.scrollTo({ top: 0, behavior: 'smooth' });
    }

    document.querySelectorAll('[data-preset]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const preset = JSON.parse(btn.dataset.preset);
            applyPreset(preset);
        });
    });

    // --- Simpan & Kelola Riwayat MySQL ---
    const btnSaveDb = document.getElementById('btn-save-db');
    const saveFeedback = document.getElementById('save-feedback');
    const historyTbody = document.getElementById('db-history-tbody');
    const dbCountTab = document.getElementById('db-count-tab');

    function renderHistoryRows(rows) {
        if (dbCountTab) {
            dbCountTab.textContent = String(rows.length);
        }
        if (!historyTbody) return;
        if (!rows.length) {
            historyTbody.innerHTML = `
                <tr>
                    <td colspan="9" class="muted" style="text-align: center; padding: 22px;">
                        Belum ada data tersimpan di database MySQL. Klik <strong>Simpan ke MySQL</strong> pada Tab 1 untuk menyimpan hasil seleksi mahasiswa.
                    </td>
                </tr>
            `;
            return;
        }
        historyTbody.innerHTML = rows.map((row, idx) => {
            const preset = JSON.stringify({
                name: row.applicant_name,
                nim: row.applicant_nim,
                ipk: Number(row.ipk),
                penghasilan: Number(row.penghasilan),
                prestasi: Number(row.prestasi),
            });
            return `
                <tr>
                    <td><strong>#${idx + 1}</strong></td>
                    <td>
                        <strong>${escapeHtml(row.applicant_name)}</strong><br>
                        <span class="muted">${escapeHtml(row.applicant_nim || '-')}</span>
                    </td>
                    <td>${Number(row.ipk).toFixed(2)}</td>
                    <td>${Number(row.penghasilan).toFixed(1)} jt</td>
                    <td>${Number(row.prestasi).toFixed(0)}</td>
                    <td><strong>${Number(row.centroid_score).toFixed(4)}</strong></td>
                    <td><span class="badge ${badgeClass(row.status_kelayakan)}">${escapeHtml(row.status_kelayakan)}</span></td>
                    <td class="small-text">${escapeHtml(row.created_at)}</td>
                    <td>
                        <div class="action-inline">
                            <button type="button" class="btn-sm db-load-btn" data-preset='${escapeHtml(preset)}'>Muat</button>
                            <button type="button" class="btn-sm btn-danger db-delete-btn" data-id="${Number(row.id)}">Hapus</button>
                        </div>
                    </td>
                </tr>
            `;
        }).join('');
    }

    if (btnSaveDb) {
        btnSaveDb.addEventListener('click', async () => {
            const payload = {
                action: 'save',
                applicant_name: (document.getElementById('applicant_name').value || '').trim() || 'Kandidat Mahasiswa',
                applicant_nim: (document.getElementById('applicant_nim').value || '').trim(),
                ipk: parseFloat(document.getElementById('input-ipk').value),
                penghasilan: parseFloat(document.getElementById('input-penghasilan').value),
                prestasi: parseFloat(document.getElementById('input-prestasi').value),
            };
            try {
                const resp = await fetch('api.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(payload),
                });
                const data = await resp.json();
                if (data.result) {
                    currentResult = data.result;
                    updateUI(currentResult);
                }
                if (saveFeedback) {
                    saveFeedback.textContent = data.message || (data.ok ? 'Tersimpan.' : 'Gagal menyimpan.');
                    saveFeedback.className = 'save-feedback ' + (data.ok ? 'ok' : 'err');
                }
                if (data.ok && Array.isArray(data.rows)) {
                    renderHistoryRows(data.rows);
                }
            } catch (err) {
                if (saveFeedback) {
                    saveFeedback.textContent = 'Gagal menghubungi api.php.';
                    saveFeedback.className = 'save-feedback err';
                }
            }
        });
    }

    if (historyTbody) {
        historyTbody.addEventListener('click', async (e) => {
            const loadBtn = e.target.closest('.db-load-btn');
            if (loadBtn) {
                applyPreset(JSON.parse(loadBtn.dataset.preset));
                return;
            }
            const delBtn = e.target.closest('.db-delete-btn');
            if (delBtn) {
                const id = Number(delBtn.dataset.id);
                const resp = await fetch('api.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ action: 'delete', id }),
                });
                const data = await resp.json();
                if (data.ok && Array.isArray(data.rows)) {
                    renderHistoryRows(data.rows);
                }
            }
        });
    }

    // --- Fetch API ke api.php ---
    async function submitLiveEvaluation() {
        const payload = {
            ipk: parseFloat(document.getElementById('input-ipk').value),
            penghasilan: parseFloat(document.getElementById('input-penghasilan').value),
            prestasi: parseFloat(document.getElementById('input-prestasi').value),
        };

        try {
            const resp = await fetch('api.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(payload),
            });
            const data = await resp.json();
            if (data.ok && data.result) {
                currentResult = data.result;
                updateUI(currentResult);
            }
        } catch (err) {
            console.error('Gagal memanggil api.php:', err);
        }
    }

    // --- Pembaruan DOM Hasil Perhitungan Sugeno ---
    function updateUI(res) {
        const name = (document.getElementById('applicant_name').value || '').trim() || 'Kandidat Mahasiswa';
        const nim = (document.getElementById('applicant_nim').value || '').trim();

        document.getElementById('res-applicant').textContent = nim ? `${name} • ${nim}` : name;
        document.getElementById('res-score').textContent = res.defuzzification.weighted_average.toFixed(2);
        document.getElementById('res-num').textContent = res.defuzzification.numerator.toFixed(4);
        document.getElementById('res-den').textContent = res.defuzzification.denominator.toFixed(4);
        document.getElementById('res-z-exact').textContent = res.defuzzification.weighted_average.toFixed(4);

        const statusEl = document.getElementById('res-status');
        statusEl.textContent = res.decision.status;
        statusEl.className = 'status-badge ' + badgeClass(res.decision.status);
        document.getElementById('res-summary').textContent = res.decision.summary;

        // Ringkasan bobot singleton Sugeno
        const singletonStrip = document.getElementById('singleton-strip');
        singletonStrip.innerHTML = Object.values(res.singleton_weights).map((sw) => `
            <div class="mu-chip">
                <span class="dot" style="background: ${escapeHtml(sw.color)}"></span>
                <span>${escapeHtml(sw.label)} (z=${Number(sw.z).toFixed(0)}): <strong>Σα = ${Number(sw.sum_alpha).toFixed(4)}</strong></span>
            </div>
        `).join('');

        // Rekomendasi
        document.getElementById('res-actions').innerHTML = res.decision.actions
            .map((a) => `<li>${escapeHtml(a)}</li>`)
            .join('');

        // Fuzzifikasi
        const fuzzContainer = document.getElementById('fuzzification-container');
        fuzzContainer.innerHTML = Object.values(res.fuzzification).map((fData) => {
            const bars = Object.values(fData.sets).map((s) => `
                <div class="fuzz-bar-row">
                    <span class="fuzz-set-name">${escapeHtml(s.label)}</span>
                    <div class="bar-track">
                        <div class="bar-fill" style="width: ${(s.mu * 100).toFixed(1)}%; background: ${escapeHtml(s.color)}"></div>
                    </div>
                    <span class="fuzz-mu-val">${Number(s.mu).toFixed(4)}</span>
                </div>
            `).join('');
            return `
                <div class="fuzz-card">
                    <div class="fuzz-card-head">
                        <strong>${escapeHtml(fData.label)}</strong>
                        <span>x = ${escapeHtml(fData.value)} ${escapeHtml(fData.unit)}</span>
                    </div>
                    <div class="fuzz-bars">${bars}</div>
                </div>
            `;
        }).join('');

        // Fired Rules Sugeno (5 kolom)
        document.getElementById('fired-count-tag').textContent = `${res.fired_rules.length} Aturan Aktif`;

        const tbody = document.getElementById('fired-rules-tbody');
        tbody.innerHTML = res.fired_rules.map((fr) => {
            const a = fr.antecedents;
            return `
                <tr>
                    <td><strong>${escapeHtml(fr.id)}</strong></td>
                    <td class="small-text">
                        IPK ${escapeHtml(setLabel('ipk', a.ipk.set))} (${Number(a.ipk.mu).toFixed(2)}) ∧
                        Penghasilan ${escapeHtml(setLabel('penghasilan', a.penghasilan.set))} (${Number(a.penghasilan.mu).toFixed(2)}) ∧
                        Prestasi ${escapeHtml(setLabel('prestasi', a.prestasi.set))} (${Number(a.prestasi.mu).toFixed(2)})
                    </td>
                    <td><strong>${Number(fr.alpha).toFixed(4)}</strong></td>
                    <td><span class="badge ${badgeClass(fr.consequent)}">${escapeHtml(setLabel('kelayakan', fr.consequent))} (${Number(fr.z_i).toFixed(0)})</span></td>
                    <td><strong>${Number(fr.weighted).toFixed(4)}</strong></td>
                </tr>
            `;
        }).join('');

        renderAllCharts(res);
    }

    // --- Penggambaran Grafik Kurva di HTML5 Canvas ---
    function prepareCanvas(canvas) {
        const dpr = window.devicePixelRatio || 1;
        const rect = canvas.getBoundingClientRect();
        const w = rect.width > 0 ? rect.width : 460;
        const h = 220;
        canvas.width = Math.round(w * dpr);
        canvas.height = Math.round(h * dpr);
        const ctx = canvas.getContext('2d');
        ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
        return { ctx, w, h };
    }

    function drawMembershipChart(canvasId, varMeta, crispVal, options = {}) {
        const canvas = document.getElementById(canvasId);
        if (!canvas) return;
        const { ctx, w, h } = prepareCanvas(canvas);

        const pad = { top: 26, right: 16, bottom: 30, left: 38 };
        const plotW = w - pad.left - pad.right;
        const plotH = h - pad.top - pad.bottom;

        const xMin = varMeta.min;
        const xMax = varMeta.max;
        const toPxX = (x) => pad.left + ((x - xMin) / (xMax - xMin)) * plotW;
        const toPxY = (mu) => pad.top + (1 - mu) * plotH;

        ctx.clearRect(0, 0, w, h);

        // Grid horizontal (0.0, 0.5, 1.0)
        ctx.strokeStyle = '#e2e8f0';
        ctx.lineWidth = 1;
        ctx.font = '11px Segoe UI, sans-serif';
        ctx.fillStyle = '#64748b';

        [0, 0.25, 0.5, 0.75, 1].forEach((yVal) => {
            const py = toPxY(yVal);
            ctx.beginPath();
            ctx.moveTo(pad.left, py);
            ctx.lineTo(w - pad.right, py);
            ctx.stroke();
            if (yVal === 0 || yVal === 0.5 || yVal === 1) {
                ctx.textAlign = 'right';
                ctx.fillText(yVal.toFixed(1), pad.left - 6, py + 4);
            }
        });

        // Sumbu X ticks (5 titik)
        ctx.textAlign = 'center';
        for (let i = 0; i <= 4; i++) {
            const xv = xMin + ((xMax - xMin) * i) / 4;
            const px = toPxX(xv);
            ctx.beginPath();
            ctx.moveTo(px, pad.top);
            ctx.lineTo(px, pad.top + plotH);
            ctx.stroke();
            const label = (xMax - xMin) <= 5 ? xv.toFixed(1) : Math.round(xv).toString();
            ctx.fillText(label, px, h - 10);
        }

        // Jika chart output: arsir area agregasi MAX terlebih dahulu
        if (options.aggregatedAlphas) {
            const alphas = options.aggregatedAlphas;
            const samples = 240;
            ctx.beginPath();
            ctx.moveTo(toPxX(xMin), toPxY(0));
            for (let i = 0; i <= samples; i++) {
                const z = xMin + ((xMax - xMin) * i) / samples;
                let maxMu = 0;
                Object.entries(varMeta.sets).forEach(([sKey, sMeta]) => {
                    const a = alphas[sKey] || 0;
                    if (a > 0) {
                        const c = Math.min(a, evalMembership(z, sMeta));
                        if (c > maxMu) maxMu = c;
                    }
                });
                ctx.lineTo(toPxX(z), toPxY(maxMu));
            }
            ctx.lineTo(toPxX(xMax), toPxY(0));
            ctx.closePath();
            ctx.fillStyle = 'rgba(37, 99, 235, 0.22)';
            ctx.fill();
            ctx.strokeStyle = '#1d4ed8';
            ctx.lineWidth = 2;
            ctx.stroke();
        }

        // Gambar kurva masing-masing himpunan fuzzy
        const samples = 200;
        let legendX = pad.left;
        Object.values(varMeta.sets).forEach((sMeta) => {
            ctx.beginPath();
            for (let i = 0; i <= samples; i++) {
                const x = xMin + ((xMax - xMin) * i) / samples;
                const mu = evalMembership(x, sMeta);
                const px = toPxX(x);
                const py = toPxY(mu);
                if (i === 0) ctx.moveTo(px, py);
                else ctx.lineTo(px, py);
            }
            ctx.strokeStyle = sMeta.color;
            ctx.lineWidth = 2.2;
            ctx.stroke();

            // Legend di atas plot
            ctx.fillStyle = sMeta.color;
            ctx.fillRect(legendX, 8, 10, 10);
            ctx.fillStyle = '#334155';
            ctx.textAlign = 'left';
            ctx.font = 'bold 11px Segoe UI, sans-serif';
            ctx.fillText(sMeta.label, legendX + 14, 17);
            legendX += ctx.measureText(sMeta.label).width + 28;
        });

        // Garis vertikal input crisp / centroid
        const markerX = toPxX(crispVal);
        ctx.save();
        ctx.setLineDash([5, 4]);
        ctx.strokeStyle = '#0f172a';
        ctx.lineWidth = 1.8;
        ctx.beginPath();
        ctx.moveTo(markerX, pad.top);
        ctx.lineTo(markerX, pad.top + plotH);
        ctx.stroke();
        ctx.restore();

        // Titik potong μ(x) untuk input
        if (!options.aggregatedAlphas) {
            Object.values(varMeta.sets).forEach((sMeta) => {
                const mu = evalMembership(crispVal, sMeta);
                if (mu > 0) {
                    ctx.beginPath();
                    ctx.arc(markerX, toPxY(mu), 4.5, 0, Math.PI * 2);
                    ctx.fillStyle = sMeta.color;
                    ctx.fill();
                    ctx.strokeStyle = '#fff';
                    ctx.lineWidth = 1.5;
                    ctx.stroke();
                }
            });
        }

        // Label nilai crisp / z* di atas garis vertikal
        const badgeText = options.isOutput
            ? `z* = ${crispVal.toFixed(2)}`
            : `x = ${crispVal}`;
        ctx.font = 'bold 11px Segoe UI, sans-serif';
        const tw = ctx.measureText(badgeText).width + 10;
        const bx = Math.min(Math.max(markerX - tw / 2, pad.left), w - pad.right - tw);
        ctx.fillStyle = '#0f172a';
        ctx.fillRect(bx, pad.top + 3, tw, 18);
        ctx.fillStyle = '#fff';
        ctx.textAlign = 'center';
        ctx.fillText(badgeText, bx + tw / 2, pad.top + 15);
    }

    function drawSugenoOutputChart(canvasId, outVarMeta, res) {
        const canvas = document.getElementById(canvasId);
        if (!canvas) return;
        const { ctx, w, h } = prepareCanvas(canvas);

        const pad = { top: 28, right: 18, bottom: 30, left: 42 };
        const plotW = w - pad.left - pad.right;
        const plotH = h - pad.top - pad.bottom;

        const xMin = outVarMeta.min;
        const xMax = outVarMeta.max;
        const toPxX = (z) => pad.left + ((z - xMin) / (xMax - xMin)) * plotW;
        const toPxY = (ratio) => pad.top + (1 - Math.min(1, ratio)) * plotH;

        ctx.clearRect(0, 0, w, h);

        // Grid horizontal (proporsi bobot 0.0 - 1.0)
        ctx.strokeStyle = '#e2e8f0';
        ctx.lineWidth = 1;
        ctx.font = '11px Segoe UI, sans-serif';
        ctx.fillStyle = '#64748b';

        [0, 0.25, 0.5, 0.75, 1].forEach((yVal) => {
            const py = toPxY(yVal);
            ctx.beginPath();
            ctx.moveTo(pad.left, py);
            ctx.lineTo(w - pad.right, py);
            ctx.stroke();
            if (yVal === 0 || yVal === 0.5 || yVal === 1) {
                ctx.textAlign = 'right';
                ctx.fillText(Math.round(yVal * 100) + '%', pad.left - 6, py + 4);
            }
        });

        // Sumbu X ticks
        ctx.textAlign = 'center';
        [0, 20, 40, 55, 70, 90, 100].forEach((zv) => {
            const px = toPxX(zv);
            ctx.beginPath();
            ctx.moveTo(px, pad.top);
            ctx.lineTo(px, pad.top + plotH);
            ctx.stroke();
            ctx.fillText(String(zv), px, h - 10);
        });

        // Gambar legend & batang singleton Sugeno (proporsi Σα / Σtotal)
        const totalAlpha = Math.max(res.defuzzification.denominator || 0, 1e-9);
        let legendX = pad.left;
        Object.values(res.singleton_weights).forEach((sw) => {
            const px = toPxX(sw.z);
            const share = sw.sum_alpha / totalAlpha;

            // Tiang referensi tipis (100%)
            ctx.save();
            ctx.setLineDash([3, 3]);
            ctx.strokeStyle = '#cbd5e1';
            ctx.lineWidth = 1.5;
            ctx.beginPath();
            ctx.moveTo(px, toPxY(0));
            ctx.lineTo(px, toPxY(1));
            ctx.stroke();
            ctx.restore();

            // Batang bobot aktif singleton
            if (share > 0) {
                const topY = toPxY(share);
                ctx.strokeStyle = sw.color;
                ctx.lineWidth = 8;
                ctx.beginPath();
                ctx.moveTo(px, toPxY(0));
                ctx.lineTo(px, topY);
                ctx.stroke();

                ctx.beginPath();
                ctx.arc(px, topY, 5, 0, Math.PI * 2);
                ctx.fillStyle = sw.color;
                ctx.fill();
                ctx.strokeStyle = '#fff';
                ctx.lineWidth = 1.5;
                ctx.stroke();

                ctx.fillStyle = '#0f172a';
                ctx.font = 'bold 10px Segoe UI, sans-serif';
                ctx.textAlign = 'center';
                ctx.fillText(`${(share * 100).toFixed(0)}%`, px, Math.max(pad.top + 10, topY - 9));
            }

            // Legend di atas
            ctx.fillStyle = sw.color;
            ctx.fillRect(legendX, 8, 10, 10);
            ctx.fillStyle = '#334155';
            ctx.textAlign = 'left';
            ctx.font = 'bold 11px Segoe UI, sans-serif';
            const legTxt = `${sw.label} (${sw.z})`;
            ctx.fillText(legTxt, legendX + 14, 17);
            legendX += ctx.measureText(legTxt).width + 24;
        });

        // Garis vertikal hasil Weighted Average (z*)
        const zStar = res.defuzzification.weighted_average;
        const markerX = toPxX(zStar);
        ctx.save();
        ctx.setLineDash([5, 4]);
        ctx.strokeStyle = '#0f172a';
        ctx.lineWidth = 2.2;
        ctx.beginPath();
        ctx.moveTo(markerX, pad.top);
        ctx.lineTo(markerX, pad.top + plotH);
        ctx.stroke();
        ctx.restore();

        const badgeText = `z* = ${zStar.toFixed(2)}`;
        ctx.font = 'bold 11px Segoe UI, sans-serif';
        const tw = ctx.measureText(badgeText).width + 12;
        const bx = Math.min(Math.max(markerX - tw / 2, pad.left), w - pad.right - tw);
        ctx.fillStyle = '#0f172a';
        ctx.fillRect(bx, pad.top + 3, tw, 18);
        ctx.fillStyle = '#fff';
        ctx.textAlign = 'center';
        ctx.fillText(badgeText, bx + tw / 2, pad.top + 15);
    }

    function renderAllCharts(res) {
        if (!res) return;
        drawMembershipChart('chart-ipk', config.inputs.ipk, res.inputs.ipk);
        drawMembershipChart('chart-penghasilan', config.inputs.penghasilan, res.inputs.penghasilan);
        drawMembershipChart('chart-prestasi', config.inputs.prestasi, res.inputs.prestasi);
        drawSugenoOutputChart('chart-kelayakan', config.output.kelayakan, res);
    }

    window.addEventListener('resize', () => renderAllCharts(currentResult));
    renderAllCharts(currentResult);
})();
