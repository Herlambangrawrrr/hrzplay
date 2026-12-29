(() => {
    const form = document.querySelector('.panel form');
    if (!form) return;

    const reveals = form.querySelectorAll('.reveal');
    function setVisible(button, input, visible) {
        input.type = visible ? 'text' : 'password';
        button.setAttribute('aria-pressed', String(visible));
        button.setAttribute('aria-label', button.dataset.label.replace('Tampilkan', visible ? 'Sembunyikan' : 'Tampilkan'));
    }

    reveals.forEach(button => {
        const input = document.getElementById(button.getAttribute('aria-controls'));
        if (!input) return;
        button.dataset.label = button.getAttribute('aria-label');
        button.hidden = false;
        button.addEventListener('click', () => setVisible(button, input, input.type === 'password'));
    });

    const password = form.elements.namedItem('password');
    const confirm = form.elements.namedItem('password_confirmation');
    if (password && confirm) {
        const check = () => confirm.setCustomValidity(confirm.value && confirm.value !== password.value
            ? 'Kedua kata sandi belum sama.' : '');
        [password, confirm].forEach(input => input.addEventListener('input', check));
    }

    const submit = form.querySelector('button[type="submit"]');
    const label = submit.textContent;
    let timeout;
    function idle() {
        clearTimeout(timeout);
        submit.disabled = false;
        submit.textContent = label;
        form.removeAttribute('aria-busy');
    }

    form.addEventListener('submit', event => {
        if (event.defaultPrevented) return;
        if (submit.disabled) {
            event.preventDefault();
            return;
        }
        submit.disabled = true;
        submit.textContent = submit.dataset.wait;
        form.setAttribute('aria-busy', 'true');
        timeout = setTimeout(idle, 15000);
    });

    window.addEventListener('pageshow', () => {
        idle();
        reveals.forEach(button => {
            const input = document.getElementById(button.getAttribute('aria-controls'));
            if (input) setVisible(button, input, false);
        });
    });

    const target = document.querySelector('.notice[role="alert"], input[aria-invalid="true"], .notice[role="status"]');
    if (target) target.focus();
})();
