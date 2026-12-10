</main>

<footer class="site-footer">
    <div class="container footer-grid">
        <div>
            <a href="<?= url() ?>" class="logo logo-light"><span class="logo-mark">د</span><span><?= e(config('app.name')) ?></span></a>
            <p><?= e(config('app.tagline')) ?>. منتجات أصلية، أسعار منافسة، وتوصيل سريع لباب بيتك.</p>
        </div>
        <div>
            <h4>روابط سريعة</h4>
            <ul>
                <li><a href="<?= url('products.php') ?>">كل المنتجات</a></li>
                <li><a href="<?= url('cart.php') ?>">سلة المشتريات</a></li>
                <li><a href="<?= url('track.php') ?>">تتبع طلبك</a></li>
            </ul>
        </div>
        <div>
            <h4>لماذا دُكّان؟</h4>
            <ul class="features-list">
                <li>✅ منتجات أصلية بضمان</li>
                <li>💵 الدفع عند الاستلام</li>
                <li>↩️ استرجاع خلال 7 أيام</li>
            </ul>
        </div>
        <div>
            <h4>تواصل معنا</h4>
            <ul>
                <li>📞 <span dir="ltr">+966 50 000 0000</span></li>
                <li>✉️ support@dukkan.demo</li>
            </ul>
        </div>
    </div>
    <div class="footer-bottom">
        <div class="container">© <?= date('Y') ?> <?= e(config('app.name')) ?> — مشروع تجريبي لمعرض الأعمال.</div>
    </div>
</footer>

<script src="<?= url('assets/js/app.js') ?>" defer></script>
</body>
</html>
