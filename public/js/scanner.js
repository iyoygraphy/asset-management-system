(() => {
    const resultBox = document.getElementById('scanResult');
    const codeInput = document.getElementById('scanCode');
    const feedback = document.getElementById('scanFeedback');
    let scanner = null;

    async function lookup(code) {
        if (!code) return;
        feedback.textContent = `Mencari ${code}…`;
        try {
            const response = await fetch(`${window.assetScannerConfig.lookup}?code=${encodeURIComponent(code)}`, { headers: { Accept: 'application/json' } });
            const payload = await response.json();
            if (!response.ok) throw new Error(payload.message || 'Aset tidak ditemukan');
            const asset = payload.asset;
            const card = document.createElement('div');
            card.className = 'card card-sm border';
            card.innerHTML = `<div class="card-body"><div class="d-flex justify-content-between"><div><div class="subheader" data-field="tag"></div><h3 class="mb-1" data-field="name"></h3><div class="text-secondary" data-field="category"></div></div><span class="badge align-self-start" data-field="status"></span></div><hr><div class="row g-2"><div class="col-6"><div class="text-secondary small">Cabang / Ruang</div><strong data-field="location"></strong></div><div class="col-6"><div class="text-secondary small">Pemegang</div><strong data-field="employee"></strong></div><div class="col-12"><div class="text-secondary small">Nilai buku</div><strong data-field="value"></strong></div></div><a class="btn btn-outline-primary w-100 mt-3" data-field="link">Buka detail aset</a></div>`;
            card.querySelector('[data-field="tag"]').textContent = asset.tag;
            card.querySelector('[data-field="name"]').textContent = asset.name;
            card.querySelector('[data-field="category"]').textContent = `${asset.category || '—'} · ${asset.serial || 'Tanpa serial'}`;
            const badge = card.querySelector('[data-field="status"]'); badge.textContent = asset.status || '—'; badge.classList.add(`bg-${asset.status_color || 'secondary'}-lt`);
            card.querySelector('[data-field="location"]').textContent = `${asset.branch || '—'} / ${asset.room || '—'}`;
            card.querySelector('[data-field="employee"]').textContent = asset.employee || '—';
            card.querySelector('[data-field="value"]').textContent = asset.book_value;
            card.querySelector('[data-field="link"]').href = asset.url;
            resultBox.replaceChildren(card); feedback.textContent = 'Barcode terbaca ✓'; codeInput.value = code;
            try { const context = new AudioContext(); const oscillator = context.createOscillator(); const gain = context.createGain(); oscillator.connect(gain); gain.connect(context.destination); oscillator.frequency.value = 880; gain.gain.value = .04; oscillator.start(); oscillator.stop(context.currentTime + .08); } catch (_) {}
        } catch (error) {
            feedback.textContent = error.message;
            const alert = document.createElement('div'); alert.className = 'alert alert-warning'; alert.textContent = error.message; resultBox.replaceChildren(alert);
        }
    }

    document.getElementById('lookupBtn').addEventListener('click', () => lookup(codeInput.value.trim()));
    codeInput.addEventListener('keydown', event => { if (event.key === 'Enter') { event.preventDefault(); lookup(codeInput.value.trim()); } });
    document.getElementById('startCamera').addEventListener('click', async () => {
        scanner = new Html5Qrcode('qrReader');
        try {
            await scanner.start({ facingMode: 'environment' }, { fps: 10, qrbox: { width: 240, height: 240 } }, text => lookup(text));
            document.getElementById('startCamera').disabled = true; document.getElementById('stopCamera').disabled = false;
        } catch (error) { feedback.textContent = `Kamera tidak dapat dibuka: ${error}`; }
    });
    document.getElementById('stopCamera').addEventListener('click', async () => {
        if (scanner) { await scanner.stop(); scanner.clear(); scanner = null; }
        document.getElementById('startCamera').disabled = false; document.getElementById('stopCamera').disabled = true;
    });
})();
