/* دُكّان — storefront interactions (vanilla JS, no libraries) */
(() => {
    const $ = (s, r = document) => r.querySelector(s);
    const $$ = (s, r = document) => [...r.querySelectorAll(s)];
    const base = document.body.dataset.base || '/';
    const csrf = $('meta[name="csrf-token"]')?.content || '';
    const link = (p) => base.replace(/\/?$/, '/') + p;

    /* ---------- Toasts ---------- */
    const stack = $('.toast-stack');
    const autoHide = (el, ms = 3200) => setTimeout(() => { el.classList.add('hide'); setTimeout(() => el.remove(), 300); }, ms);
    $$('.toast', stack || document).forEach((t) => autoHide(t));
    const toast = (message, type = 'success') => {
        if (!stack) return;
        const el = document.createElement('div');
        el.className = `toast toast-${type}`;
        el.textContent = message;
        stack.appendChild(el);
        autoHide(el);
    };

    const bump = (el) => { el.classList.remove('bump'); void el.offsetWidth; el.classList.add('bump'); };
    const setCount = (sel, n) => $$(sel).forEach((b) => { b.textContent = n; b.hidden = n < 1; bump(b); });

    /* ---------- Header: scrolled state, search, mobile menu ---------- */
    const header = $('[data-header]');
    const onScroll = () => header?.classList.toggle('scrolled', scrollY > 8);
    addEventListener('scroll', onScroll, { passive: true }); onScroll();

    const searchPanel = $('[data-search-panel]');
    $$('[data-search-toggle]').forEach((b) => b.addEventListener('click', () => {
        searchPanel.hidden = !searchPanel.hidden;
        $$('[data-search-toggle]').forEach((x) => x.setAttribute('aria-expanded', String(!searchPanel.hidden)));
        if (!searchPanel.hidden) $('input', searchPanel).focus();
    }));

    const mnav = $('[data-mobile-nav]');
    $('[data-menu-toggle]')?.addEventListener('click', (e) => {
        const open = mnav.classList.toggle('open');
        e.currentTarget.setAttribute('aria-expanded', String(open));
        document.body.style.overflow = open ? 'hidden' : '';
    });

    /* ---------- Overlay helpers (drawer + modal) ---------- */
    const overlay = $('[data-overlay]');
    const drawer = $('[data-drawer]');
    const modal = $('[data-modal]');
    let lastFocus = null;
    const lock = (on) => { document.body.style.overflow = on ? 'hidden' : ''; overlay?.classList.toggle('show', on); };

    const closeAll = () => {
        drawer?.classList.remove('open'); drawer?.setAttribute('aria-hidden', 'true');
        modal?.classList.remove('open');
        lock(false);
        lastFocus?.focus?.();
    };
    overlay?.addEventListener('click', closeAll);
    addEventListener('keydown', (e) => { if (e.key === 'Escape') closeAll(); });
    $('[data-drawer-close]')?.addEventListener('click', closeAll);
    $('[data-modal-close]')?.addEventListener('click', closeAll);
    modal?.addEventListener('click', (e) => { if (e.target === modal) closeAll(); });

    /* ---------- AJAX ---------- */
    const post = async (form, extra = {}) => {
        const data = new FormData(form);
        Object.entries(extra).forEach(([k, v]) => data.set(k, v));
        const res = await fetch(form.getAttribute('action'), {
            method: 'POST', body: data, credentials: 'same-origin',
            headers: { 'X-Requested-With': 'fetch', 'X-CSRF-Token': csrf },
        });
        if (!res.ok) throw new Error('Request failed');
        return res.json();
    };

    /* ---------- Cart drawer ---------- */
    const drawerContent = $('[data-drawer-content]');
    const loadDrawer = async () => {
        const res = await fetch(link('cart-drawer.php'), { credentials: 'same-origin' });
        drawerContent.innerHTML = await res.text();
        const n = +($('[data-count]', drawerContent)?.dataset.count || 0);
        $('[data-drawer-count]').textContent = n ? `(${n})` : '';
    };
    const openDrawer = async () => {
        if (!drawer) return;
        lastFocus = document.activeElement;
        modal?.classList.remove('open');
        await loadDrawer();
        drawer.classList.add('open'); drawer.setAttribute('aria-hidden', 'false');
        lock(true);
        drawer.focus();
    };
    $('[data-cart-open]')?.addEventListener('click', (e) => {
        if (document.body.dataset.page === 'cart') return; // on the cart page just follow the link
        e.preventDefault();
        openDrawer().catch(() => (location.href = e.currentTarget.href));
    });

    // quantity change / remove inside the drawer
    let qtyTimer;
    drawerContent?.addEventListener('change', (e) => {
        const form = e.target.closest('[data-drawer-qty]');
        if (!form) return;
        clearTimeout(qtyTimer);
        qtyTimer = setTimeout(async () => {
            try { const r = await post(form); setCount('[data-cart-count]', r.count); await loadDrawer(); } catch { form.submit(); }
        }, 300);
    });
    drawerContent?.addEventListener('submit', async (e) => {
        const form = e.target.closest('[data-drawer-remove]');
        if (!form) return;
        e.preventDefault();
        try { const r = await post(form); setCount('[data-cart-count]', r.count); await loadDrawer(); } catch { form.submit(); }
    });

    /* ---------- Quantity +/- (delegated, works for loaded fragments too) ---------- */
    document.addEventListener('click', (e) => {
        const btn = e.target.closest('[data-qty] [data-step]');
        if (!btn) return;
        const input = $('input[type=number]', btn.closest('[data-qty]'));
        const min = +input.min || 1, max = +input.max || 99;
        const next = Math.min(max, Math.max(min, (+input.value || 1) + +btn.dataset.step));
        if (next !== +input.value) { input.value = next; input.dispatchEvent(new Event('change', { bubbles: true })); }
    });

    /* ---------- Add to cart (delegated) ---------- */
    document.addEventListener('submit', async (e) => {
        const form = e.target.closest('.add-to-cart-form');
        if (!form || e.submitter?.name === 'buy_now') return;
        e.preventDefault();
        const btn = e.submitter || $('[type=submit]', form);
        const html = btn.innerHTML;
        btn.disabled = true;
        btn.textContent = 'جاري الإضافة…';
        try {
            const r = await post(form);
            setCount('[data-cart-count]', r.count);
            if (r.ok) { btn.innerHTML = html; await openDrawer(); }
            else { toast(r.message, 'error'); btn.innerHTML = html; }
        } catch {
            form.submit();
        } finally {
            btn.disabled = false;
        }
    });

    /* ---------- Quick view ---------- */
    document.addEventListener('click', async (e) => {
        const btn = e.target.closest('[data-quick-view]');
        if (!btn || !modal) return;
        lastFocus = btn;
        const box = $('[data-modal-content]', modal);
        box.innerHTML = '<div class="qv-loading">جاري التحميل…</div>';
        modal.classList.add('open'); lock(true);
        try {
            const res = await fetch(link('quick-view.php?id=' + encodeURIComponent(btn.dataset.quickView)), { credentials: 'same-origin' });
            box.innerHTML = await res.text();
            $('[data-modal-close]', modal).focus();
        } catch { box.innerHTML = '<div class="qv-loading">تعذّر التحميل، حاول مجدداً.</div>'; }
    });

    /* ---------- Wishlist (stored in the browser) ---------- */
    const WKEY = 'dukkan_wishlist';
    const getWish = () => { try { return JSON.parse(localStorage.getItem(WKEY)) || []; } catch { return []; } };
    const paintWish = () => {
        const list = getWish();
        $$('[data-wish]').forEach((b) => {
            const on = list.includes(+b.dataset.wish);
            b.classList.toggle('is-active', on);
            b.setAttribute('aria-pressed', String(on));
        });
        const badge = $('[data-wish-count]');
        if (badge) { badge.textContent = list.length; badge.hidden = list.length < 1; }
        const wl = $('[data-wishlist-link]');
        if (wl) wl.href = link('products.php?wishlist=' + (list.join(',') || '0'));
    };
    document.addEventListener('click', (e) => {
        const b = e.target.closest('[data-wish]');
        if (!b) return;
        const id = +b.dataset.wish;
        let list = getWish();
        const adding = !list.includes(id);
        list = adding ? [...list, id] : list.filter((x) => x !== id);
        localStorage.setItem(WKEY, JSON.stringify(list));
        paintWish();
        bump($('[data-wish-count]'));
        toast(adding ? 'أُضيف إلى المفضلة' : 'أُزيل من المفضلة');
    });
    paintWish();

    /* ---------- Copy buttons ---------- */
    document.addEventListener('click', async (e) => {
        const b = e.target.closest('[data-copy]');
        if (!b) return;
        try { await navigator.clipboard.writeText(b.dataset.copy); toast('تم النسخ: ' + b.dataset.copy); } catch {}
    });

    /* ---------- Newsletter (demo) ---------- */
    $('[data-newsletter]')?.addEventListener('submit', (e) => {
        e.preventDefault();
        e.target.reset();
        toast('شكراً لاشتراكك! ستصلك عروضنا أولاً.');
    });

    /* ---------- Prevent double submit ---------- */
    $$('form [data-loading-text]').forEach((btn) => btn.form.addEventListener('submit', () => {
        btn.disabled = true; btn.textContent = btn.dataset.loadingText;
    }));

    /* ---------- Reveal on scroll ---------- */
    const reveals = $$('.reveal');
    if ('IntersectionObserver' in window) {
        const io = new IntersectionObserver((entries) => entries.forEach((en) => {
            if (en.isIntersecting) { en.target.classList.add('in'); io.unobserve(en.target); }
        }), { rootMargin: '0px 0px -8% 0px', threshold: 0.08 });
        reveals.forEach((el) => io.observe(el));
    } else reveals.forEach((el) => el.classList.add('in'));

    // expose for page scripts
    window.dukkan = { toast, post, openDrawer, setCount, $, $$ };
})();
