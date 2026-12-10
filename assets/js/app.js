document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('[data-confirm]').forEach(function (el) {
        el.addEventListener('submit', function (event) {
            const message = el.getAttribute('data-confirm') || 'Apakah Anda yakin ingin melanjutkan tindakan ini?';
            if (!window.confirm(message)) {
                event.preventDefault();
            }
        });
    });

    document.querySelectorAll('[data-matrix-toggle]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const checkAll = btn.getAttribute('data-matrix-toggle') === 'all';
            document.querySelectorAll('.matrix-checkbox').forEach(function (cb) {
                if (!cb.disabled) {
                    cb.checked = checkAll;
                }
            });
        });
    });
});
