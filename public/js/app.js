(() => {
    const locale = document.documentElement.lang || 'id';

    window.dtLanguage = locale === 'en'
        ? {
            processing: 'Loading data...',
            search: 'Search:',
            lengthMenu: 'Show _MENU_ entries',
            info: 'Showing _START_ to _END_ of _TOTAL_ entries',
            infoEmpty: 'No entries available',
            infoFiltered: '(filtered from _MAX_ total entries)',
            zeroRecords: 'No matching records found',
            emptyTable: 'No data available in table',
            paginate: { first: '«', previous: '‹', next: '›', last: '»' },
        }
        : {
            processing: 'Memuat data...',
            search: 'Cari:',
            lengthMenu: 'Tampilkan _MENU_ data',
            info: 'Menampilkan _START_ sampai _END_ dari _TOTAL_ data',
            infoEmpty: 'Tidak ada data',
            infoFiltered: '(disaring dari _MAX_ total data)',
            zeroRecords: 'Tidak ada data yang cocok',
            emptyTable: 'Belum ada data tercatat',
            paginate: { first: '«', previous: '‹', next: '›', last: '»' },
        };

    window.initSelect2 = (scope = document) => {
        if (!window.jQuery || !window.jQuery.fn.select2) return;
        const root = scope.querySelectorAll ? scope : document;
        root.querySelectorAll('select.select2, select.select2-remote').forEach((element) => {
            const $el = window.jQuery(element);
            if ($el.hasClass('select2-hidden-accessible')) {
                return;
            }
            const modal = element.closest('.modal');
            const options = {
                theme: 'bootstrap-5',
                width: '100%',
                placeholder: element.dataset.placeholder || (locale === 'en' ? 'Select...' : 'Pilih...'),
                allowClear: !element.required && !element.multiple,
                dropdownParent: modal ? window.jQuery(modal) : window.jQuery(document.body),
            };

            if (element.classList.contains('select2-remote')) {
                options.minimumInputLength = 0;
                options.ajax = {
                    url: `/lookup/${element.dataset.lookup}`,
                    dataType: 'json',
                    delay: 200,
                    data: (params) => {
                        const query = { q: params.term || '' };
                        if (element.dataset.paramBranch) {
                            const branchEl = document.querySelector(element.dataset.paramBranch);
                            if (branchEl && branchEl.value) query.branch_id = branchEl.value;
                        }
                        if (element.dataset.paramBrand) {
                            const brandEl = document.querySelector(element.dataset.paramBrand);
                            if (brandEl && brandEl.value) query.brand_id = brandEl.value;
                        }
                        if (element.dataset.filter) {
                            query[element.dataset.filter] = 1;
                        }
                        return query;
                    },
                    processResults: (data) => data,
                    cache: true,
                };
            }

            $el.select2(options);
        });
    };

    window.initDataTables = (scope = document) => {
        if (!window.DataTable) return;
        const root = scope.querySelectorAll ? scope : document;
        root.querySelectorAll('table.js-datatable').forEach((table) => {
            if (DataTable.isDataTable(table)) return;
            const pageLength = parseInt(table.dataset.pageLength || '10', 10);
            new DataTable(table, {
                pageLength,
                lengthMenu: [10, 15, 25, 50, 100],
                language: window.dtLanguage,
                order: [],
            });
        });
    };

    window.openModal = (target) => {
        const el = typeof target === 'string' ? document.getElementById(target) : target;
        if (!el) return;
        const ModalCtor = window.bootstrap?.Modal || window.tabler?.bootstrap?.Modal;
        if (ModalCtor) {
            ModalCtor.getOrCreateInstance(el).show();
            return;
        }
        const trigger = document.createElement('button');
        trigger.type = 'button';
        trigger.className = 'd-none';
        trigger.setAttribute('data-bs-toggle', 'modal');
        trigger.setAttribute('data-bs-target', `#${el.id}`);
        document.body.appendChild(trigger);
        trigger.click();
        trigger.remove();
    };

    // Re-init Select2 properly inside Bootstrap modals (with dropdownParent)
    document.addEventListener('shown.bs.modal', (event) => {
        window.initSelect2(event.target);
    });

    // Fix DataTables column widths when revealed inside Bootstrap tabs
    document.addEventListener('shown.bs.tab', () => {
        if (window.DataTable) {
            document.querySelectorAll('table.dataTable').forEach((tbl) => {
                try {
                    const api = new DataTable.Api(tbl);
                    api.columns.adjust();
                } catch (_) {}
            });
        }
    });

    // Light / Dark Mode Switcher + White-Label Logo Swap
    function syncThemeVisuals(theme) {
        document.documentElement.dataset.bsTheme = theme;
        const icon = document.getElementById('themeToggleIcon');
        if (icon) {
            icon.className = theme === 'dark' ? 'ti ti-sun' : 'ti ti-moon';
        }
        document.querySelectorAll('[data-logo-light][data-logo-dark]').forEach((img) => {
            const nextSrc = theme === 'dark' ? img.dataset.logoDark : img.dataset.logoLight;
            if (nextSrc) img.src = nextSrc;
        });
    }

    const storedTheme = localStorage.getItem('asset-theme');
    if (storedTheme === 'dark' || storedTheme === 'light') {
        syncThemeVisuals(storedTheme);
    } else {
        syncThemeVisuals(document.documentElement.dataset.bsTheme || 'light');
    }

    const toggle = document.getElementById('themeToggle');
    if (toggle) {
        toggle.addEventListener('click', () => {
            const next = document.documentElement.dataset.bsTheme === 'dark' ? 'light' : 'dark';
            localStorage.setItem('asset-theme', next);
            syncThemeVisuals(next);
        });
    }

    document.addEventListener('DOMContentLoaded', () => {
        window.initSelect2(document);
        window.initDataTables(document);
    });
})();
