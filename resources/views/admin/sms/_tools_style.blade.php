<style>
    .rep-filter { display: flex; gap: 10px; flex-wrap: wrap; align-items: center; }
    .zx-form.rep-filter input, .zx-form.rep-filter select { width: auto; min-width: 170px; }
    .show-records { display: flex; justify-content: flex-end; align-items: center; gap: 8px;
        padding: 12px 16px; border-bottom: 1px solid var(--line); font-weight: 600; }
    .show-records select { width: auto; }
    .dt-tools { display: flex; justify-content: space-between; align-items: center; gap: 12px;
        padding: 12px 16px; flex-wrap: wrap; font-weight: 600; }
    .dt-tools input[type=search] { width: 210px; font-weight: 400; }
    .dt-tools select { width: auto; }
    .dt-btns { padding: 0 16px 12px; display: flex; gap: 6px; }
    .dt-btn { background: var(--surface-2); border: 1px solid var(--line); border-radius: 3px; padding: 5px 14px;
        font-size: 12px; color: var(--ink); cursor: pointer; text-decoration: none; display: inline-block; }
    .dt-btn:hover { background: var(--line); }
    .pct { background: #e7f6ec; color: #15803d; font-weight: 700; padding: 3px 8px; border-radius: 3px; font-size: 12px; }
    .msg-cell { min-width: 220px; max-width: 320px; font-size: 12px; overflow-wrap: anywhere; }
    .tot-row td { background: var(--surface-2); color: var(--ink); font-weight: 700; border-top: 2px solid var(--line); }
    .name-link { color: var(--brand); font-weight: 600; text-decoration: none; }
    @media print { .sidebar, .topbar, .dt-tools, .dt-btns, .panel .body form, .show-records { display: none !important; } }
</style>
<script>
    function zxTableFilter(input) {
        const q = input.value.toLowerCase();
        const table = input.closest('.panel').querySelector('table');
        table.querySelectorAll('tr').forEach((tr, i) => {
            if (i === 0 || tr.classList.contains('tot-row')) return;
            tr.style.display = tr.textContent.toLowerCase().includes(q) ? '' : 'none';
        });
    }

    function zxTableCopy(btn) {
        const rows = [...btn.closest('.panel').querySelectorAll('tr')]
            .filter(tr => tr.style.display !== 'none')
            .map(tr => [...tr.children].map(c => c.innerText.trim()).join('\t'));
        zxCopy(rows.join('\n'))
            .then(() => { btn.textContent = 'Copied'; setTimeout(() => btn.textContent = 'Copy', 1200); });
    }
</script>
