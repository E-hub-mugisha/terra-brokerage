// Behaviour for platform modules: ⌘K palette, CRM board drag & drop, messaging,
// mortgage calculator and copy-to-clipboard. Each initialiser is a no-op when its markup is absent.

const csrf = () => document.querySelector('meta[name="csrf-token"]')?.content ?? '';
const esc = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));

function toast(message, tone = 'success') {
    let host = document.getElementById('toastHost');
    if (!host) {
        host = document.createElement('div');
        host.id = 'toastHost';
        host.className = 'toast-container position-fixed bottom-0 end-0 p-3';
        host.style.zIndex = 2100;
        document.body.appendChild(host);
    }
    const el = document.createElement('div');
    el.className = `toast align-items-center text-bg-${tone} border-0`;
    el.setAttribute('role', 'status');
    el.innerHTML = `<div class="d-flex"><div class="toast-body">${esc(message)}</div><button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Close"></button></div>`;
    host.appendChild(el);
    const t = new window.bootstrap.Toast(el, { delay: 2600 });
    el.addEventListener('hidden.bs.toast', () => el.remove());
    t.show();
}

/* ---------------- ⌘K command palette ---------------- */
function initCommandPalette() {
    const root = document.getElementById('cmdk');
    if (!root) return;
    const input = root.querySelector('input');
    const results = root.querySelector('.cmdk-results');
    const nav = JSON.parse(document.getElementById('cmdk-nav')?.textContent || '[]');
    let items = [];
    let active = 0;
    let timer;
    let controller;

    const highlight = (text, q) => {
        const safe = esc(text);
        if (!q) return safe;
        const i = text.toLowerCase().indexOf(q.toLowerCase());
        return i < 0 ? safe : esc(text.slice(0, i)) + '<mark class="hl">' + esc(text.slice(i, i + q.length)) + '</mark>' + esc(text.slice(i + q.length));
    };

    const render = (groups, q) => {
        items = [];
        if (!groups.length) {
            results.innerHTML = `<div class="cmdk-empty">${q ? `No results for “${esc(q)}”` : 'Type to search'}</div>`;
            return;
        }
        results.innerHTML = groups.map((g) => `<div class="cmdk-group">${esc(g.label)}</div>` + g.items.map((it) => {
            const idx = items.push(it) - 1;
            return `<a href="${esc(it.url)}" class="cmdk-item" role="option" data-idx="${idx}">
                <span class="ci-ico"><i class="bi bi-${esc(it.icon)}"></i></span>
                <span class="min-w-0"><span class="ci-title">${highlight(it.title, q)}</span><span class="ci-meta">${esc(it.meta || '')}</span></span>
                <i class="bi bi-arrow-return-left ci-go"></i></a>`;
        }).join('')).join('');
        setActive(0);
    };

    const setActive = (i) => {
        const els = results.querySelectorAll('.cmdk-item');
        if (!els.length) return;
        active = (i + els.length) % els.length;
        els.forEach((el, n) => el.classList.toggle('active', n === active));
        els[active].scrollIntoView({ block: 'nearest' });
    };

    const navMatches = (q) => nav.filter((n) => !q || n.title.toLowerCase().includes(q.toLowerCase())).slice(0, q ? 5 : 8);

    const search = (q) => {
        clearTimeout(timer);
        const pages = navMatches(q);
        const base = pages.length ? [{ label: q ? 'Pages' : 'Jump to', items: pages }] : [];
        if (q.length < 2) return render(base, q);
        render(base.length ? base : [], q);
        timer = setTimeout(async () => {
            controller?.abort();
            controller = new AbortController();
            try {
                const res = await fetch(`${root.dataset.searchUrl}?q=${encodeURIComponent(q)}`, { headers: { Accept: 'application/json' }, signal: controller.signal });
                const data = await res.json();
                if (input.value.trim() === q) render([...data.groups, ...base], q);
            } catch (e) { /* aborted or offline */ }
        }, 180);
    };

    const open = () => {
        root.hidden = false;
        document.body.style.overflow = 'hidden';
        input.value = '';
        search('');
        setTimeout(() => input.focus(), 10);
    };
    const close = () => { root.hidden = true; document.body.style.overflow = ''; };

    document.querySelectorAll('[data-cmdk-open]').forEach((b) => b.addEventListener('click', open));
    root.querySelectorAll('[data-cmdk-close]').forEach((b) => b.addEventListener('click', close));
    document.addEventListener('keydown', (e) => {
        if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k') { e.preventDefault(); root.hidden ? open() : close(); }
        else if (e.key === '/' && root.hidden && !/input|textarea|select/i.test(document.activeElement?.tagName)) { e.preventDefault(); open(); }
        else if (!root.hidden) {
            if (e.key === 'Escape') close();
            if (e.key === 'ArrowDown') { e.preventDefault(); setActive(active + 1); }
            if (e.key === 'ArrowUp') { e.preventDefault(); setActive(active - 1); }
            if (e.key === 'Enter' && items[active]) { e.preventDefault(); window.location = items[active].url; }
        }
    });
    input.addEventListener('input', () => search(input.value.trim()));
    results.addEventListener('mousemove', (e) => {
        const el = e.target.closest('.cmdk-item');
        if (el) setActive(Number(el.dataset.idx));
    });
}

