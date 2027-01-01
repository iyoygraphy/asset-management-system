(() => {
    const data = window.masterLookupData;
    const formContainer = document.getElementById('masterFields');
    const typeInput = document.getElementById('masterTypeInput');
    const typeSelect = document.getElementById('masterType');

    const esc = (v) => String(v ?? '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/"/g, '&quot;');

    const input = (name, label, type = 'text', required = false, val = '') => `
        <div class="mb-2">
            <label class="form-label ${required ? 'required' : ''}">${label}</label>
            <input class="form-control" type="${type}" name="${name}" ${required ? 'required' : ''} value="${esc(val)}">
        </div>`;

    const select = (name, label, rows, required = false, selectedVal = '') => `
        <div class="mb-2">
            <label class="form-label ${required ? 'required' : ''}">${label}</label>
            <select class="form-select select2" name="${name}" ${required ? 'required' : ''}>
                <option value="">Pilih...</option>
                ${rows.map((row) => `<option value="${row.id}" ${String(row.id) === String(selectedVal ?? '') ? 'selected' : ''}>${esc(row.name)}</option>`).join('')}
            </select>
        </div>`;

    function buildFields(type, rec = {}, isCreate = true) {
        if (type === 'branch') {
            return input('code', 'Kode Cabang', 'text', true, rec.code)
                + input('name', 'Nama Cabang', 'text', true, rec.name)
                + input('address', 'Alamat', 'text', false, rec.address)
                + input('pic_name', 'PIC / Kepala Cabang', 'text', false, rec.pic_name)
                + input('phone', 'Telepon', 'text', false, rec.phone);
        }
        if (type === 'building') {
            return select('branch_id', 'Cabang', data.branches, true, rec.branch_id)
                + input('name', 'Nama Gedung / Area', 'text', true, rec.name);
        }
        if (type === 'room') {
            return select('branch_id', 'Cabang', data.branches, true, rec.branch_id)
                + select('building_id', 'Gedung / Area (opsional)', data.buildings, false, rec.building_id)
                + input('code', 'Kode Ruangan', 'text', false, rec.code)
                + input('name', 'Nama Ruangan', 'text', true, rec.name);
        }
        if (type === 'department') {
            return select('branch_id', 'Cabang (kosong = Global)', data.branches, false, rec.branch_id)
                + input('code', 'Kode Departemen', 'text', false, rec.code)
                + input('name', 'Nama Departemen', 'text', true, rec.name);
        }
        if (type === 'employee') {
            let html = select('branch_id', 'Cabang', data.branches, false, rec.branch_id)
                + select('department_id', 'Departemen', data.departments, false, rec.department_id)
                + input('employee_no', 'Nomor Karyawan (NIK)', 'text', false, rec.employee_no)
                + input('name', 'Nama Karyawan', 'text', true, rec.name)
                + input('position', 'Jabatan', 'text', false, rec.position)
                + input('email', 'Email', 'email', false, rec.email)
                + input('phone', 'Telepon', 'text', false, rec.phone);
            if (isCreate) {
                html += `<div class="border rounded p-2 mt-2 bg-body-tertiary">
                    <label class="form-check mb-1">
                        <input class="form-check-input" type="checkbox" name="create_portal_login" value="1">
                        <span class="form-check-label small fw-medium">Buatkan akun Employee Self-Service otomatis</span>
                    </label>
                    <input class="form-control form-control-sm mt-1" type="password" name="portal_password" placeholder="Password portal (default: Karyawan123!)">
                </div>`;
            } else {
                html += select('user_id', 'Akun Login Self-Service', data.users, false, rec.user_id);
            }
            return html;
        }
        if (type === 'category') {
            const method = rec.depreciation_method || 'straight_line';
            return input('code', 'Kode Kategori', 'text', true, rec.code)
                + input('name', 'Nama Kategori', 'text', true, rec.name)
                + input('description', 'Deskripsi', 'text', false, rec.description)
                + `<label class="form-check mb-2">
                    <input class="form-check-input" type="checkbox" name="use_global_depreciation" value="1" ${rec.use_global_depreciation ? 'checked' : ''}>
                    <span class="form-check-label small">Ikuti Aturan Penyusutan Global</span>
                   </label>`
                + `<div class="mb-2"><label class="form-label">Metode Depresiasi</label>
                    <select class="form-select" name="depreciation_method">
                        <option value="none" ${method === 'none' ? 'selected' : ''}>Tanpa Penyusutan</option>
                        <option value="straight_line" ${method === 'straight_line' ? 'selected' : ''}>Straight Line (Garis Lurus)</option>
                        <option value="declining_balance" ${method === 'declining_balance' ? 'selected' : ''}>Declining Balance (Saldo Menurun)</option>
                    </select></div>`
                + input('useful_life_months', 'Umur Ekonomis (Bulan)', 'number', true, rec.useful_life_months ?? 60)
                + input('salvage_value', 'Nilai Residu (Salvage)', 'number', false, rec.salvage_value ?? 0);
        }
        if (type === 'vendor') {
            return input('name', 'Nama Vendor', 'text', true, rec.name)
                + input('contact_name', 'Nama Kontak / Sales', 'text', false, rec.contact_name)
                + input('email', 'Email', 'email', false, rec.email)
                + input('phone', 'Telepon', 'text', false, rec.phone)
                + input('address', 'Alamat', 'text', false, rec.address);
        }
        if (type === 'brand') {
            return input('name', 'Nama Merk', 'text', true, rec.name);
        }
        if (type === 'model') {
            return select('brand_id', 'Merk (Brand)', data.brands, false, rec.brand_id)
                + input('name', 'Nama Model', 'text', true, rec.name);
        }
        return '';
    }

    function renderCreate() {
        const type = typeSelect.value;
        typeInput.value = type;
        formContainer.innerHTML = buildFields(type, {}, true);
        window.initSelect2?.(formContainer);
    }

    if (window.jQuery) {
        window.jQuery(typeSelect).on('change', renderCreate);
    } else {
        typeSelect.addEventListener('change', renderCreate);
    }
    renderCreate();

    // Edit Modal handler
    const editModalEl = document.getElementById('editMasterModal');
    const editForm = document.getElementById('editMasterForm');
    const editTitle = document.getElementById('editMasterTitle');
    const editBody = document.getElementById('editMasterBody');

    document.addEventListener('click', (event) => {
        const btn = event.target.closest('.btn-edit-master');
        if (!btn) return;
        const type = btn.dataset.type;
        const id = btn.dataset.id;
        const record = JSON.parse(btn.dataset.record || '{}');
        editForm.action = `${data.updateBaseUrl}/${type}/${id}`;
        editTitle.textContent = `Edit ${type.charAt(0).toUpperCase() + type.slice(1)}`;
        editBody.innerHTML = buildFields(type, record, false);
        window.openModal(editModalEl);
    });
})();
