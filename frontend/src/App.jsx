import { useEffect, useLayoutEffect, useRef, useState } from 'react';
import { BrowserRouter, useLocation, useNavigate } from 'react-router-dom';
import { loadPage, submitForm } from './api';
import { BouncingDots } from './bouncing-dots';
import { setChatBubbleVisible } from './chatwoot';
import { PublicChrome } from './chrome';
import { screenFor } from './pages';

export default function App() {
    return (
        <BrowserRouter>
            <Shell />
        </BrowserRouter>
    );
}

function Shell() {
    const location = useLocation();
    const navigate = useNavigate();
    const [page, setPage] = useState(null);
    const [shownPath, setShownPath] = useState('');
    const [error, setError] = useState('');
    const [nonce, setNonce] = useState(0);
    const carried = useRef(null);
    const path = `${location.pathname}${location.search}`;

    useEffect(() => {
        if ('scrollRestoration' in window.history) {
            window.history.scrollRestoration = 'manual';
        }
    }, []);

    useEffect(() => {
        const hideChat = /^\/packages\/[^/]+\/websites(\/|$)/.test(location.pathname)
            || /^\/cart(\/checkout)?(\/|$)/.test(location.pathname)
            || /^\/orders\/[^/]+\/payment(\/|$)/.test(location.pathname)
            || /^\/orders\/payment(\/|$)/.test(location.pathname)
            || /\/(checkout|payment)(\/|$)/.test(location.pathname)
            || /^\/(login|register|forgot-password|reset-password)(\/|$)/.test(location.pathname);

        const applyChatVisibility = () => {
            window.chatwootSettings = window.chatwootSettings || {};
            window.chatwootSettings.hideMessageBubble = hideChat;
            setChatBubbleVisible(!hideChat);
        };

        window.addEventListener('chatwoot:ready', applyChatVisibility);
        applyChatVisibility();

        return () => window.removeEventListener('chatwoot:ready', applyChatVisibility);
    }, [location.pathname]);

    useLayoutEffect(() => {
        if (shownPath !== path) {
            return;
        }

        const id = decodeURIComponent(location.hash.replace(/^#/, ''));
        const target = id ? document.getElementById(id) : null;

        if (target) {
            target.scrollIntoView();

            return;
        }

        if (location.hash) {
            return;
        }

        window.scrollTo(0, 0);
    }, [shownPath, path, location.hash]);

    useEffect(() => {
        let active = true;
        setError('');
        loadPage(path).then((payload) => {
            if (!active) {
                return;
            }

            if (payload.redirect) {
                follow(payload, navigate);

                return;
            }

            const note = carried.current;
            if (note?.path === path) {
                payload = {
                    ...payload,
                    flash: { ...(payload.flash || {}), ...(note.flash || {}) },
                    errors: { ...(payload.errors || {}), ...(note.errors || {}) },
                };
            }
            carried.current = null;

            setPage(payload);
            setShownPath(path);
        }).catch((reason) => {
            if (active) {
                setError(reason.message || 'The page could not be loaded.');
            }
        });

        return () => {
            active = false;
        };
    }, [path, nonce, navigate]);

    async function send(action, method, fields) {
        const result = await submitForm(action, method, fields);

        if (result.redirect) {
            const destination = result.redirect.split('#')[0];

            if (!result.external) {
                carried.current = {
                    path: destination,
                    flash: isMessageBag(result.flash) ? result.flash : {},
                    errors: isMessageBag(result.errors) ? result.errors : {},
                };
            }

            if (result.external) {
                window.location.assign(result.redirect);
            } else if (destination === path) {
                setNonce((value) => value + 1);
            } else {
                follow(result, navigate);
            }
        } else if (result.view) {
            setPage(result);
            setShownPath(path);
        } else {
            setNonce((value) => value + 1);
        }

        return result;
    }

    const freshAuth = /^\/(login|forgot-password|reset-password)(\/|$)/.test(location.pathname);
    const openingDashboard = path === '/customer/dashboard';
    const pageReady = Boolean(page?.view) && shownPath === path;

    useEffect(() => {
        if (!pageReady) {
            return;
        }

        document.title = tabTitle(page?.view, page?.data);
    }, [page, pageReady]);

    if (error) {
        return <p className="p-8 text-sm font-bold text-brand-dark" role="alert">{error}</p>;
    }

    if (!pageReady && (freshAuth || !page?.view || openingDashboard)) {
        return (
            <div className="flex min-h-screen w-full items-center justify-center bg-white">
                <BouncingDots className="w-12 text-navy/60" />
            </div>
        );
    }

    const Screen = screenFor(page.view);
    const flash = shownPath === path ? page.flash : { ...(page.flash || {}), welcome: undefined };

    return (
        <PublicChrome shell={page.shell} path={location.pathname} view={page.view} flash={flash} send={send}>
            <Screen page={page} path={location.pathname} search={location.search} send={send} />
        </PublicChrome>
    );
}

const viewTitles = {
    'customer.pages.home': '',
    'customer.pages.contact': 'Contact',
    'customer.pages.return-refund-policy': 'Return and refund policy',
    'customer.pages.terms-and-conditions': 'Terms and conditions',
    'customer.pages.privacy-policy': 'Privacy policy',
    'customer.pages.faq': 'FAQ',
    'customer.services.index': 'Services',
    'customer.services.show': 'Service',
    'customer.packages.index': 'Packages',
    'customer.packages.show': 'Package',
    'customer.packages.websites': 'Choose websites',
    'customer.publishers.index': 'Publishers',
    'customer.niches.index': 'Niches',
    'customer.niches.show': 'Niche',
    'customer.sites.index': 'Sites',
    'customer.sites.show': 'Sites',
    'customer.sites.marketplace': 'Marketplace',
    'customer.wishlist.index': 'Wishlist',
    'customer.shopping.index': 'Cart',
    'customer.shopping.checkout': 'Checkout',
    'customer.publish.show': 'Publish',
    'customer.marketplace.show': 'Publisher',
    'auth.login': 'Sign in',
    'auth.register': 'Create account',
    'auth.forgot-password': 'Forgot password',
    'auth.reset-password': 'Reset password',
    'customer.dashboard': 'Customer dashboard',
    'orders.order-history': 'Orders',
    'orders.order-detail': 'Order',
    'orders.payment': 'Payment',
    'orders.thanks': 'Thank you',
};

function tabTitle(view, data) {
    const brand = 'LinksBee';
    const named = typeof data?.name === 'string' && data.name.trim() !== '' ? data.name.trim() : '';
    const label = named || viewTitles[view] || '';

    return label === '' ? brand : `${label} · ${brand}`;
}

function isMessageBag(value) {
    return Boolean(value) && !Array.isArray(value) && typeof value === 'object';
}

function follow(payload, navigate) {
    if (payload.external) {
        window.location.assign(payload.redirect);

        return;
    }

    const target = appPath(payload.redirect || '/');
    const path = target.split('#')[0];

    if (/\/download(\?|$)/.test(path)) {
        window.location.assign(target);

        return;
    }

    const react = /^\/($|home|contact|login|register|forgot-password|reset-password|services|packages|publishers|niches|sites|tools|wishlist|cart|marketplace|publish)/.test(path)
        || /^\/customer(\/|$|\?)/.test(path)
        || /^\/orders(\/|$|\?)/.test(path);

    if (!react) {
        window.location.assign(target);

        return;
    }

    navigate(target, { replace: true });
}

function appPath(target) {
    try {
        const url = new URL(target, window.location.origin);

        if (url.origin !== window.location.origin) {
            return target;
        }

        return `${url.pathname}${url.search}${url.hash}` || '/';
    } catch {
        return target.startsWith('/') ? target : `/${target}`;
    }
}
