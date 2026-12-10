/* دُكّان — store interactions (vanilla JS, no libraries) */
(() => {
    const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';

    /* ---------- Toasts ---------- */
    const stack = document.querySelector('.toast-stack');
    const autoHide = (el) => setTimeout(() => { el.classList.add('hide'); setTimeout(() => el.remove(), 300); }, 3200);
    stack?.querySelectorAll('.toast').forEach(autoHide);
    const toast = (message, type = 'success') => {
        if (!stack) return;
        const el = document.createElement('div');
        el.className = `toast toast-${type}`;
        el.textContent = message;
        stack.appendChild(el);
        autoHide(el);
    };

    /* ---------- Cart badge ---------- */
    const updateBadge = (count) => {
        document.querySelectorAll('[data-cart-count]').forEach((b) => {
            b.textContent = count;
            b.hidden = count < 1;
            b.classList.remove('bump'); void b.offsetWidth; b.classList.add('bump');
        });
    };

    /* ---------- AJAX helper (falls back to normal form submit on failure) ---------- */
    const send = async (form, extra = {}) => {
        const data = new FormData(form);
        Object.entries(extra).forEach(([k, v]) => data.set(k, v));
        const res = await fetch(form.action, {
            method: 'POST',
            body: data,
            headers: { 'X-Requested-With': 'fetch', 'X-CSRF-Token': csrf },
            credentials: 'same-origin',
        });
        if (!res.ok) throw new Error('Request failed');
        return res.json();
    };

    /* ---------- Quantity +/- buttons ---------- */
    document.querySelectorAll('[data-qty]').forEach((box) => {
        const input = box.querySelector('input');
        box.querySelectorAll('[data-step]').forEach((btn) => btn.addEventListener('click', () => {
            const min = +input.min || 1, max = +input.max || 99;
            const next = Math.min(max, Math.max(min, (+input.value || 1) + +btn.dataset.step));
            if (next !== +input.value) {
                input.value = next;
                input.dispatchEvent(new Event('change', { bubbles: true }));
            }
        }));
    });

    /* ---------- Add to cart without reload ---------- */
    document.querySelectorAll('.add-to-cart-form').forEach((form) => {
        form.addEventListener('submit', async (e) => {
            if (e.submitter?.name === 'buy_now') return; // let "Buy now" go straight to checkout
            e.preventDefault();
            const btn = e.submitter || form.querySelector('[type=submit]');
            const label = btn.textContent;
            btn.classList.add('is-loading');
            btn.textContent = 'جاري الإضافة...';
            try {
                const r = await send(form);
                toast(r.message, r.ok ? 'success' : 'error');
                updateBadge(r.count);
                if (r.ok) { btn.textContent = '✓ تمت الإضافة'; setTimeout(() => (btn.textContent = label), 1400); }
                else btn.textContent = label;
            } catch {
                form.submit();
            } finally {
                btn.classList.remove('is-loading');
            }
        });
    });

    /* ---------- Cart page: live update quantities and totals ---------- */
    const cart = document.querySelector('[data-cart]');
    if (cart) {
        const set = (sel, html) => { const el = cart.querySelector(sel); if (el) el.innerHTML = html; };
        const refreshTotals = (r) => {
            updateBadge(r.count);
            set('[data-subtotal]', r.subtotal);
            set('[data-shipping]', r.shipping);
            set('[data-total]', r.total);
            set('[data-free-text]', r.free_left ? `أضف <strong>${r.free_left}</strong> للحصول على شحن مجاني` : '🎉 طلبك مؤهل للشحن المجاني');
            const bar = cart.querySelector('[data-free-bar]');
            if (bar) bar.style.width = r.free_progress + '%';
            if (r.count === 0) location.reload();
        };

        cart.querySelectorAll('.cart-qty-form').forEach((form) => {
            let timer;
            form.querySelector('input[name=qty]').addEventListener('change', () => {
                clearTimeout(timer);
                timer = setTimeout(async () => {
                    try {
                        const r = await send(form);
                        form.closest('.cart-item').querySelector('[data-line]').textContent = r.line;
                        form.querySelector('input[name=qty]').value = r.qty;
                        refreshTotals(r);
                    } catch { form.submit(); }
                }, 300);
            });
            form.addEventListener('submit', (e) => e.preventDefault());
        });

        cart.querySelectorAll('.cart-remove-form').forEach((form) => {
            form.addEventListener('submit', async (e) => {
                e.preventDefault();
                const row = form.closest('.cart-item');
                try {
                    const r = await send(form);
                    row.classList.add('removing');
                    setTimeout(() => row.remove(), 300);
                    toast(r.message);
                    refreshTotals(r);
                } catch { form.submit(); }
            });
        });
    }

    /* ---------- Prevent double submit on checkout ---------- */
    document.querySelectorAll('form [data-loading-text]').forEach((btn) => {
        btn.form.addEventListener('submit', () => {
            btn.classList.add('is-loading');
            btn.textContent = btn.dataset.loadingText;
        });
    });

    /* ---------- Copy order number ---------- */
    document.querySelectorAll('[data-copy]').forEach((btn) => btn.addEventListener('click', async () => {
        try { await navigator.clipboard.writeText(btn.dataset.copy); btn.textContent = '✓ تم النسخ'; } catch {}
    }));
})();
