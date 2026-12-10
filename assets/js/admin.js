/* دُكّان — admin interactions (vanilla JS) */
(() => {
    const $ = (s, r = document) => r.querySelector(s);
    const $$ = (s, r = document) => [...r.querySelectorAll(s)];

    // Toasts fade out
    $$('.toast').forEach((t) => setTimeout(() => { t.classList.add('hide'); setTimeout(() => t.remove(), 300); }, 3500));

    // Mobile sidebar
    const side = $('#sidebar');
    $('[data-menu]')?.addEventListener('click', () => side.classList.toggle('open'));
    document.addEventListener('click', (e) => {
        if (side?.classList.contains('open') && !e.target.closest('#sidebar, [data-menu]')) side.classList.remove('open');
    });

    // Clickable table rows (links inside rows still work normally)
    $$('[data-href]').forEach((row) => row.addEventListener('click', (e) => {
        if (e.target.closest('a, button, input, form')) return;
        location.href = row.dataset.href;
    }));

    // Styled confirm dialog for destructive forms
    const dlg = $('#confirmDialog');
    $$('form[data-confirm]').forEach((f) => f.addEventListener('submit', (e) => {
        if (f.dataset.confirmed) return;
        e.preventDefault();
        if (!dlg?.showModal) { if (window.confirm(f.dataset.confirm)) { f.dataset.confirmed = 1; f.submit(); } return; }
        $('[data-confirm-text]', dlg).textContent = f.dataset.confirm;
        dlg.showModal();
        dlg.addEventListener('close', function once() {
            dlg.removeEventListener('close', once);
            if (dlg.returnValue === 'ok') { f.dataset.confirmed = 1; f.submit(); }
        });
    }));

    // Auto-submit selects
    $$('[data-autosubmit]').forEach((s) => s.addEventListener('change', () => s.form.submit()));

    // Image preview for uploads and image URL fields
    $$('[data-preview-input]').forEach((input) => {
        const img = $(input.dataset.previewInput);
        input.addEventListener('change', () => { if (input.files?.[0]) img.src = URL.createObjectURL(input.files[0]); });
    });
    $$('[data-preview-url]').forEach((input) => {
        const img = $(input.dataset.previewUrl);
        const apply = () => {
            const v = input.value.trim();
            if (/^https:\/\//i.test(v)) img.src = v.includes('images.unsplash.com') && !v.includes('?') ? v + '?auto=format&fit=crop&w=600&q=70' : v;
        };
        input.addEventListener('change', apply);
    });

    // Auto slug preview
    const name = $('[data-slug-source]'), slug = $('[data-slug-target]');
    if (name && slug) name.addEventListener('input', () => {
        if (slug.dataset.touched) return;
        slug.placeholder = name.value.trim().toLowerCase().replace(/[^\p{L}\p{N}]+/gu, '-').replace(/^-|-$/g, '') || 'يُنشأ تلقائياً من الاسم';
    });
    slug?.addEventListener('input', () => (slug.dataset.touched = 1));

    // Print
    $$('[data-print]').forEach((b) => b.addEventListener('click', () => window.print()));
})();