/* ---------------- CRM board drag & drop ---------------- */
function initKanban() {
    const board = document.querySelector('[data-kanban]');
    if (!board) return;
    let dragged = null;
    let origin = null;

    const recount = () => board.querySelectorAll('.kanban-col').forEach((col) => {
        col.querySelector('[data-count]').textContent = col.querySelectorAll('.kanban-card').length;
    });

    const move = async (card, stage, fromZone) => {
        card.classList.add('saving');
        try {
            const res = await fetch(board.dataset.moveUrl.replace('__ID__', card.dataset.id), {
                method: 'PATCH',
                headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': csrf() },
                body: JSON.stringify({ status: stage }),
            });
            if (!res.ok) throw new Error();
            toast(`Moved to ${stage.charAt(0).toUpperCase() + stage.slice(1)}`);
        } catch (e) {
            fromZone.prepend(card);
            toast('Could not move lead. Please try again.', 'danger');
        } finally {
            card.classList.remove('saving');
            recount();
        }
    };

    board.addEventListener('dragstart', (e) => {
        const card = e.target.closest('.kanban-card');
        if (!card) return;
        dragged = card;
        origin = card.parentElement;
        card.classList.add('dragging');
        e.dataTransfer.effectAllowed = 'move';
        e.dataTransfer.setData('text/plain', card.dataset.id);
    });
    board.addEventListener('dragend', () => {
        dragged?.classList.remove('dragging');
        board.querySelectorAll('.drag-over').forEach((z) => z.classList.remove('drag-over'));
        dragged = null;
    });
    board.querySelectorAll('[data-dropzone]').forEach((zone) => {
        zone.addEventListener('dragover', (e) => {
            if (!dragged) return;
            e.preventDefault();
            zone.classList.add('drag-over');
            const after = [...zone.querySelectorAll('.kanban-card:not(.dragging)')].find((c) => e.clientY < c.getBoundingClientRect().top + c.offsetHeight / 2);
            after ? zone.insertBefore(dragged, after) : zone.insertBefore(dragged, zone.querySelector('.kanban-empty'));
        });
        zone.addEventListener('dragleave', (e) => { if (!zone.contains(e.relatedTarget)) zone.classList.remove('drag-over'); });
        zone.addEventListener('drop', (e) => {
            e.preventDefault();
            zone.classList.remove('drag-over');
            if (!dragged) return;
            const stage = zone.closest('.kanban-col').dataset.stage;
            const fromStage = origin.closest('.kanban-col').dataset.stage;
            if (stage !== fromStage) move(dragged, stage, origin);
            recount();
        });
    });

    // Keyboard: focus a card, press ← / → to move it between stages.
    board.addEventListener('keydown', (e) => {
        const card = e.target.closest('.kanban-card');
        if (!card || !['ArrowLeft', 'ArrowRight'].includes(e.key)) return;
        const cols = [...board.querySelectorAll('.kanban-col')];
        const from = card.closest('.kanban-col');
        const to = cols[cols.indexOf(from) + (e.key === 'ArrowRight' ? 1 : -1)];
        if (!to) return;
        e.preventDefault();
        const fromZone = card.parentElement;
        to.querySelector('[data-dropzone]').prepend(card);
        card.focus();
        move(card, to.dataset.stage, fromZone);
    });
}

/* ---------------- Messaging ---------------- */
function initChat() {
    const body = document.querySelector('[data-chat-scroll]');
    if (body) body.scrollTop = body.scrollHeight;

    document.querySelectorAll('textarea[data-autosize]').forEach((ta) => {
        const fit = () => { ta.style.height = 'auto'; ta.style.height = Math.min(ta.scrollHeight, 160) + 'px'; };
        ta.addEventListener('input', fit);
        fit();
        if (ta.hasAttribute('data-submit-on-enter')) {
            ta.addEventListener('keydown', (e) => {
                if (e.key === 'Enter' && !e.shiftKey && !e.isComposing) {
                    e.preventDefault();
                    if (ta.value.trim()) ta.form.requestSubmit();
                }
            });
            ta.focus();
        }
    });
}

/* ---------------- Mortgage calculator ---------------- */
function initMortgage() {
    document.querySelectorAll('[data-mortgage]').forEach((box) => {
        const price = Number(box.dataset.price) || 0;
        const fmt = new Intl.NumberFormat('en-RW', { maximumFractionDigits: 0 });
        const money = (v) => 'RWF ' + fmt.format(Math.round(v));
        const get = (k) => box.querySelector(`[data-in="${k}"]`);
        const out = (k, v) => { const el = box.querySelector(`[data-out="${k}"]`); if (el) el.textContent = v; };

        const calc = () => {
            const downPct = Number(get('down').value);
            const rate = Number(get('rate').value) / 100 / 12;
            const n = Number(get('years').value) * 12;
            const loan = price * (1 - downPct / 100);
            const monthly = rate > 0 ? loan * rate / (1 - Math.pow(1 + rate, -n)) : loan / n;
            out('downPct', downPct);
            out('downAmt', money(price * downPct / 100));
            out('loan', money(loan));
            out('monthly', money(monthly));
            out('interest', money(Math.max(0, monthly * n - loan)));
        };
        box.querySelectorAll('[data-in]').forEach((el) => el.addEventListener('input', calc));
        calc();
    });
}

/* ---------------- Copy to clipboard ---------------- */
function initCopy() {
    document.querySelectorAll('[data-copy]').forEach((btn) => btn.addEventListener('click', async () => {
        try {
            await navigator.clipboard.writeText(btn.dataset.copy);
            toast('Link copied to clipboard');
        } catch (e) {
            window.prompt('Copy this link:', btn.dataset.copy);
        }
    }));
}

export function initModules() {
    initCommandPalette();
    initKanban();
    initChat();
    initMortgage();
    initCopy();
}
