if (window.lucide) {
    window.lucide.createIcons();
}
function initRmpApp() {
    if (window.lucide) {
        window.lucide.createIcons();
    }
    document.querySelectorAll('[data-toggle-password]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var targetId = btn.getAttribute('data-toggle-password');
            var input = targetId ? document.getElementById(targetId) : null;
            if (!input) {
                return;
            }
            var isPassword = input.type === 'password';
            input.type = isPassword ? 'text' : 'password';
            btn.setAttribute('aria-pressed', isPassword ? 'true' : 'false');
        });
    });
    var confirmModalEl = document.getElementById('rmpConfirmModal');
    if (confirmModalEl && window.bootstrap) {
        var confirmMsg = document.getElementById('rmpConfirmMessage');
        var confirmBtn = document.getElementById('rmpConfirmSubmit');
        var activeForm = null;
        document.querySelectorAll('[data-confirm-message]').forEach(function (trigger) {
            trigger.addEventListener('click', function (ev) {
                var form = trigger.closest('form');
                if (!form) {
                    return;
                }
                ev.preventDefault();
                activeForm = form;
                if (confirmMsg) {
                    confirmMsg.textContent = trigger.getAttribute('data-confirm-message') || 'Lanjutkan tindakan ini?';
                }
                window.bootstrap.Modal.getOrCreateInstance(confirmModalEl).show();
            });
        });
        if (confirmBtn) {
            confirmBtn.addEventListener('click', function () {
                if (activeForm) {
                    activeForm.submit();
                }
            });
        }
    }
    document.querySelectorAll('[data-print-btn]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            window.print();
        });
    });
}
if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initRmpApp);
} else {
    initRmpApp();
}
