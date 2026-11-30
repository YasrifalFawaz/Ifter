document.addEventListener('DOMContentLoaded', () => {
    const toggleButtons = document.querySelectorAll('[data-password-toggle]');

    toggleButtons.forEach((button) => {
        button.addEventListener('click', () => {
            const targetId = button.getAttribute('data-password-toggle');
            const input = targetId ? document.getElementById(targetId) : null;

            if (!input) {
                return;
            }

            const isHidden = input.type === 'password';
            input.type = isHidden ? 'text' : 'password';
            button.setAttribute('aria-pressed', String(isHidden));
            button.setAttribute('aria-label', isHidden ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi');

            const eyeOpen = button.querySelector('[data-eye-open]');
            const eyeClosed = button.querySelector('[data-eye-closed]');

            if (eyeOpen && eyeClosed) {
                eyeOpen.classList.toggle('hidden', isHidden);
                eyeClosed.classList.toggle('hidden', !isHidden);
            }
        });
    });

    const loginForm = document.querySelector('[data-login-form]');

    if (loginForm) {
        loginForm.addEventListener('submit', () => {
            const submitButton = loginForm.querySelector('[data-submit-button]');
            const submitText = loginForm.querySelector('[data-submit-text]');

            if (submitButton && submitText) {
                submitButton.disabled = true;
                submitButton.classList.add('opacity-75', 'cursor-wait');
                submitText.textContent = 'Memproses...';
            }
        });
    }

    const sidebar = document.querySelector('[data-sidebar]');
    const sidebarBackdrop = document.querySelector('[data-sidebar-backdrop]');
    const sidebarOpeners = document.querySelectorAll('[data-sidebar-open]');
    const sidebarClosers = document.querySelectorAll('[data-sidebar-close]');

    const setSidebarOpen = (open) => {
        if (!sidebar || !sidebarBackdrop) {
            return;
        }

        sidebar.classList.toggle('-translate-x-full', !open);
        sidebarBackdrop.classList.toggle('hidden', !open);
    };

    sidebarOpeners.forEach((btn) => btn.addEventListener('click', () => setSidebarOpen(true)));
    sidebarClosers.forEach((btn) => btn.addEventListener('click', () => setSidebarOpen(false)));
    if (sidebarBackdrop) {
        sidebarBackdrop.addEventListener('click', () => setSidebarOpen(false));
    }
});
