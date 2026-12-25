{{-- Enter har field par aglay field par le jata hai; aakhri field par Enter = Save --}}
<script>
(function () {
    document.querySelectorAll('form[data-enter-next]').forEach(function (form) {
        form.addEventListener('keydown', function (e) {
            if (e.key !== 'Enter') return;
            const el = e.target;
            if (!el.matches('input, select, textarea')) return;
            if (el.type === 'checkbox' || el.type === 'radio' || el.type === 'file') return;
            e.preventDefault();
            const fields = Array.from(form.querySelectorAll('input, select, textarea'))
                .filter(function (f) {
                    return !f.disabled && f.type !== 'hidden' && f.type !== 'checkbox' && f.type !== 'radio'
                        && f.offsetParent !== null;
                });
            const i = fields.indexOf(el);
            if (i >= 0 && i < fields.length - 1) {
                fields[i + 1].focus();
                if (fields[i + 1].select) fields[i + 1].select();
            } else {
                form.requestSubmit();
            }
        });
    });
})();
</script>
