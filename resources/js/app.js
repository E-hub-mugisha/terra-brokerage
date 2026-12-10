import './bootstrap';
import 'bootstrap/dist/css/bootstrap.min.css';
import 'bootstrap-icons/font/bootstrap-icons.css';
import '../css/app.css';
import '../css/modules.css';
import * as bootstrap from 'bootstrap';
import Chart from 'chart.js/auto';
import { initModules } from './modules';

window.bootstrap = bootstrap;
window.Chart = Chart;

Chart.defaults.font.family = "'DM Sans', sans-serif";
Chart.defaults.font.size = 12;
Chart.defaults.color = '#6B7294';
Chart.defaults.borderColor = '#EEF0F5';
Chart.defaults.plugins.legend.labels.boxWidth = 10;
Chart.defaults.plugins.legend.labels.usePointStyle = true;
Chart.defaults.plugins.tooltip.backgroundColor = '#111A45';
Chart.defaults.plugins.tooltip.padding = 10;
Chart.defaults.plugins.tooltip.cornerRadius = 8;
Chart.defaults.plugins.tooltip.titleFont = { weight: '600' };
Chart.defaults.elements.point.radius = 0;
Chart.defaults.elements.point.hoverRadius = 5;
Chart.defaults.scale.grid.drawTicks = false;
const compact = new Intl.NumberFormat('en', { notation: 'compact', maximumFractionDigits: 1 });
Chart.defaults.scales.linear.ticks.callback = (v) => compact.format(v);
Chart.defaults.scales.linear.ticks.padding = 8;

document.addEventListener('DOMContentLoaded', () => {
    // Tooltips
    document.querySelectorAll('[data-bs-toggle="tooltip"]').forEach((el) => new bootstrap.Tooltip(el));

    // Sidebar toggle on mobile (button + backdrop), Escape closes it
    document.querySelectorAll('[data-sidebar-toggle]').forEach((btn) =>
        btn.addEventListener('click', () => document.body.classList.toggle('sidebar-open'))
    );
    document.addEventListener('keydown', (e) => { if (e.key === 'Escape') document.body.classList.remove('sidebar-open'); });

    // Public nav: add shadow once the page scrolls
    const nav = document.querySelector('[data-scroll-shadow]');
    if (nav) {
        const onScroll = () => nav.classList.toggle('is-scrolled', window.scrollY > 8);
        onScroll();
        window.addEventListener('scroll', onScroll, { passive: true });
    }

    // Property gallery thumbnails
    document.querySelectorAll('[data-gallery-thumb]').forEach((thumb) =>
        thumb.addEventListener('click', () => {
            const main = document.querySelector(thumb.dataset.galleryThumb);
            if (main) main.src = thumb.src;
            document.querySelectorAll('[data-gallery-thumb]').forEach((t) => t.classList.toggle('active', t === thumb));
        })
    );

    // Confirm destructive actions
    document.querySelectorAll('form[data-confirm]').forEach((form) =>
        form.addEventListener('submit', (e) => {
            if (!confirm(form.dataset.confirm)) e.preventDefault();
        })
    );

    // Render charts declared in markup: <canvas data-chart='{"type":"line","data":{...}}'>
    document.querySelectorAll('canvas[data-chart]').forEach((canvas) => {
        const cfg = JSON.parse(canvas.dataset.chart);
        cfg.options = Object.assign({ responsive: true, maintainAspectRatio: false }, cfg.options || {});
        new Chart(canvas, cfg);
    });

    // Image preview for file inputs
    document.querySelectorAll('input[type=file][data-preview]').forEach((input) =>
        input.addEventListener('change', () => {
            const target = document.querySelector(input.dataset.preview);
            if (!target) return;
            target.innerHTML = '';
            [...input.files].forEach((f) => {
                const img = document.createElement('img');
                img.src = URL.createObjectURL(f);
                img.className = 'rounded me-2 mb-2';
                img.style.cssText = 'width:90px;height:70px;object-fit:cover';
                target.appendChild(img);
            });
        })
    );

    initAutofill();
    initModules();
});

/*
 * Picking a record in a <select data-autofill> fills the related fields of the same form.
 * Each <option> carries data-fill='{"field_name": "value", ...}' (field names as in name="").
 * A field is only overwritten while it is empty or still holds the value autofill put there,
 * (or the value the page loaded with), so anything typed by hand is kept. Choosing an option
 * without data-fill clears the fields that autofill had filled.
 */
function loadedValue(el) {
    if (el.tagName === 'SELECT') {
        const opt = [...el.options].find((o) => o.defaultSelected) || el.options[0];
        return opt ? opt.value : '';
    }
    return el.defaultValue;
}

function initAutofill() {
    document.querySelectorAll('select[data-autofill]').forEach((select) => {
        const form = select.form;
        if (!form) return;
        const filled = new Map(); // field element -> value autofill put there

        const setValue = (el, value) => {
            if (el.type === 'checkbox' || el.type === 'radio') {
                el.checked = el.value === String(value);
            } else {
                el.value = value;
            }
            el.dispatchEvent(new Event('change', { bubbles: true }));
        };

        const apply = (initial) => {
            const data = JSON.parse(select.selectedOptions[0]?.dataset.fill || 'null');

            if (!data) {
                if (initial) return;
                filled.forEach((value, el) => {
                    if (el.value === value) setValue(el, el.tagName === 'SELECT' ? (el.options[0]?.value ?? '') : '');
                });
                filled.clear();
                return;
            }

            Object.entries(data).forEach(([name, value]) => {
                const el = form.elements.namedItem(name);
                if (!el || el instanceof RadioNodeList) return;
                const v = value === null || value === undefined ? '' : String(value);
                // On page load keep what the server rendered (e.g. old input after a validation error).
                if (initial) { if (el.value === v) filled.set(el, v); return; }
                const untouched = el.value === '' || filled.get(el) === el.value || el.value === loadedValue(el);
                if (!untouched) return;
                if (el.tagName === 'SELECT' && v !== '' && ![...el.options].some((o) => o.value === v)) return;
                setValue(el, v);
                filled.set(el, v);
            });
        };

        select.addEventListener('change', () => apply(false));
        apply(true);
    });
}
