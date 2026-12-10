        </div>
    </div>
</div>
<script src="<?= url('assets/js/app.js') ?>" defer></script>
<script>
document.querySelectorAll('form[data-confirm]').forEach(f => f.addEventListener('submit', e => {
    if (!confirm(f.dataset.confirm)) e.preventDefault();
}));
</script>
</body>
</html>
