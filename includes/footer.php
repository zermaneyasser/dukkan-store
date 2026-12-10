</main>

<?php if (empty($hideNewsletter)): ?>
<section class="container" aria-label="النشرة البريدية">
    <div class="newsletter">
        <div>
            <span class="eyebrow">النشرة البريدية</span>
            <h2>عروض حصرية تصلك أولاً،<br>بدون إزعاج.</h2>
        </div>
        <form data-newsletter>
            <label for="nl-email" class="sr-only">بريدك الإلكتروني</label>
            <input id="nl-email" type="email" required placeholder="بريدك الإلكتروني" autocomplete="email">
            <button class="btn btn-dark" type="submit">اشترك</button>
        </form>
    </div>
</section>
<?php endif; ?>

<footer class="site-footer">
    <div class="container footer-grid">
        <div>
            <a href="<?= url() ?>" class="logo"><?= e(config('app.name')) ?><i></i></a>
            <p style="margin-top:14px"><?= e(config('app.tagline')) ?>. أجهزة أصلية بضمان الوكيل، تُشحن من مستودعنا خلال 24 ساعة.</p>
            <div class="socials">
                <a href="#" aria-label="إنستغرام"><?= icon('instagram', 18) ?></a>
                <a href="#" aria-label="إكس"><?= icon('x-logo', 16) ?></a>
                <a href="https://wa.me/<?= e(store_whatsapp()) ?>" target="_blank" rel="noopener" aria-label="واتساب"><?= icon('whatsapp', 18) ?></a>
            </div>
        </div>
        <div>
            <h4>المتجر</h4>
            <ul>
                <li><a href="<?= url('products.php') ?>">كل المنتجات</a></li>
                <?php foreach ($categoriesNav as $c): ?>
                    <li><a href="<?= url('products.php?category=' . urlencode($c['slug'])) ?>"><?= e($c['name']) ?></a></li>
                <?php endforeach; ?>
            </ul>
        </div>
        <div>
            <h4>المساعدة</h4>
            <ul>
                <li><a href="<?= url('track.php') ?>">تتبع طلبك</a></li>
                <li><a href="<?= url('cart.php') ?>">سلة المشتريات</a></li>
                <li><a href="#">الشحن والتوصيل</a></li>
                <li><a href="#">سياسة الاسترجاع</a></li>
            </ul>
        </div>
        <div>
            <h4>تواصل معنا</h4>
            <ul class="footer-contact">
                <li><?= icon('phone', 16) ?> <span class="ltr">+966 50 000 0000</span></li>
                <li><?= icon('mail', 16) ?> support@dukkan.demo</li>
                <li><?= icon('pin', 16) ?> الرياض، حي العليا</li>
                <li><?= icon('clock', 16) ?> يومياً 9 ص – 11 م</li>
            </ul>
        </div>
    </div>
    <div class="footer-word" aria-hidden="true"><?= e(config('app.name')) ?></div>
    <div class="footer-bottom">
        <div class="container">
            <span>© <?= date('Y') ?> <?= e(config('app.name')) ?>. جميع الحقوق محفوظة.</span>
            <div class="pay-badges" aria-label="طرق الدفع"><span>الدفع عند الاستلام</span><span>مدى</span><span>Visa</span><span>Apple Pay</span></div>
        </div>
    </div>
</footer>

<!-- Cart drawer -->
<div class="overlay" data-overlay></div>
<aside class="drawer" data-drawer aria-label="سلة المشتريات" aria-hidden="true" tabindex="-1">
    <div class="drawer-head">
        <h3>سلتك <span class="muted" data-drawer-count></span></h3>
        <button class="icon-btn" type="button" aria-label="إغلاق" data-drawer-close><?= icon('close', 20) ?></button>
    </div>
    <div class="drawer-content" data-drawer-content style="display:contents"></div>
</aside>

<!-- Quick view -->
<div class="modal" data-modal role="dialog" aria-modal="true" aria-label="عرض سريع">
    <div class="modal-box">
        <button class="icon-btn modal-close" type="button" aria-label="إغلاق" data-modal-close><?= icon('close', 20) ?></button>
        <div data-modal-content></div>
    </div>
</div>

<script src="<?= url('assets/js/app.js') ?>?v=2" defer></script>
</body>
</html>
