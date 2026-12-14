document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('[data-cover-input]').forEach(function (input) {
        input.addEventListener('change', function () {
            var preview = document.querySelector('[data-cover-preview]');
            var file = input.files && input.files[0];
            if (!preview || !file) {
                return;
            }
            var reader = new FileReader();
            reader.onload = function (ev) {
                if (ev.target && typeof ev.target.result === 'string') {
                    preview.src = ev.target.result;
                }
            };
            reader.readAsDataURL(file);
        });
    });
    document.querySelectorAll('[data-edit-trigger]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var modal = document.getElementById(btn.getAttribute('data-edit-target') || '');
            if (!modal) {
                return;
            }
            var form = modal.querySelector('form');
            if (form) {
                form.action = btn.getAttribute('data-action') || '';
            }
            var fields = ['name', 'code', 'description'];
            fields.forEach(function (key) {
                var el = modal.querySelector('[name="' + key + '"]');
                if (el) {
                    el.value = btn.getAttribute('data-' + key) || '';
                }
            });
        });
    });
});
