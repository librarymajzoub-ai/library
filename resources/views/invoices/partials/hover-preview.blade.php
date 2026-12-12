<aside id="invoiceHoverPreview" class="invoice-hover-preview" role="tooltip" hidden>
    <div class="invoice-preview-loading"><span class="spinner-border spinner-border-sm"></span> Loading invoice...</div>
</aside>

<style>
.invoice-hover-link{cursor:pointer;text-decoration-thickness:1px;text-underline-offset:3px}
.invoice-hover-preview,.app-main>.invoice-hover-preview{position:fixed!important;z-index:2200;left:0;top:0;width:min(430px,calc(100vw - 24px));max-height:min(520px,calc(100vh - 24px));box-sizing:border-box;overflow:auto;background:#fff;color:#111827;border:1px solid #9ca3af;border-radius:8px;box-shadow:0 18px 45px rgba(15,23,42,.24);padding:16px;pointer-events:auto}
.invoice-hover-preview[hidden]{display:none!important}.invoice-preview-loading{display:flex;align-items:center;gap:9px;color:#4b5563;padding:18px 4px}
.invoice-preview-head{display:flex;align-items:flex-start;justify-content:space-between;gap:14px;padding-bottom:11px;border-bottom:1px solid #e5e7eb}.invoice-preview-head div{display:flex;flex-direction:column}.invoice-preview-head span{font-size:.68rem;text-transform:uppercase;color:#0369a1;font-weight:800}.invoice-preview-head strong{font-size:1.15rem}.invoice-preview-head time{font:600 .75rem ui-monospace,monospace;color:#4b5563}
.invoice-preview-party{padding:10px 0;color:#374151;font-size:.82rem;font-weight:700}.invoice-preview-party span{color:#9ca3af;margin:0 5px}
.invoice-preview-items{border-top:1px solid #e5e7eb;max-height:260px;overflow:auto}.invoice-preview-item{display:grid;grid-template-columns:minmax(0,1fr) auto auto;gap:12px;align-items:center;padding:10px 0;border-bottom:1px solid #e5e7eb;font-size:.78rem}.invoice-preview-item div{min-width:0}.invoice-preview-item div strong{display:block;overflow-wrap:anywhere}.invoice-preview-item small{display:block;color:#6b7280;margin-top:2px}.invoice-preview-item>span{color:#4b5563;white-space:nowrap}.invoice-preview-item>b{font-variant-numeric:tabular-nums;white-space:nowrap}
.invoice-preview-totals{display:grid;grid-template-columns:repeat(3,1fr);gap:8px;padding-top:12px}.invoice-preview-totals span{display:flex;flex-direction:column;color:#6b7280;font-size:.68rem;text-transform:uppercase}.invoice-preview-totals strong{color:#111827;font-size:.78rem;margin-top:3px;text-transform:none}
.invoice-preview-actions{display:flex;justify-content:flex-end;margin-top:14px;padding-top:12px;border-top:1px solid #e5e7eb}.invoice-preview-edit{display:inline-flex;align-items:center;gap:7px;border-radius:6px;background:#430716;color:#fff!important;padding:8px 12px;font-size:.78rem;font-weight:700;text-decoration:none!important}.invoice-preview-edit:hover,.invoice-preview-edit:focus{background:#6b1026;color:#fff!important}
@media(max-width:600px),(hover:none){.invoice-hover-preview{display:none!important}}
</style>

<script>
document.addEventListener('DOMContentLoaded', function () {
    if (!window.matchMedia('(hover: hover) and (pointer: fine)').matches) return;
    const panel = document.getElementById('invoiceHoverPreview');
    const cache = new Map();
    let showTimer = null;
    let hideTimer = null;
    let activeLink = null;

    function cancelShow() { if (showTimer) { window.clearTimeout(showTimer); showTimer = null; } }
    function cancelHide() { if (hideTimer) { window.clearTimeout(hideTimer); hideTimer = null; } }
    function hideSoon() { cancelHide(); hideTimer = window.setTimeout(() => { panel.hidden = true; activeLink = null; }, 220); }
    function position(link) {
        const rect = link.getBoundingClientRect();
        const gap = 10;
        panel.style.visibility = 'hidden';
        panel.hidden = false;
        const panelRect = panel.getBoundingClientRect();
        let left = rect.right + gap;
        if (left + panelRect.width > window.innerWidth - 12) left = rect.left - panelRect.width - gap;
        left = Math.max(12, Math.min(left, window.innerWidth - panelRect.width - 12));
        let top = rect.top - 18;
        top = Math.max(12, Math.min(top, window.innerHeight - panelRect.height - 12));
        panel.style.left = left + 'px';
        panel.style.top = top + 'px';
        panel.style.visibility = '';
    }
    async function show(link) {
        const url = link.dataset.previewUrl;
        if (!url) return;
        activeLink = link;
        cancelHide();
        panel.innerHTML = '<div class="invoice-preview-loading"><span class="spinner-border spinner-border-sm"></span> Loading invoice...</div>';
        position(link);
        try {
            if (!cache.has(url)) {
                const previewUrl = new URL(url, window.location.href);
                previewUrl.searchParams.set('back', window.location.href);
                const response = await fetch(previewUrl, { headers: { Accept: 'text/html' } });
                if (!response.ok) throw new Error('Unable to load invoice');
                cache.set(url, await response.text());
            }
            if (activeLink !== link) return;
            panel.innerHTML = cache.get(url);
            position(link);
        } catch (error) {
            if (activeLink === link) panel.innerHTML = '<div class="invoice-preview-loading">Invoice preview is unavailable.</div>';
        }
    }
    document.addEventListener('mouseover', function (event) {
        const link = event.target.closest('.invoice-hover-link[data-preview-url]');
        if (!link || link.contains(event.relatedTarget)) return;
        cancelShow();
        cancelHide();
        showTimer = window.setTimeout(() => { showTimer = null; show(link); }, 180);
    });
    document.addEventListener('mouseout', function (event) {
        const link = event.target.closest('.invoice-hover-link[data-preview-url]');
        if (!link || link.contains(event.relatedTarget)) return;
        cancelShow();
        hideSoon();
    });
    document.addEventListener('focusin', event => { const link = event.target.closest('.invoice-hover-link[data-preview-url]'); if (link) show(link); });
    document.addEventListener('focusout', event => { if (event.target.closest('.invoice-hover-link[data-preview-url]')) hideSoon(); });
    panel.addEventListener('mouseenter', cancelHide);
    panel.addEventListener('mouseleave', hideSoon);
    window.addEventListener('scroll', () => { if (activeLink && !panel.hidden) position(activeLink); }, true);
    window.addEventListener('resize', () => { if (activeLink && !panel.hidden) position(activeLink); });
});
</script>
