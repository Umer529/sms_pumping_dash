<style>
    .pn-tools { display: flex; justify-content: space-between; align-items: center; gap: 12px; flex-wrap: wrap;
        padding: 14px 20px; border-bottom: 1px solid var(--line); }
    .pn-tools form { display: flex; gap: 10px; align-items: center; flex-wrap: wrap; }
    .pn-tools input, .pn-tools select { border: 1px solid var(--line); border-radius: 8px; padding: 8px 12px;
        background: var(--surface); color: var(--ink); font-family: inherit; font-size: 13px; }
    .pn-tools label { font-size: 13px; color: var(--ink-2); font-weight: 600; }
    .pn-foot { display: flex; justify-content: space-between; align-items: center; padding: 14px 20px;
        color: var(--ink-3); font-size: 13px; }
    .pn-two { display: grid; grid-template-columns: 1fr 1fr; gap: 22px; align-items: start; }
    @media (max-width: 1100px) { .pn-two { grid-template-columns: 1fr; } }
    .pn-mono { font-family: var(--mono); }
    .pn-filters { display: grid; grid-template-columns: repeat(4, 1fr) auto; gap: 14px; align-items: end; }
    .pn-filters .fld label { display: block; font-size: 11px; letter-spacing: .1em; text-transform: uppercase;
        color: var(--ink-3); font-weight: 600; margin-bottom: 8px; }
    @media (max-width: 960px) { .pn-filters { grid-template-columns: 1fr 1fr; } }
</style>
