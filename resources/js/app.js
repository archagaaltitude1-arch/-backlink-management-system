function initSidebar() {
    const sidebar = document.getElementById('app-sidebar');
    const backdrop = document.getElementById('sidebar-backdrop');
    const toggle = document.getElementById('sidebar-toggle');
    const closeButton = document.getElementById('sidebar-close');

    if (!sidebar || !backdrop || !toggle) {
        return;
    }

    const breakpoint = Number(sidebar.dataset.sidebarBreakpoint || 1024);
    const isMobile = () => window.matchMedia(`(max-width: ${breakpoint - 1}px)`).matches;
    const previousBodyOverflow = document.body.style.overflow;

    const setOpen = (open, returnFocus = false) => {
        sidebar.classList.toggle('-translate-x-full', !open);
        backdrop.classList.toggle('hidden', !open);
        const mobileOpen = open && isMobile();
        toggle.setAttribute('aria-expanded', mobileOpen ? 'true' : 'false');
        sidebar.inert = isMobile() && !open;
        document.body.style.overflow = mobileOpen ? 'hidden' : previousBodyOverflow;

        if (returnFocus && isMobile()) {
            toggle.focus();
        }
    };

    toggle.addEventListener('click', () => {
        setOpen(sidebar.classList.contains('-translate-x-full'));
    });

    closeButton?.addEventListener('click', () => setOpen(false, true));
    backdrop.addEventListener('click', () => setOpen(false, true));

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && isMobile() && !sidebar.classList.contains('-translate-x-full')) {
            setOpen(false, true);
        }
    });

    window.addEventListener('resize', () => {
        if (!isMobile()) {
            setOpen(false);
        }
    });

    sidebar.querySelectorAll('a').forEach((link) => {
        link.addEventListener('click', () => {
            if (isMobile()) {
                setOpen(false, true);
            }
        });
    });

    setOpen(false);
}

function initPasswordToggle() {
    const button = document.getElementById('toggle-password');
    const input = document.getElementById('password');

    if (!button || !input) {
        return;
    }

    button.addEventListener('click', () => {
        const showing = input.type === 'text';
        input.type = showing ? 'password' : 'text';
        button.textContent = showing ? 'Show' : 'Hide';
        button.setAttribute('aria-label', showing ? 'Show password' : 'Hide password');
    });
}

function boot() {
    initSidebar();
    initPasswordToggle();
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', boot);
} else {
    boot();
}
