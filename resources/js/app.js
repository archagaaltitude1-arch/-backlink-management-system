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
        const mobile = isMobile();

        if (! mobile) {
            sidebar.classList.remove('-translate-x-full');
            backdrop.classList.add('hidden');
            toggle.setAttribute('aria-expanded', 'false');
            sidebar.inert = false;
            document.body.style.overflow = previousBodyOverflow;

            return;
        }

        sidebar.classList.toggle('-translate-x-full', ! open);
        backdrop.classList.toggle('hidden', ! open);
        toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
        sidebar.inert = ! open;
        document.body.style.overflow = open ? 'hidden' : previousBodyOverflow;

        if (returnFocus) {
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
        if (! isMobile()) {
            setOpen(true);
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
