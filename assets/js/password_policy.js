document.addEventListener('DOMContentLoaded', function () {
    function attach(id, hintId) {
        var el = document.getElementById(id);
        var hint = document.getElementById(hintId);
        if (!el || !hint) return;
        el.addEventListener('input', function () {
            var v = el.value;
            var checks = [];
            checks.push(v.length >= 10);
            checks.push(/[a-z]/.test(v));
            checks.push(/[A-Z]/.test(v));
            checks.push(/[0-9]/.test(v));
            checks.push(/[^A-Za-z0-9]/.test(v));
            var ok = checks.filter(Boolean).length;
            hint.textContent = 'Password strength: ' + ok + '/5 checks passed';
        });
    }
    attach('new_password', 'passwordHint');
    attach('password', 'passwordHintCreate');
});
