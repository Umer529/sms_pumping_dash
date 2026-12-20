<style>
    .rep-filter { display: flex; gap: 10px; flex-wrap: wrap; align-items: center; }
    .rep-filter input, .rep-filter select { width: auto; min-width: 170px; }
    .show-records { display: flex; justify-content: flex-end; align-items: center; gap: 8px;
        padding: 12px 16px; border-bottom: 1px solid #e6ebf0; font-weight: 600; }
    .show-records select { width: auto; }
    .dt-tools { display: flex; justify-content: space-between; align-items: center; gap: 12px;
        padding: 12px 16px; flex-wrap: wrap; font-weight: 600; }
    .dt-tools input[type=search] { width: 210px; font-weight: 400; }
    .dt-tools select { width: auto; }
    .dt-btns { padding: 0 16px 12px; display: flex; gap: 6px; }
    .dt-btn { background: #f3f3f3; border: 1px solid #ccc; border-radius: 3px; padding: 5px 14px;
        font-size: 12px; color: #333; cursor: pointer; text-decoration: none; display: inline-block; }
    .dt-btn:hover { background: #e4e4e4; }
    .pct { background: #3f9c35; color: #fff; font-weight: 700; padding: 3px 8px; border-radius: 3px; font-size: 12px; }
    .msg-cell { max-width: 320px; font-size: 12px; word-break: break-word; }
    .tot-row td { background: #f7f9fb; font-weight: 700; border-top: 2px solid #d8e0e8; }
    .name-link { color: #2a7cc3; font-weight: 600; text-decoration: none; }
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
        navigator.clipboard.writeText(rows.join('\n'))
            .then(() => { btn.textContent = 'Copied'; setTimeout(() => btn.textContent = 'Copy', 1200); });
    }
</script>
