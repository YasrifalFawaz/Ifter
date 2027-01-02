import './modules.js';
import './supervision.js';

document.querySelectorAll('.if-sheet').forEach((sheet) => {
    const hint = document.createElement('p');
    hint.className = 'if-scroll-note';
    hint.textContent = 'Geser tabel ke samping untuk melihat kolom lainnya.';
    sheet.before(hint);
    const observer = new ResizeObserver(() => {
        const scrollable = sheet.scrollWidth > sheet.clientWidth;
        hint.hidden = !scrollable;
        sheet.tabIndex = scrollable ? 0 : -1;
    });
    observer.observe(sheet);
    observer.observe(sheet.querySelector('table'));
});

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

        sidebar.classList.toggle('is-open', open);
        sidebarBackdrop.hidden = !open;
        document.querySelector('.if-work').inert = open;
        sidebarOpeners.forEach(button => button.setAttribute('aria-expanded', String(open)));
        if (open) {
            sidebar.setAttribute('role', 'dialog');
            sidebar.setAttribute('aria-modal', 'true');
            sidebarClosers[0].focus();
        } else {
            sidebar.removeAttribute('role');
            sidebar.removeAttribute('aria-modal');
            sidebarOpeners[0].focus();
        }
    };

    sidebarOpeners.forEach((btn) => btn.addEventListener('click', () => setSidebarOpen(true)));
    sidebarClosers.forEach((btn) => btn.addEventListener('click', () => setSidebarOpen(false)));
    if (sidebarBackdrop) {
        sidebarBackdrop.addEventListener('click', () => setSidebarOpen(false));
        window.matchMedia('(min-width: 1024px)').addEventListener('change', () => {
            if (sidebar.classList.contains('is-open')) setSidebarOpen(false);
        });
        sidebar.addEventListener('keydown', event => {
            if (!sidebar.classList.contains('is-open')) return;
            if (event.key === 'Escape') setSidebarOpen(false);
            if (event.key !== 'Tab') return;
            const controls = sidebar.querySelectorAll('a,button');
            const first = controls[0];
            const last = controls[controls.length - 1];
            if (event.shiftKey && document.activeElement === first) {
                event.preventDefault();
                last.focus();
            } else if (!event.shiftKey && document.activeElement === last) {
                event.preventDefault();
                first.focus();
            }
        });
    }
});
