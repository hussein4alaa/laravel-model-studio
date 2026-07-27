<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="csrf-token" content="{{ csrf_token() }}">
<title>Model Studio</title>
<style>
:root {
    --bg: #0e1117; --panel: #161b24; --panel-2: #1c2330; --border: #2a3444;
    --text: #dbe2ee; --muted: #8b98ac; --accent: #2ecc8f; --accent-2: #4f8cff;
    --red: #ff5c74; --yellow: #ffb020; --purple: #c084fc;
}
* { box-sizing: border-box; margin: 0; padding: 0; }
html, body { height: 100%; }
body { font: 13px/1.5 ui-sans-serif, system-ui, -apple-system, "Segoe UI", sans-serif; background: var(--bg); color: var(--text); overflow: hidden; }

#topbar { position: fixed; inset: 0 0 auto 0; height: 52px; display: flex; align-items: center; gap: 10px; padding: 0 14px; background: color-mix(in srgb, var(--panel) 88%, transparent); border-bottom: 1px solid var(--border); backdrop-filter: blur(8px); z-index: 40; }
#topbar .logo { font-weight: 700; font-size: 14px; display: flex; align-items: center; gap: 8px; }
#topbar .logo .dot { width: 10px; height: 10px; border-radius: 3px; background: linear-gradient(135deg, var(--accent), var(--accent-2)); }
#topbar .logo small { color: var(--muted); font-weight: 500; }
.spacer { flex: 1; }
.btn { display: inline-flex; align-items: center; gap: 6px; background: var(--panel-2); color: var(--text); border: 1px solid var(--border); border-radius: 8px; padding: 7px 12px; cursor: pointer; font: inherit; white-space: nowrap; }
.btn:hover { border-color: #3b4a61; background: #222b3b; }
.btn.primary { background: var(--accent); border-color: var(--accent); color: #06281a; font-weight: 700; }
.btn.primary:hover { filter: brightness(1.08); }
.btn:disabled { opacity: .5; cursor: default; }
.btn .badge { background: rgba(255,255,255,.14); border-radius: 10px; padding: 0 7px; font-size: 11px; }

#layout { position: fixed; inset: 52px 0 0 0; display: flex; }

/* ---------- sidebar ---------- */
#sidebar { width: 320px; flex: none; border-right: 1px solid var(--border); background: #10151e; display: flex; flex-direction: column; }
#search { margin: 12px; background: var(--panel-2); border: 1px solid var(--border); color: var(--text); border-radius: 8px; padding: 8px 10px; outline: none; }
#search:focus { border-color: var(--accent-2); }
#stats { display: flex; gap: 6px; padding: 0 12px 10px; flex-wrap: wrap; }
.stat { font-size: 11px; font-weight: 700; border-radius: 12px; padding: 3px 9px; border: 1px solid var(--border); color: var(--muted); }
.stat.missing { color: var(--yellow); border-color: #5a4310; }
.stat.drift { color: var(--red); border-color: #5c2530; }
.stat.synced { color: var(--accent); border-color: #1c4a38; }
.stat.pivot { color: var(--purple); border-color: #45305c; }
#tables { flex: 1; overflow: auto; padding-bottom: 20px; }
.group-title { padding: 12px 14px 5px; color: var(--muted); font-size: 10.5px; font-weight: 700; text-transform: uppercase; letter-spacing: .8px; }
.trow { display: flex; align-items: center; gap: 8px; padding: 7px 14px; cursor: pointer; border-left: 2px solid transparent; }
.trow:hover { background: #182031; }
.trow.active { background: #1b2536; border-left-color: var(--accent-2); }
.trow .st { width: 8px; height: 8px; border-radius: 50%; flex: none; }
.st.missing { background: var(--yellow); }
.st.drift { background: var(--red); }
.st.synced { background: var(--accent); }
.st.pivot { background: var(--purple); }
.trow .tname { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
.trow .cols { margin-left: auto; color: var(--muted); font-size: 11px; flex: none; }

/* ---------- main ---------- */
#main { flex: 1; overflow: auto; padding: 22px 26px 60px; }
#empty { color: var(--muted); text-align: center; margin-top: 18vh; }
#empty h2 { color: var(--text); font-size: 17px; margin-bottom: 8px; }
.head { display: flex; align-items: center; gap: 12px; margin-bottom: 4px; flex-wrap: wrap; }
.head h1 { font-size: 20px; }
.chip { font-size: 11px; font-weight: 700; border-radius: 12px; padding: 3px 10px; }
.chip.missing { background: #3a2e08; color: var(--yellow); }
.chip.drift { background: #43141f; color: var(--red); }
.chip.synced { background: #0d3626; color: var(--accent); }
.chip.pivot { background: #2e1d45; color: var(--purple); }
.sub { color: var(--muted); font-size: 12.5px; margin-bottom: 18px; }
.sub code { color: #9fb9ea; font-family: ui-monospace, Menlo, monospace; font-size: 12px; }
.section { margin-bottom: 20px; }
.section h3 { font-size: 12px; text-transform: uppercase; letter-spacing: .6px; color: var(--muted); margin-bottom: 8px; }
pre.code { position: relative; background: #0b0e14; border: 1px solid var(--border); border-radius: 10px; padding: 14px; overflow: auto; font: 12px/1.55 ui-monospace, "SF Mono", Menlo, monospace; color: #cfe0ff; white-space: pre; }
.copy { position: absolute; top: 8px; right: 8px; background: var(--panel-2); border: 1px solid var(--border); color: var(--muted); border-radius: 6px; padding: 3px 9px; font-size: 11px; cursor: pointer; }
.copy:hover { color: var(--text); }
.pillrow { display: flex; gap: 6px; flex-wrap: wrap; }
.pill { font-family: ui-monospace, Menlo, monospace; font-size: 11.5px; background: var(--panel-2); border: 1px solid var(--border); border-radius: 7px; padding: 3px 9px; }
.pill.bad { border-color: #5c2530; color: var(--red); }
.note { background: #14202f; border: 1px solid #24405c; border-radius: 10px; padding: 12px 14px; color: #9fc0e8; font-size: 12.5px; margin-bottom: 18px; }
.actions { display: flex; gap: 8px; margin: 14px 0 22px; }

/* ---------- modal & toasts ---------- */
.overlay { position: fixed; inset: 0; background: rgba(5,8,14,.66); display: none; align-items: flex-start; justify-content: center; padding: 60px 16px; overflow: auto; z-index: 60; }
.overlay.open { display: flex; }
.modal { width: 560px; max-width: 100%; background: var(--panel); border: 1px solid var(--border); border-radius: 14px; box-shadow: 0 24px 64px rgba(0,0,0,.6); }
.modal-head { display: flex; align-items: center; padding: 14px 18px; border-bottom: 1px solid var(--border); font-weight: 700; }
.modal-head .x { margin-left: auto; background: none; border: none; color: var(--muted); cursor: pointer; font-size: 14px; }
.modal-body { padding: 16px 18px; max-height: 56vh; overflow: auto; }
.modal-foot { display: flex; gap: 8px; justify-content: flex-end; padding: 13px 18px; border-top: 1px solid var(--border); }
.chk { display: inline-flex; align-items: center; gap: 6px; color: var(--muted); font-size: 12px; cursor: pointer; }
input[type=checkbox] { accent-color: var(--accent); }
#toasts { position: fixed; left: 50%; bottom: 22px; transform: translateX(-50%); display: flex; flex-direction: column; gap: 8px; z-index: 90; }
.toast { background: var(--panel-2); border: 1px solid var(--border); border-left: 3px solid var(--accent-2); border-radius: 9px; padding: 10px 16px; box-shadow: 0 10px 30px rgba(0,0,0,.5); animation: pop .18s ease; max-width: 560px; }
.toast.ok { border-left-color: var(--accent); }
.toast.err { border-left-color: var(--red); }
@keyframes pop { from { transform: translateY(8px); opacity: 0; } }
#loading { position: fixed; inset: 52px 0 0 0; display: flex; align-items: center; justify-content: center; gap: 10px; color: var(--muted); z-index: 20; background: var(--bg); }
.spin { width: 16px; height: 16px; border: 2px solid var(--border); border-top-color: var(--accent); border-radius: 50%; animation: spin .8s linear infinite; }
@keyframes spin { to { transform: rotate(360deg); } }
</style>
</head>
<body>

<div id="topbar">
    <div class="logo"><span class="dot"></span> Model Studio <small>· schema → Eloquent</small></div>
    <span class="spacer"></span>
    <button class="btn" id="btn-refresh">⟳ Refresh</button>
    <button class="btn primary" id="btn-genall">⚡ Generate all missing <span class="badge" id="missing-count">0</span></button>
</div>

<div id="layout">
    <div id="sidebar">
        <input id="search" type="text" placeholder="Filter tables…">
        <div id="stats"></div>
        <div id="tables"></div>
    </div>
    <div id="main">
        <div id="empty">
            <h2>Pick a table</h2>
            <p>Missing models can be generated, existing models get a drift report.</p>
        </div>
        <div id="detail" style="display:none"></div>
    </div>
</div>

<div id="loading"><div class="spin"></div> Parsing migrations &amp; scanning models…</div>

<div class="overlay" id="genall-overlay">
    <div class="modal">
        <div class="modal-head">Generate all missing models<button class="x" data-close="genall-overlay">✕</button></div>
        <div class="modal-body">
            <p style="color:var(--muted); margin-bottom:10px">These model files will be created in <code id="genall-path"></code>:</p>
            <div class="pillrow" id="genall-list"></div>
            <label class="chk" style="margin-top:14px"><input type="checkbox" id="genall-pivots"> include pivot tables</label>
        </div>
        <div class="modal-foot">
            <button class="btn" data-close="genall-overlay">Cancel</button>
            <button class="btn primary" id="genall-run">Create files</button>
        </div>
    </div>
</div>

<div id="toasts"></div>

<script>
'use strict';

const BASE = window.location.pathname.replace(/\/+$/, '');
const CSRF = document.querySelector('meta[name=csrf-token]').content;
const state = { tables: [], selected: null, filter: '', meta: {} };
const $ = (sel) => document.querySelector(sel);
const esc = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
const STATUS_LABEL = { missing: 'no model', drift: 'drift', synced: 'synced', pivot: 'pivot table' };

async function api(method, path, body) {
    const res = await fetch(BASE + path, {
        method,
        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': CSRF },
        body: body ? JSON.stringify(body) : undefined,
    });
    let data = null;
    try { data = await res.json(); } catch (e) {}
    if (!res.ok) throw new Error(data?.message || `Request failed (${res.status})`);
    return data;
}

async function load(keepSelection = false) {
    $('#loading').style.display = 'flex';
    try {
        const data = await api('GET', '/api/state');
        state.tables = data.tables;
        state.meta = { modelsPath: data.modelsPath, namespace: data.namespace };
        if (!keepSelection) state.selected = null;
        renderSidebar();
        if (state.selected) selectTable(state.selected, true);
        if (data.warnings?.length) toast(`${data.warnings.length} migration file(s) could not be fully parsed.`, 'err');
    } catch (e) {
        toast(e.message, 'err');
    } finally {
        $('#loading').style.display = 'none';
    }
}

function renderSidebar() {
    const groups = { drift: [], missing: [], pivot: [], synced: [] };
    for (const t of state.tables) {
        if (state.filter && !t.table.toLowerCase().includes(state.filter)) continue;
        (groups[t.status] ??= []).push(t);
    }

    const counts = { missing: 0, drift: 0, synced: 0, pivot: 0 };
    state.tables.forEach((t) => counts[t.status]++);
    $('#stats').innerHTML = Object.entries(counts)
        .map(([k, v]) => `<span class="stat ${k}">${v} ${STATUS_LABEL[k] ?? k}</span>`).join('');
    $('#missing-count').textContent = counts.missing;

    const titles = { drift: 'Drift — model out of sync', missing: 'Missing models', pivot: 'Pivot tables', synced: 'Synced' };
    let html = '';
    for (const [key, list] of Object.entries(groups)) {
        if (!list.length) continue;
        html += `<div class="group-title">${titles[key]}</div>`;
        html += list.map((t) => `
            <div class="trow ${state.selected === t.table ? 'active' : ''}" data-table="${esc(t.table)}" role="button" tabindex="0" aria-label="Open ${esc(t.table)}">
                <span class="st ${t.status}"></span>
                <span class="tname">${esc(t.table)}</span>
                <span class="cols">${t.columns} cols</span>
            </div>`).join('');
    }
    $('#tables').innerHTML = html || '<div class="group-title">No tables match.</div>';
    document.querySelectorAll('.trow').forEach((row) => {
        row.addEventListener('click', () => selectTable(row.dataset.table));
        row.addEventListener('keydown', (e) => { if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); selectTable(row.dataset.table); } });
    });
}

async function selectTable(name, silent = false) {
    state.selected = name;
    if (!silent) renderSidebar();
    const entry = state.tables.find((t) => t.table === name);
    if (!entry) return;

    $('#empty').style.display = 'none';
    const detail = $('#detail');
    detail.style.display = '';
    detail.innerHTML = `
        <div class="head"><h1>${esc(entry.table)}</h1><span class="chip ${entry.status}">${STATUS_LABEL[entry.status]}</span></div>
        <div class="sub">${entry.class ? `model: <code>${esc(entry.class)}</code>` : `suggested: <code>${esc(entry.suggestedClass)}</code>`}</div>
        <div id="detail-body">Loading preview…</div>`;

    let sections = '';

    if (entry.status === 'pivot') {
        sections += `<div class="note">This looks like a <b>pivot table</b> (two foreign keys, no payload columns). It usually doesn't need a model — both related models get a <code>belongsToMany</code> instead. You can still generate a model for it if you want one.</div>`;
    }

    if (entry.drift && !entry.drift.clean) {
        const d = entry.drift;
        if (d.missingFillable.length) {
            sections += section('Missing from $fillable',
                `<pre class="code">${esc(d.missingFillable.map((c) => `'${c}',`).join('\n'))}<button class="copy">copy</button></pre>`);
        }
        if (d.staleFillable.length) {
            sections += section('In $fillable but no longer in schema',
                `<div class="pillrow">${d.staleFillable.map((c) => `<span class="pill bad">${esc(c)}</span>`).join('')}</div>`);
        }
        if (Object.keys(d.missingCasts).length) {
            sections += section('Suggested casts',
                `<pre class="code">${esc(Object.entries(d.missingCasts).map(([c, v]) => `'${c}' => '${v}',`).join('\n'))}<button class="copy">copy</button></pre>`);
        }
        if (d.missingRelations.length) {
            sections += section('Missing relations',
                d.missingRelations.map((r) => `<pre class="code">${esc(r.code)}<button class="copy">copy</button></pre>`).join(''));
        }
    } else if (entry.status === 'synced') {
        sections += `<div class="note">✓ Model matches the schema — fillable, casts, and inferred relations are all present.</div>`;
    }

    // generated / reference model preview
    try {
        const res = await api('POST', '/api/models', { table: name, write: false });
        const canWrite = entry.status === 'missing' || entry.status === 'pivot';
        const label = canWrite ? 'Generated model' : 'Reference — what Model Studio would generate';
        sections += section(label, `<pre class="code">${esc(res.code)}<button class="copy">copy</button></pre>`);
        if (canWrite) {
            sections = `<div class="actions"><button class="btn primary" id="btn-write">＋ Create ${esc(res.filename)}</button></div>` + sections;
        }
    } catch (e) {
        sections += `<div class="note">${esc(e.message)}</div>`;
    }

    $('#detail-body').innerHTML = sections;
    document.querySelectorAll('.copy').forEach((btn) => btn.addEventListener('click', () => {
        navigator.clipboard.writeText(btn.parentElement.textContent.replace(/copy$/, '').trim());
        btn.textContent = 'copied ✓';
        setTimeout(() => btn.textContent = 'copy', 1500);
    }));
    $('#btn-write')?.addEventListener('click', async () => {
        try {
            const res = await api('POST', '/api/models', { table: name, write: true });
            toast(`Created ${res.file}`, 'ok');
            await load(true);
        } catch (e) { toast(e.message, 'err'); }
    });
}

function section(title, body) {
    return `<div class="section"><h3>${esc(title)}</h3>${body}</div>`;
}

$('#btn-genall').addEventListener('click', () => {
    const missing = state.tables.filter((t) => t.status === 'missing');
    const pivots = state.tables.filter((t) => t.status === 'pivot');
    if (!missing.length && !pivots.length) { toast('Nothing to generate — every table has a model.', 'ok'); return; }
    $('#genall-path').textContent = state.meta.modelsPath;
    $('#genall-list').innerHTML = missing.map((t) => `<span class="pill">${esc(t.table)}</span>`).join('')
        + pivots.map((t) => `<span class="pill" style="opacity:.55">${esc(t.table)} (pivot)</span>`).join('');
    $('#genall-overlay').classList.add('open');
});

$('#genall-run').addEventListener('click', async () => {
    const btn = $('#genall-run');
    btn.disabled = true;
    try {
        const res = await api('POST', '/api/models/all', { includePivots: $('#genall-pivots').checked });
        $('#genall-overlay').classList.remove('open');
        toast(`Created ${res.written.length} model(s)${res.skipped ? `, skipped ${res.skipped}` : ''}.`, 'ok');
        await load(true);
    } catch (e) {
        toast(e.message, 'err');
    } finally {
        btn.disabled = false;
    }
});

$('#btn-refresh').addEventListener('click', () => load(true));
$('#search').addEventListener('input', (e) => { state.filter = e.target.value.trim().toLowerCase(); renderSidebar(); });
document.querySelectorAll('[data-close]').forEach((btn) =>
    btn.addEventListener('click', () => document.getElementById(btn.dataset.close).classList.remove('open')));
document.querySelectorAll('.overlay').forEach((ov) =>
    ov.addEventListener('mousedown', (e) => { if (e.target === ov) ov.classList.remove('open'); }));

function toast(msg, kind = '') {
    const el = document.createElement('div');
    el.className = 'toast ' + kind;
    el.textContent = msg;
    $('#toasts').appendChild(el);
    setTimeout(() => el.remove(), 4500);
}

load();
</script>
</body>
</html>
