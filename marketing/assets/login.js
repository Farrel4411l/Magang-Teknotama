(function () {
    'use strict';

    function initLoginPage() {
        if (window.lucide && typeof window.lucide.createIcons === 'function') {
            window.lucide.createIcons();
        }
        document.addEventListener('click', function (e) {
            var btn = e.target && e.target.closest ? e.target.closest('[data-toggle-pw]') : null;
            if (!btn) {
                return;
            }
            var inp = document.getElementById(btn.getAttribute('data-toggle-pw'));
            if (!inp) {
                return;
            }
            var show = inp.type === 'password';
            inp.type = show ? 'text' : 'password';
            btn.textContent = show ? 'Tutup' : 'Lihat';
        });
        var fLink = document.getElementById('login-forgot-link');
        var uInp = document.getElementById('login-username');
        if (fLink && uInp) {
            fLink.addEventListener('click', function () {
                var val = (uInp.value || '').trim();
                if (val) {
                    fLink.href = './login.php?mode=forgot&username=' + encodeURIComponent(val);
                }
            });
        }
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initLoginPage);
    } else {
        initLoginPage();
    }
})();
