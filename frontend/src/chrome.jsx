import { CookieBanner } from './cookie-banner';
import { useCallback, useEffect, useRef, useState } from 'react';
import { createPortal } from 'react-dom';
import { Link, useLocation, useNavigate } from 'react-router-dom';
import { Flag } from './marks';

export function pathOf(href) {
    if (typeof href !== 'string' || href === '') {
        return '/';
    }

    try {
        const url = new URL(href, window.location.origin);

        if (url.origin !== window.location.origin) {
            return href;
        }

        return `${url.pathname}${url.search}${url.hash}`;
    } catch {
        return href.startsWith('/') ? href : `/${href}`;
    }
}

export function companyLines(settings = {}) {
    const name = settings.companyName || 'BacklinkPro';
    const address = settings.address || '';
    const locality = [settings.city, settings.state, settings.postalCode].filter(Boolean).join(', ');
    const country = settings.country || '';
    const postal = [address, locality, country].filter(Boolean).join(', ');

    return { name, address, locality, country, postal };
}

export function A({ href, className, children, ...props }) {
    if (typeof href === 'string' && href.startsWith('#')) {
        return <a href={href} className={className} {...props}>{children}</a>;
    }

    const path = pathOf(href);

    if (!path.startsWith('/') || path.includes('/download')) {
        return <a href={href || '#'} className={className} {...props}>{children}</a>;
    }

    return <Link to={path} className={className} {...props}>{children}</Link>;
}

export function money(amount) {
    const number = Number(amount);

    if (!Number.isFinite(number)) {
        return '—';
    }

    const digits = Number.isInteger(number) ? 0 : 2;

    return `$${number.toLocaleString('en-US', { minimumFractionDigits: digits, maximumFractionDigits: digits })}`;
}

export function partOfDay(date = new Date()) {
    const hour = date.getHours();

    if (hour < 12) {
        return 'Good morning';
    }

    if (hour < 17) {
        return 'Good afternoon';
    }

    return 'Good evening';
}

export function firstName(name) {
    const first = String(name || '').trim().split(/\s+/)[0];

    return first || '';
}

function WelcomeBee() {
    return (
        <svg viewBox="0 0 200 200" className="h-40 w-40 sm:h-44 sm:w-44" aria-hidden="true">
            <circle cx="100" cy="104" r="78" fill="#FFF1EC" />
            <path d="M58 86c-18-22-8-48 16-46 8 14 6 32-4 46" fill="#fff" stroke="#FFD0C0" strokeWidth="3" />
            <path d="M142 86c18-22 8-48-16-46-8 14-6 32 4 46" fill="#fff" stroke="#FFD0C0" strokeWidth="3" />
            <ellipse cx="100" cy="118" rx="34" ry="40" fill="#FF4917" />
            <path d="M70 108h60" stroke="#FFF8F4" strokeWidth="8" strokeLinecap="round" />
            <path d="M74 124h52" stroke="#171B20" strokeWidth="8" strokeLinecap="round" />
            <circle cx="100" cy="78" r="22" fill="#171B20" />
            <circle cx="92" cy="76" r="3.2" fill="#fff" />
            <circle cx="108" cy="76" r="3.2" fill="#fff" />
            <path d="M92 86c4 5 12 5 16 0" fill="none" stroke="#fff" strokeWidth="2" strokeLinecap="round" />
            <path d="M86 60c-2-14 8-20 10-22" fill="none" stroke="#171B20" strokeWidth="2.5" strokeLinecap="round" />
            <path d="M114 60c2-14-8-20-10-22" fill="none" stroke="#171B20" strokeWidth="2.5" strokeLinecap="round" />
            <circle cx="78" cy="40" r="3.5" fill="#FF4917" />
            <circle cx="122" cy="40" r="3.5" fill="#FF4917" />
            <g transform="translate(132 128)">
                <rect width="46" height="46" rx="14" fill="#fff" stroke="#FFD0C0" />
                <path d="M18 23h6a6 6 0 0 0 0-12h-6M28 23h-6a6 6 0 0 1 0-12h6" fill="none" stroke="#FF4917" strokeWidth="2.4" strokeLinecap="round" />
            </g>
        </svg>
    );
}

function readWelcome(value) {
    if (!value || typeof value !== 'object' || typeof value.name !== 'string' || typeof value.id !== 'string') {
        return null;
    }

    const name = value.name.trim();
    const id = value.id.trim();

    if (name === '' || id === '') {
        return null;
    }

    return { name, id };
}

function WelcomeGreeting({ name, cartCount = 0 }) {
    const welcome = readWelcome(name);
    const label = firstName(welcome?.name);
    const welcomeId = welcome?.id || '';
    const [openId, setOpenId] = useState('');
    const open = openId !== '' && openId === welcomeId;
    const dialogRef = useRef(null);
    const navigate = useNavigate();
    const location = useLocation();
    const nextHref = Number(cartCount) > 0 ? '/cart/checkout' : '/customer/dashboard';

    useEffect(() => {
        if (!welcomeId) {
            return undefined;
        }

        try {
            if (sessionStorage.getItem('linksbee-welcome') === welcomeId) {
                return undefined;
            }

            sessionStorage.setItem('linksbee-welcome', welcomeId);
        } catch {
            // The greeting still shows for this login if storage is blocked.
        }

        setOpenId(welcomeId);

        return undefined;
    }, [welcomeId]);

    useEffect(() => {
        if (!open || !label) {
            return undefined;
        }

        const previous = document.body.style.overflow;
        document.body.style.overflow = 'hidden';
        dialogRef.current?.focus();

        function onKey(event) {
            if (event.key === 'Escape') {
                setOpenId('');
            }
        }

        window.addEventListener('keydown', onKey);

        return () => {
            document.body.style.overflow = previous;
            window.removeEventListener('keydown', onKey);
        };
    }, [open, label]);

    if (!open || !label) {
        return null;
    }

    function dismiss(event) {
        event.preventDefault();
        event.stopPropagation();
        setOpenId('');
    }

    function getStarted(event) {
        dismiss(event);

        if (location.pathname !== nextHref) {
            navigate(nextHref);
        }
    }

    return createPortal(
        <div className="fixed inset-0 z-[200] grid place-items-center bg-[#111]/45 px-4 py-8 backdrop-blur-sm" onClick={() => setOpenId('')}>
            <div
                ref={dialogRef}
                tabIndex={-1}
                role="dialog"
                aria-modal="true"
                aria-labelledby="welcome-title"
                className="welcome-card w-full max-w-[640px] rounded-[28px] bg-[#FFF8F4] p-6 shadow-[0_30px_80px_-24px_rgba(17,17,17,0.45)] outline-none sm:p-8"
                onClick={(event) => event.stopPropagation()}
            >
                <div className="flex items-center justify-between gap-4">
                    <img src="/images/brand/linksbee-logo.png?v=2" alt="LinksBee" width="893" height="251" className="h-8 w-auto" />
                    <button type="button" className="grid h-9 w-9 place-items-center rounded-full text-xl leading-none text-[#4A5560] transition hover:bg-[#FFF1EC] hover:text-[#171B20]" aria-label="Close welcome" onClick={() => setOpenId('')}>×</button>
                </div>
                <div className="mt-4 flex flex-col items-center gap-6 sm:mt-6 sm:flex-row sm:items-center">
                    <WelcomeBee />
                    <div className="min-w-0 flex-1 text-center sm:text-left">
                        <p className="text-xs font-semibold tracking-[0.16em] text-[#D63A10] uppercase">{partOfDay()}</p>
                        <h2 id="welcome-title" className="mt-2 font-display text-3xl font-bold text-[#171B20]">Welcome, {label}!</h2>
                        <p className="mt-2 text-sm leading-6 text-[#4A5560]">Trusted publisher sites, guest posts, and your placements are ready when you are.</p>
                    </div>
                </div>
                <div className="relative z-10 mt-6 flex justify-center">
                    <button type="button" className="inline-flex h-11 min-w-40 items-center justify-center rounded-full bg-[#FF4917] px-8 text-sm font-semibold text-white transition hover:bg-[#e33f13]" onClick={getStarted}>Get started</button>
                </div>
                <style>{`@keyframes welcome-in{from{opacity:0;transform:translateY(10px) scale(.98)}to{opacity:1;transform:none}}.welcome-card{animation:welcome-in .35s ease-out}@media (prefers-reduced-motion:reduce){.welcome-card{animation:none}}`}</style>
            </div>
        </div>,
        document.body,
    );
}

export function Flash({ flash, errors }) {
    const messages = [
        ...(flash?.shopping_error ? [flash.shopping_error] : []),
        ...(flash?.wishlist_error ? [flash.wishlist_error] : []),
        ...Object.values(errors || {}).flat(),
    ];
    const ok = flash?.shopping_status || flash?.wishlist_status || flash?.status || flash?.success;

    return (
        <>
            {ok ? <p className="rounded-xl bg-emerald-50 px-4 py-3 text-sm font-bold text-emerald-800" role="status">{ok}</p> : null}
            {messages.map((message) => <p key={message} className="rounded-xl bg-[#FFF1EC] px-4 py-3 text-sm font-bold text-brand-dark" role="alert">{message}</p>)}
        </>
    );
}

const reviews = [
    ['Amira Shah', 'Northline', 'Contextual links went onto checked publisher sites, and the live URL was in our report the same week.', '/images/reviews/review-amira.jpg'],
    ['Leo Grant', 'Harbor Digital', 'Filtering by niche and DR made the shortlist simple. Every site we ordered was a real publisher.', '/images/reviews/review-leo.jpg'],
    ['Priya Nair', 'Field & Co', 'Guest posts went live inside the delivery window, and the verified report was ready for our client.', '/images/reviews/review-priya.jpg'],
    ['Jonah Ellis', 'Brightpath', 'Niche edits on older articles gave us a faster start than waiting for brand-new posts to index.', '/images/reviews/review-jonah.jpg'],
    ['Sofia Marquez', 'Lumen SEO', 'Traffic, spam score and price are on every listing, so we stopped guessing which sites were worth buying.', '/images/reviews/review-sofia.jpg'],
    ['Kenji Sato', 'Atlas Links', 'The white-label report was clean enough to send to our clients without rebuilding it.', '/images/reviews/review-kenji.jpg'],
];

const markEmoji = {
    pen: '📝',
    edit: '✏️',
    article: '📰',
    type: '🔗',
    anchor: '🔤',
    cpu: '💻',
    code: '⌨️',
    briefcase: '💼',
    coins: '💰',
    health: '🩺',
    heart: '❤️',
    book: '🎓',
    plane: '✈️',
    spark: '👗',
    sun: '☀️',
    home: '🏠',
    bag: '🛒',
    car: '🚗',
    trophy: '🏆',
    utensils: '🍽️',
    sprout: '🌾',
    scale: '⚖️',
    crown: '👑',
    chart: '📈',
    globe: '🌍',
    layout: '🗂️',
    hash: '#️⃣',
    shield: '🛡️',
    link: '🔗',
    gauge: '📊',
    award: '🏅',
    alert: '⚠️',
    users: '👥',
    star: '⭐',
    badge: '✅',
    building: '🏢',
    seed: '🚀',
    layers: '📌',
};

const markTones = {
    brand: 'bg-[#FFF1EC] text-[#D63A10]',
    navy: 'bg-[#EEF1F4] text-[#111111]',
    blue: 'bg-[#E7F0FA] text-[#1D4E89]',
    teal: 'bg-[#E5F6F2] text-[#0F766E]',
    green: 'bg-[#E7F6EA] text-[#1B7A38]',
    amber: 'bg-[#FFF4DE] text-[#B45309]',
    rose: 'bg-[#FDECEF] text-[#BE123C]',
    violet: 'bg-[#F1ECFA] text-[#6D28D9]',
    sky: 'bg-[#E6F4FB] text-[#0369A1]',
    slate: 'bg-[#F1F3F5] text-[#3E4C59]',
};

const serviceMarks = {
    'guest-post': ['pen', 'brand'],
    'niche-edit': ['edit', 'teal'],
    'contextual-link': ['article', 'blue'],
    'text-link': ['type', 'slate'],
};

const nicheMarks = {
    'AI Agents & Automation': ['bot', 'brand'],
    'Data Analytics & Business Intelligence': ['chart', 'blue'],
    'Data Engineering & AI Integration': ['database', 'violet'],
    'AI Infrastructure & MLOps': ['cpu', 'navy'],
    'Software Development & DevOps': ['code', 'violet'],
    'IoT & Industrial AI': ['cpu', 'slate'],
    'Cybersecurity & Compliance': ['shield', 'teal'],
    'Computer Vision & Visual AI': ['eye', 'blue'],
    'Voice & Conversational AI': ['mic', 'rose'],
    'Energy & Climate Technology': ['bolt', 'green'],
    'Marketing & E-Commerce AI': ['bag', 'brand'],
    'FinTech & Financial AI': ['coins', 'green'],
    'Education Technology (EdTech)': ['book', 'amber'],
    'Health, Fitness & Wellness Technology': ['health', 'rose'],
    Technology: ['cpu', 'blue'],
    'Software & IT': ['code', 'violet'],
    'Software and IT': ['code', 'violet'],
    Business: ['briefcase', 'navy'],
    Finance: ['coins', 'green'],
    Health: ['health', 'rose'],
    Education: ['book', 'amber'],
    Travel: ['plane', 'sky'],
    'Fashion & Beauty': ['spark', 'rose'],
    'Fashion and Beauty': ['spark', 'rose'],
    Lifestyle: ['sun', 'amber'],
    'Real Estate': ['home', 'teal'],
    'E-commerce': ['bag', 'violet'],
    Automotive: ['car', 'slate'],
    Sports: ['trophy', 'green'],
    Food: ['utensils', 'brand'],
    'Agriculture & Farming': ['sprout', 'green'],
    Legal: ['scale', 'navy'],
};

const packageMarks = {
    'Text backlink package': ['type', 'slate'],
    'Contextual backlink package': ['article', 'blue'],
    'Guest post package': ['pen', 'brand'],
};

const tierMarks = {
    Starter: ['seed', 'slate'],
    Pro: ['star', 'brand'],
    Professional: ['badge', 'teal'],
    Enterprise: ['building', 'navy'],
};

const siteMarks = {
    'premium-guest-posting-sites': ['crown', 'amber'],
    'link-insertions-niche-edits': ['edit', 'teal'],
    'guest-posting-organic-traffic': ['chart', 'green'],
    'top-traffic-by-country': ['globe', 'sky'],
    'sidebar-footer-blogroll': ['layout', 'violet'],
    'favorite-websites': ['heart', 'rose'],
    'organic-keywords-guest-posts': ['hash', 'blue'],
};

const markSvg = {
    pen: (
        <svg className="h-[18px] w-[18px]" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
            <path d="M6 2a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8l-6-6H6Zm7 1.5L18.5 9H14a1 1 0 0 1-1-1V3.5ZM8 13h8a1 1 0 1 1 0 2H8a1 1 0 1 1 0-2Zm0 4h5a1 1 0 1 1 0 2H8a1 1 0 1 1 0-2Z" />
        </svg>
    ),
    edit: (
        <svg className="h-[18px] w-[18px]" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
            <path d="M16.86 2.45a2.5 2.5 0 0 1 3.54 0l1.15 1.15a2.5 2.5 0 0 1 0 3.54l-11.2 11.2a2 2 0 0 1-.88.5l-4.2 1.13a1 1 0 0 1-1.23-1.23l1.13-4.2a2 2 0 0 1 .5-.88l11.2-11.2ZM14.74 6 18 9.26l1.77-1.77a.5.5 0 0 0 0-.7l-1.15-1.15a.5.5 0 0 0-.7 0L14.74 6Z" />
        </svg>
    ),
    article: (
        <svg className="h-[18px] w-[18px]" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
            <path d="M4 4a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2V6a2 2 0 0 0-2-2H4Zm2 4h5v5H6V8Zm7 0h5v2h-5V8Zm0 4h5v2h-5v-2Zm-7 4h12v2H6v-2Z" />
        </svg>
    ),
    type: (
        <svg className="h-[18px] w-[18px]" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
            <path d="M10.59 13.41a1 1 0 0 0 1.41 0l4.24-4.24a3 3 0 0 0-4.24-4.24L9.88 7.05a1 1 0 1 0 1.41 1.41l2.12-2.12a1 1 0 0 1 1.42 1.41l-4.24 4.25a1 1 0 0 0 0 1.41Zm2.82-2.82a1 1 0 0 0-1.41 0l-4.24 4.24a3 3 0 1 0 4.24 4.24l2.12-2.12a1 1 0 1 0-1.41-1.41l-2.12 2.12a1 1 0 0 1-1.42-1.41l4.24-4.25a1 1 0 0 0 0-1.41Z" />
        </svg>
    ),
    seed: (
        <svg className="h-[18px] w-[18px]" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
            <path d="M12.7 2.2a1 1 0 0 0-1.4 0C8.4 5.1 7 8.4 7 12v1.6l-2.3 2.3a1 1 0 0 0 .3 1.6l2.4.9.9 2.4a1 1 0 0 0 1.6.3L12 18.9l2.1 2.2a1 1 0 0 0 1.6-.3l.9-2.4 2.4-.9a1 1 0 0 0 .3-1.6L17 13.6V12c0-3.6-1.4-6.9-4.3-9.8ZM12 12a2 2 0 1 1 0-4 2 2 0 0 1 0 4Z" />
        </svg>
    ),
    star: (
        <svg className="h-[18px] w-[18px]" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
            <path d="M12 2.5a1 1 0 0 1 .9.56l2.58 5.23 5.77.84a1 1 0 0 1 .55 1.7l-4.17 4.07.98 5.75a1 1 0 0 1-1.45 1.05L12 19l-5.16 2.7a1 1 0 0 1-1.45-1.05l.98-5.75-4.17-4.07a1 1 0 0 1 .55-1.7l5.77-.84 2.58-5.23A1 1 0 0 1 12 2.5Z" />
        </svg>
    ),
    badge: (
        <svg className="h-[18px] w-[18px]" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
            <path fillRule="evenodd" d="M12 2a10 10 0 1 0 0 20 10 10 0 0 0 0-20Zm4.7 8.3a1 1 0 0 0-1.4-1.4L11 13.17l-2.3-2.29a1 1 0 0 0-1.4 1.42l3 3a1 1 0 0 0 1.4 0l5-5Z" clipRule="evenodd" />
        </svg>
    ),
    building: (
        <svg className="h-[18px] w-[18px]" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
            <path d="M4 3a1 1 0 0 1 1-1h9a1 1 0 0 1 1 1v5h4a1 1 0 0 1 1 1v12a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1V3Zm3 3v2h2V6H7Zm4 0v2h2V6h-2ZM7 10v2h2v-2H7Zm4 0v2h2v-2h-2Zm-4 4v2h2v-2H7Zm4 0v2h2v-2h-2Zm4-3v2h2v-2h-2Zm0 4v2h2v-2h-2Z" />
        </svg>
    ),
    cpu: (
        <svg className="h-[18px] w-[18px]" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
            <path d="M9 2a1 1 0 0 0-1 1v1H6a2 2 0 0 0-2 2v2H3a1 1 0 1 0 0 2h1v4H3a1 1 0 1 0 0 2h1v2a2 2 0 0 0 2 2h2v1a1 1 0 1 0 2 0v-1h4v1a1 1 0 1 0 2 0v-1h2a2 2 0 0 0 2-2v-2h1a1 1 0 1 0 0-2h-1v-4h1a1 1 0 1 0 0-2h-1V6a2 2 0 0 0-2-2h-2V3a1 1 0 1 0-2 0v1h-4V3a1 1 0 0 0-1-1Zm0 6h6a1 1 0 0 1 1 1v6a1 1 0 0 1-1 1H9a1 1 0 0 1-1-1V9a1 1 0 0 1 1-1Z" />
        </svg>
    ),
    code: (
        <svg className="h-[18px] w-[18px]" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
            <path d="M8.7 16.7a1 1 0 0 1-1.4 0l-4-4a1 1 0 0 1 0-1.4l4-4a1 1 0 0 1 1.4 1.4L5.42 12l3.3 3.3a1 1 0 0 1 0 1.4Zm6.6 0a1 1 0 0 0 1.4 0l4-4a1 1 0 0 0 0-1.4l-4-4a1 1 0 0 0-1.4 1.4l3.29 3.3-3.3 3.3a1 1 0 0 0 0 1.4Zm-1.47-12.56a1 1 0 0 1 .76 1.2l-3.2 14a1 1 0 1 1-1.95-.44l3.2-14a1 1 0 0 1 1.2-.76Z" />
        </svg>
    ),
    briefcase: (
        <svg className="h-[18px] w-[18px]" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
            <path d="M9 3a2 2 0 0 0-2 2v1H4a2 2 0 0 0-2 2v3.5h20V8a2 2 0 0 0-2-2h-3V5a2 2 0 0 0-2-2H9Zm0 3V5h6v1H9Zm-7 7.5V19a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2v-5.5h-8v1a1 1 0 0 1-1 1h-2a1 1 0 0 1-1-1v-1H2Z" />
        </svg>
    ),
    coins: (
        <svg className="h-[18px] w-[18px]" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
            <path d="M12 2C6.48 2 2 4.02 2 6.5S6.48 11 12 11s10-2.02 10-4.5S17.52 2 12 2Zm-9.9 8.15C2.58 12.64 6.84 14.5 12 14.5s9.42-1.86 9.9-4.35a1 1 0 0 1 .1.45v2.4c0 2.48-4.48 4.5-10 4.5S2 15.48 2 13v-2.4c0-.16.03-.3.1-.45Zm0 5.5C2.58 18.14 6.84 20 12 20s9.42-1.86 9.9-4.35a1 1 0 0 1 .1.45v1.4C22 19.98 17.52 22 12 22S2 19.98 2 17.5v-1.4c0-.16.03-.3.1-.45Z" />
        </svg>
    ),
    health: (
        <svg className="h-[18px] w-[18px]" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
            <path d="M12 21.35l-1.45-1.32C5.4 15.36 2 12.28 2 8.5 2 5.42 4.42 3 7.5 3c1.74 0 3.41.81 4.5 2.09C13.09 3.81 14.76 3 16.5 3 19.58 3 22 5.42 22 8.5c0 3.78-3.4 6.86-8.55 11.54L12 21.35Zm1-10.85h2a1 1 0 1 1 0 2h-2v2a1 1 0 1 1-2 0v-2H9a1 1 0 1 1 0-2h2v-2a1 1 0 1 1 2 0v2Z" />
        </svg>
    ),
    book: (
        <svg className="h-[18px] w-[18px]" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
            <path d="M12 3 1 9l11 6 9-4.91V17h2V9L12 3ZM5 13.18v4L12 21l7-3.82v-4L12 17l-7-3.82Z" />
        </svg>
    ),
    plane: (
        <svg className="h-[18px] w-[18px]" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
            <path d="M21 16v-2l-8-5V3.5a1.5 1.5 0 0 0-3 0V9l-8 5v2l8-2.5V19l-2 1.5V22l3.5-1 3.5 1v-1.5L13 19v-5.5l8 2.5Z" />
        </svg>
    ),
    spark: (
        <svg className="h-[18px] w-[18px]" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
            <path d="M12 2l2.4 7.2L22 12l-7.6 2.8L12 22l-2.4-7.2L2 12l7.6-2.8L12 2Zm7 1.5.9 2.6 2.6.9-2.6.9L19 10.5l-.9-2.6-2.6-.9 2.6-.9L19 3.5Z" />
        </svg>
    ),
    sun: (
        <svg className="h-[18px] w-[18px]" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
            <path d="M12 7a5 5 0 1 0 0 10 5 5 0 0 0 0-10Zm0-5a1 1 0 0 1 1 1v2a1 1 0 1 1-2 0V3a1 1 0 0 1 1-1Zm0 16a1 1 0 0 1 1 1v2a1 1 0 1 1-2 0v-2a1 1 0 0 1 1-1ZM3 11h2a1 1 0 1 1 0 2H3a1 1 0 1 1 0-2Zm16 0h2a1 1 0 1 1 0 2h-2a1 1 0 1 1 0-2ZM5.64 4.22a1 1 0 0 1 1.41 0l1.42 1.42a1 1 0 1 1-1.42 1.41L5.64 5.64a1 1 0 0 1 0-1.42Zm10.89 10.9a1 1 0 0 1 1.42 0l1.41 1.41a1 1 0 1 1-1.41 1.42l-1.42-1.42a1 1 0 0 1 0-1.41Zm1.42-10.9a1 1 0 0 1 0 1.42l-1.42 1.41a1 1 0 0 1-1.41-1.41l1.41-1.42a1 1 0 0 1 1.42 0ZM7.05 15.12a1 1 0 0 1 0 1.41l-1.41 1.42a1 1 0 1 1-1.42-1.42l1.42-1.41a1 1 0 0 1 1.41 0Z" />
        </svg>
    ),
    home: (
        <svg className="h-[18px] w-[18px]" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
            <path d="M11.3 2.3a1 1 0 0 1 1.4 0l9 8.2a1 1 0 0 1-.67 1.74H20V20a2 2 0 0 1-2 2h-4v-6h-4v6H6a2 2 0 0 1-2-2v-7.76H2.97a1 1 0 0 1-.67-1.74l9-8.2Z" />
        </svg>
    ),
    bag: (
        <svg className="h-[18px] w-[18px]" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
            <path d="M7 18c-1.1 0-1.99.9-1.99 2S5.9 22 7 22s2-.9 2-2-.9-2-2-2Zm10 0c-1.1 0-1.99.9-1.99 2S15.9 22 17 22s2-.9 2-2-.9-2-2-2ZM7.17 14.75l.03-.12.9-1.63h7.45c.75 0 1.41-.41 1.75-1.03l3.58-6.49A1 1 0 0 0 20 4H5.21l-.94-2H1v2h2l3.6 7.59-1.35 2.44C4.52 15.37 5.48 17 7 17h12v-2H7.42c-.14 0-.25-.11-.25-.25Z" />
        </svg>
    ),
    car: (
        <svg className="h-[18px] w-[18px]" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
            <path d="M18.92 6.01C18.72 5.42 18.16 5 17.5 5h-11c-.66 0-1.21.42-1.42 1.01L3 12v8a1 1 0 0 0 1 1h1a1 1 0 0 0 1-1v-1h12v1a1 1 0 0 0 1 1h1a1 1 0 0 0 1-1v-8l-2.08-5.99ZM6.5 16a1.5 1.5 0 1 1 0-3 1.5 1.5 0 0 1 0 3Zm11 0a1.5 1.5 0 1 1 0-3 1.5 1.5 0 0 1 0 3ZM5 11l1.5-4.5h11L19 11H5Z" />
        </svg>
    ),
    trophy: (
        <svg className="h-[18px] w-[18px]" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
            <path d="M19 5h-2V3H7v2H5c-1.1 0-2 .9-2 2v1c0 2.55 1.92 4.63 4.39 4.94A5.01 5.01 0 0 0 11 15.9V19H7v2h10v-2h-4v-3.1a5.01 5.01 0 0 0 3.61-2.96C19.08 12.63 21 10.55 21 8V7c0-1.1-.9-2-2-2ZM5 8V7h2v3.82C5.84 10.4 5 9.3 5 8Zm14 0c0 1.3-.84 2.4-2 2.82V7h2v1Z" />
        </svg>
    ),
    utensils: (
        <svg className="h-[18px] w-[18px]" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
            <path d="M11 9H9V2H7v7H5V2H3v7c0 2.12 1.66 3.84 3.75 3.97V22h2.5v-9.03C11.34 12.84 13 11.12 13 9V2h-2v7Zm5-3v8h2.5v8H21V2c-2.76 0-5 2.24-5 4Z" />
        </svg>
    ),
    sprout: (
        <svg className="h-[18px] w-[18px]" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
            <path d="M17 8C8 10 5.9 16.17 3.82 21.34l1.89.66.95-2.3c.48.17.98.3 1.34.3C19 20 22 3 22 3c-1 2-8 2.25-13 3.25S2 11.5 2 13.5s1.75 3.75 1.75 3.75C7 8 17 8 17 8Z" />
        </svg>
    ),
    scale: (
        <svg className="h-[18px] w-[18px]" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
            <path d="M12 2a1 1 0 0 1 1 1v1h5.5a1 1 0 1 1 0 2h-.78l2.58 6.45A3.5 3.5 0 0 1 17 17a3.5 3.5 0 0 1-3.3-4.55L16.28 6H13v13h3a1 1 0 1 1 0 2H8a1 1 0 1 1 0-2h3V6H7.72l2.58 6.45A3.5 3.5 0 0 1 7 17a3.5 3.5 0 0 1-3.3-4.55L6.28 6H5.5a1 1 0 1 1 0-2H11V3a1 1 0 0 1 1-1Z" />
        </svg>
    ),
    layers: (
        <svg className="h-[18px] w-[18px]" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
            <path d="M18 11v2h4v-2h-4Zm-2 6.61c.96.71 2.21 1.65 3.2 2.39.4-.53.8-1.07 1.2-1.6-.99-.74-2.24-1.68-3.2-2.4-.4.54-.8 1.08-1.2 1.61ZM20.4 5.6c-.4-.53-.8-1.07-1.2-1.6-.99.74-2.24 1.68-3.2 2.4.4.53.8 1.07 1.2 1.6.96-.72 2.21-1.65 3.2-2.4ZM4 9c-1.1 0-2 .9-2 2v2c0 1.1.9 2 2 2h1v4h2v-4h1l5 3V6L8 9H4Zm11.5 3c0-1.33-.58-2.53-1.5-3.35v6.69c.92-.81 1.5-2.01 1.5-3.34Z" />
        </svg>
    ),
    bot: (
        <svg className="h-[18px] w-[18px]" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
            <path d="M12 2a1 1 0 0 1 1 1v2h4a3 3 0 0 1 3 3v8a3 3 0 0 1-3 3H7a3 3 0 0 1-3-3V8a3 3 0 0 1 3-3h4V3a1 1 0 0 1 1-1Zm-3 8a1.5 1.5 0 1 0 0 3 1.5 1.5 0 0 0 0-3Zm6 0a1.5 1.5 0 1 0 0 3 1.5 1.5 0 0 0 0-3Zm-5 5a1 1 0 1 0 0 2h4a1 1 0 1 0 0-2h-4Z" />
        </svg>
    ),
    chart: (
        <svg className="h-[18px] w-[18px]" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
            <path d="M4 19h16a1 1 0 1 1 0 2H4a1 1 0 1 1 0-2Zm1-7h3v6H5v-6Zm5.5-5h3v11h-3V7ZM16 3h3v15h-3V3Z" />
        </svg>
    ),
    database: (
        <svg className="h-[18px] w-[18px]" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
            <path d="M12 2C7.03 2 3 3.79 3 6s4.03 4 9 4 9-1.79 9-4-4.03-4-9-4Zm-9 7v3c0 2.21 4.03 4 9 4s9-1.79 9-4V9c-2.06 1.28-5.34 2-9 2s-6.94-.72-9-2Zm0 6v3c0 2.21 4.03 4 9 4s9-1.79 9-4v-3c-2.06 1.28-5.34 2-9 2s-6.94-.72-9-2Z" />
        </svg>
    ),
    shield: (
        <svg className="h-[18px] w-[18px]" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
            <path d="M12 2 4 5.5v5.6c0 5.05 3.41 9.77 8 10.9 4.59-1.13 8-5.85 8-10.9V5.5L12 2Zm3.7 8.3-4.2 4.2a1 1 0 0 1-1.4 0l-2-2a1 1 0 1 1 1.4-1.4l1.3 1.29 3.5-3.5a1 1 0 1 1 1.4 1.42Z" />
        </svg>
    ),
    eye: (
        <svg className="h-[18px] w-[18px]" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
            <path d="M12 5C6.5 5 2 9.5 1 12c1 2.5 5.5 7 11 7s10-4.5 11-7c-1-2.5-5.5-7-11-7Zm0 11a4 4 0 1 1 0-8 4 4 0 0 1 0 8Zm0-6a2 2 0 1 0 0 4 2 2 0 0 0 0-4Z" />
        </svg>
    ),
    mic: (
        <svg className="h-[18px] w-[18px]" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
            <path d="M12 2a3 3 0 0 0-3 3v6a3 3 0 0 0 6 0V5a3 3 0 0 0-3-3Zm-6 9a1 1 0 1 0-2 0 8 8 0 0 0 7 7.94V21H8a1 1 0 1 0 0 2h8a1 1 0 1 0 0-2h-3v-2.06A8 8 0 0 0 20 11a1 1 0 1 0-2 0 6 6 0 0 1-12 0Z" />
        </svg>
    ),
    bolt: (
        <svg className="h-[18px] w-[18px]" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
            <path d="M13 2 4 14h6l-1 8 9-12h-6l1-8Z" />
        </svg>
    ),
    crown: (
        <svg className="h-[18px] w-[18px]" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
            <path d="M3 18h18v2H3v-2Zm0-10 4.5 3.5L12 5l4.5 6.5L21 8l-1.5 8.5h-15L3 8Z" />
        </svg>
    ),
    globe: (
        <svg className="h-[18px] w-[18px]" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
            <path d="M12 2a10 10 0 1 0 0 20 10 10 0 0 0 0-20Zm6.93 6h-2.95a15.65 15.65 0 0 0-1.38-3.56A8.03 8.03 0 0 1 18.93 8ZM12 4.04c.83 1.2 1.48 2.53 1.91 3.96h-3.82c.43-1.43 1.08-2.76 1.91-3.96ZM4.26 14C4.1 13.36 4 12.69 4 12s.1-1.36.26-2h3.38c-.08.66-.14 1.32-.14 2 0 .68.06 1.34.14 2H4.26Zm.81 2h2.95a15.65 15.65 0 0 0 1.38 3.56A8.03 8.03 0 0 1 5.07 16Zm2.95-8H5.07a8.03 8.03 0 0 1 4.33-3.56A15.65 15.65 0 0 0 8.02 8ZM12 19.96c-.83-1.2-1.48-2.53-1.91-3.96h3.82c-.43 1.43-1.08 2.76-1.91 3.96ZM14.34 14H9.66c-.09-.66-.16-1.32-.16-2 0-.68.07-1.35.16-2h4.68c.09.65.16 1.32.16 2 0 .68-.07 1.34-.16 2Zm.26 5.56c.6-1.11 1.06-2.31 1.38-3.56h2.95a8.03 8.03 0 0 1-4.33 3.56ZM16.36 14c.08-.66.14-1.32.14-2 0-.68-.06-1.34-.14-2h3.38c.16.64.26 1.31.26 2s-.1 1.36-.26 2h-3.38Z" />
        </svg>
    ),
    layout: (
        <svg className="h-[18px] w-[18px]" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
            <path d="M4 3a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h4V3H4Zm6 0v8h12V5a2 2 0 0 0-2-2H10Zm12 10H10v8h10a2 2 0 0 0 2-2v-6Z" />
        </svg>
    ),
    heart: (
        <svg className="h-[18px] w-[18px]" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
            <path d="M12 21.35l-1.45-1.32C5.4 15.36 2 12.28 2 8.5 2 5.42 4.42 3 7.5 3c1.74 0 3.41.81 4.5 2.09C13.09 3.81 14.76 3 16.5 3 19.58 3 22 5.42 22 8.5c0 3.78-3.4 6.86-8.55 11.54L12 21.35Z" />
        </svg>
    ),
    hash: (
        <svg className="h-[18px] w-[18px]" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
            <path d="M10.8 3.2a1 1 0 0 1 .76 1.2L10.75 8h4l.85-3.8a1 1 0 1 1 1.95.44L16.8 8H20a1 1 0 1 1 0 2h-3.65l-.9 4H19a1 1 0 1 1 0 2h-4l-.85 3.8a1 1 0 1 1-1.95-.44L12.95 16h-4l-.85 3.8a1 1 0 1 1-1.95-.44L6.9 16H4a1 1 0 1 1 0-2h3.35l.9-4H5a1 1 0 1 1 0-2h3.7l.85-3.8a1 1 0 0 1 1.25-1Zm-.5 6.8-.9 4h4l.9-4h-4Z" />
        </svg>
    ),
};

function MenuMark({ name, tone = 'navy' }) {
    const svg = markSvg[name];

    return (
        <span className={`grid h-8 w-8 shrink-0 place-items-center rounded-lg text-[16px] leading-none ${svg ? 'bg-[#FF4917]/15 text-[#FF4917]' : (markTones[tone] || markTones.navy)}`} aria-hidden="true">
            {svg || markEmoji[name] || markEmoji.layers}
        </span>
    );
}

function samePath(href, path) {
    return pathOf(href).split('?')[0] === path;
}

const navSections = [
    { id: 'services', label: 'Services', base: '/services', all: ['/services', 'Compare all services'] },
    { id: 'niches', label: 'Niches', base: '/niches', all: ['/niches', 'View all niches'] },
    { id: 'packages', label: 'Packages', base: '/packages', all: ['/packages#select', 'View all packages'] },
    { id: 'sites', label: 'Sites', base: '/sites', all: ['/sites', 'Browse all sites'] },
];

function inSection(base, path) {
    return path === base || path.startsWith(`${base}/`);
}

function currentSection(path) {
    return navSections.find((section) => inSection(section.base, path))?.id || null;
}

function sectionGroups(id, shell) {
    const mark = (marks, key, fallback) => marks[key] || fallback;

    if (id === 'services') {
        return [{ items: (shell?.services || []).map((item) => {
            const [icon, tone] = mark(serviceMarks, item.slug, ['link', 'brand']);

            return { key: item.slug, href: item.href, icon, tone, title: item.name, line: item.line };
        }) }];
    }

    if (id === 'niches') {
        return [{ items: (shell?.niches || []).map((item) => {
            const [icon, tone] = mark(nicheMarks, item.label, ['layers', 'navy']);

            return { key: item.href, href: item.href, icon, tone, title: item.label };
        }) }];
    }

    if (id === 'packages') {
        return (shell?.packages || []).flatMap((group) => group.sections || []).map((section) => ({
            title: section.title,
            items: (section.items || []).map((item) => {
                const [icon, tone] = mark(tierMarks, item.label, ['seed', 'slate']);

                return { key: item.slug, href: item.href || `/packages/${item.slug}`, icon, tone, title: item.label };
            }),
        }));
    }

    if (id === 'sites') {
        return [{ items: (shell?.sites || []).map((item) => {
            const [icon, tone] = mark(siteMarks, item.slug, ['globe', 'navy']);

            return { key: item.slug, href: `/sites/${item.slug}`, icon, tone, title: item.label };
        }) }];
    }

    return [];
}

const focusRing = 'focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-dark';

function rowClass(current) {
    return `group flex min-h-12 w-full items-center justify-between gap-3 rounded-xl px-3 text-left text-[16px] font-semibold transition-colors ${focusRing} ${current ? 'bg-gradient-to-r from-brand/20 to-transparent text-white shadow-[inset_3px_0_0_var(--color-brand)]' : 'text-white/85 hover:bg-white/[0.06] hover:text-white'}`;
}

function ActiveDot({ show }) {
    return <span className={`h-1.5 w-1.5 shrink-0 rounded-full bg-brand shadow-[0_0_10px_var(--color-brand)] transition-opacity ${show ? 'opacity-100' : 'opacity-0'}`} aria-hidden="true" />;
}

function CountBadge({ count }) {
    return count > 0 ? <span className="grid h-5 min-w-5 place-items-center rounded-full bg-brand-dark px-1.5 text-[11px] font-bold text-white">{count}</span> : null;
}

const customerLogoOnDarkSrc = '/images/brand/linksbee-logo-on-dark.png?v=2';

function BrandMark({ onDark = false, useLinksBee: _useLinksBee, href = '/home', label = 'LinksBee home', ...props }) {
    return (
        <A href={href} className="flex shrink-0 items-center rounded-lg focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-brand-dark" aria-label={label} {...props}>
            {onDark
                ? <img src="/images/brand/linksbee-logo-white.png" alt="LinksBee" width="439" height="118" className="h-9 w-auto sm:h-11" />
                : <img src="/images/brand/linksbee-logo.png" alt="LinksBee" width="512" height="171" className="-my-2 h-12 w-auto sm:h-14" />}
        </A>
    );
}

function DrawerLink({ item, path }) {
    const active = samePath(item.href, path);

    return (
        <A href={item.href} aria-current={active ? 'page' : undefined} className={`group flex items-center gap-3 rounded-xl px-2 py-2 transition-colors ${focusRing} ${active ? 'bg-brand/15' : 'hover:bg-white/[0.06]'}`}>
            <MenuMark name={item.icon} tone={item.tone} />
            <span className="min-w-0">
                <span className={`block text-[14px] font-semibold leading-5 ${active ? 'text-brand' : 'text-white group-hover:text-brand'}`}>{item.title}</span>
                {item.line ? <span className="mt-0.5 block text-[12px] leading-4 text-white/50">{item.line}</span> : null}
            </span>
        </A>
    );
}

function DrawerSection({ section, shell, path, open, onToggle }) {
    const current = inSection(section.base, path);
    const panelId = `nav-panel-${section.id}`;
    const toggleId = `nav-toggle-${section.id}`;

    return (
        <li>
            <button type="button" id={toggleId} className={rowClass(current)} aria-expanded={open} aria-controls={panelId} onClick={onToggle}>
                <span className="flex items-center gap-2.5"><ActiveDot show={current} />{section.label}</span>
                <svg className={`h-4 w-4 shrink-0 transition-transform duration-300 ${open ? 'rotate-180' : ''}`} viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" aria-hidden="true"><path d="m6 9 6 6 6-6" /></svg>
            </button>
            <div id={panelId} role="region" aria-labelledby={toggleId} inert={!open} className={`grid transition-[grid-template-rows] duration-300 ease-out motion-reduce:transition-none ${open ? 'grid-rows-[1fr]' : 'grid-rows-[0fr]'}`}>
                <div className="overflow-hidden">
                    <div className="mt-1 mb-3 ml-4 border-l-2 border-brand/30 pl-3">
                        {sectionGroups(section.id, shell).map((group, index) => (
                            <div key={group.title || index} className={group.title ? 'pt-2' : undefined}>
                                {group.title ? <p className="px-2 pb-1 text-[11px] font-bold tracking-[0.08em] text-white/40 uppercase">{group.title}</p> : null}
                                <ul>
                                    {group.items.map((item) => <li key={item.key}><DrawerLink item={item} path={path} /></li>)}
                                </ul>
                            </div>
                        ))}
                        <A href={section.all[0]} className={`mt-1 inline-flex min-h-10 items-center rounded-lg px-2 text-[14px] font-bold text-brand hover:underline ${focusRing}`}>{section.all[1]} →</A>
                    </div>
                </div>
            </div>
        </li>
    );
}

function SiteNavDrawer({ open, onClose, onOpenCart, shell, path, send }) {
    const panelRef = useRef(null);
    const closeRef = useRef(null);
    const [expanded, setExpanded] = useState(() => currentSection(path));
    const auth = shell?.auth;
    const home = path === '/' || path === '/home';
    const wishlistActive = inSection('/wishlist', path);
    const contactActive = inSection('/contact', path);

    useEffect(() => {
        setExpanded(currentSection(path));
    }, [path]);

    useEffect(() => {
        if (!open) {
            return undefined;
        }

        window.$chatwoot?.toggleBubbleVisibility?.('hide');

        const { overflow, paddingRight } = document.body.style;
        const gutter = window.innerWidth - document.documentElement.clientWidth;
        document.body.style.overflow = 'hidden';

        if (gutter > 0) {
            document.body.style.paddingRight = `${gutter}px`;
        }

        const timer = window.setTimeout(() => closeRef.current?.focus(), 50);

        function onKey(event) {
            if (event.key === 'Escape') {
                onClose();

                return;
            }

            if (event.key !== 'Tab' || !panelRef.current) {
                return;
            }

            const focusable = [...panelRef.current.querySelectorAll('a[href], button:not([disabled])')].filter((node) => !node.closest('[inert]'));
            const first = focusable[0];
            const last = focusable[focusable.length - 1];

            if (event.shiftKey && document.activeElement === first) {
                event.preventDefault();
                last?.focus();
            } else if (!event.shiftKey && document.activeElement === last) {
                event.preventDefault();
                first?.focus();
            }
        }

        document.addEventListener('keydown', onKey);

        return () => {
            window.clearTimeout(timer);
            document.removeEventListener('keydown', onKey);
            document.body.style.overflow = overflow;
            document.body.style.paddingRight = paddingRight;

            const hideChat = /^\/packages\/[^/]+\/websites(\/|$)/.test(window.location.pathname)
                || /^\/cart(\/checkout)?(\/|$)/.test(window.location.pathname)
                || /^\/orders\/[^/]+\/payment(\/|$)/.test(window.location.pathname)
                || /^\/orders\/payment(\/|$)/.test(window.location.pathname)
                || /\/(checkout|payment)(\/|$)/.test(window.location.pathname)
                || /^\/(login|register|forgot-password|reset-password)(\/|$)/.test(window.location.pathname);

            if (!hideChat) {
                window.$chatwoot?.toggleBubbleVisibility?.('show');
            }
        };
    }, [open, onClose]);

    function closeOnLink(event) {
        if (event.target.closest('a')) {
            onClose();
        }
    }

    return (
        <div className={`fixed inset-0 z-[70] ${open ? '' : 'pointer-events-none'}`} inert={!open} aria-hidden={!open}>
            <div className={`absolute inset-0 bg-[#0B0D10]/65 backdrop-blur-sm transition-opacity duration-300 motion-reduce:transition-none ${open ? 'opacity-100' : 'opacity-0'}`} onClick={() => onClose()} aria-hidden="true" />
            <aside
                ref={panelRef}
                id="site-nav-drawer"
                role="dialog"
                aria-modal="true"
                aria-label="Site navigation"
                className={`absolute top-0 right-0 nd-panel flex h-dvh w-full max-w-[420px] flex-col overflow-hidden bg-[#171B20] text-white shadow-[-30px_0_80px_-10px_rgba(0,0,0,0.7)] ring-1 ring-white/10 transition-transform duration-300 ease-[cubic-bezier(0.22,1,0.36,1)] motion-reduce:transition-none sm:rounded-l-3xl ${open ? 'translate-x-0' : 'translate-x-full'}`}
                onClick={closeOnLink}
                data-open={open}
            >
                <style>{`@keyframes nd-in{from{opacity:0;transform:translateX(24px)}to{opacity:1;transform:none}}
.nd-panel[data-open=true] .nd-list>li{animation:nd-in .5s cubic-bezier(.22,1,.36,1) both}
.nd-panel[data-open=true] .nd-list>li:nth-child(1){animation-delay:.08s}.nd-panel[data-open=true] .nd-list>li:nth-child(2){animation-delay:.13s}.nd-panel[data-open=true] .nd-list>li:nth-child(3){animation-delay:.18s}.nd-panel[data-open=true] .nd-list>li:nth-child(4){animation-delay:.23s}.nd-panel[data-open=true] .nd-list>li:nth-child(5){animation-delay:.28s}.nd-panel[data-open=true] .nd-list>li:nth-child(6){animation-delay:.33s}.nd-panel[data-open=true] .nd-list>li:nth-child(n+7){animation-delay:.38s}
@media (prefers-reduced-motion:reduce){.nd-panel .nd-list>li{animation:none!important}}`}</style>
                <div className="pointer-events-none absolute inset-x-0 top-0 h-[3px] bg-gradient-to-r from-brand via-[#FF8A5C] to-brand" aria-hidden="true" />
                <div className="pointer-events-none absolute inset-0 [mask-image:radial-gradient(ellipse_at_top_right,#000_0%,transparent_55%)]" style={{ backgroundImage: "url(\"data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='28' height='48' viewBox='0 0 28 48'%3E%3Cpath d='M14 0l14 8v16l-14 8L0 24V8z M14 32l14 8v16 M14 32L0 40v16' fill='none' stroke='%23FF510A' stroke-opacity='.28' stroke-width='1'/%3E%3C/svg%3E\")", backgroundSize: '28px 48px' }} aria-hidden="true" />
                <div className="pointer-events-none absolute -top-24 -right-24 h-64 w-64 rounded-full bg-brand/25 blur-3xl" aria-hidden="true" />
                <div className="pointer-events-none absolute -bottom-24 -left-20 h-64 w-64 rounded-full bg-brand/15 blur-3xl" aria-hidden="true" />
                <div className="relative flex items-center justify-between gap-3 border-b border-white/10 px-5 py-4">
                    <BrandMark onDark href="/home" label="LinksBee home" />
                    <button ref={closeRef} type="button" className={`grid h-11 w-11 shrink-0 place-items-center rounded-full border border-white/15 bg-white/5 text-white transition hover:rotate-90 hover:border-brand hover:bg-brand motion-reduce:hover:rotate-0 ${focusRing}`} aria-label="Close menu" onClick={() => onClose()}>
                        <svg className="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6 6 18" /></svg>
                    </button>
                </div>

                <nav className="relative flex-1 overflow-y-auto overscroll-contain px-4 py-5" aria-label="Primary">
                    <p className="px-3 pb-2 text-[11px] font-bold tracking-[0.16em] text-white/35 uppercase">Menu</p>
                    <ul className="nd-list flex flex-col gap-1">
                        <li>
                            <A href="/" className={rowClass(home)} aria-current={home ? 'page' : undefined}>
                                <span className="flex items-center gap-2.5"><ActiveDot show={home} />Home</span>
                            </A>
                        </li>
                        {navSections.map((section) => (
                            <DrawerSection key={section.id} section={section} shell={shell} path={path} open={expanded === section.id} onToggle={() => setExpanded((value) => (value === section.id ? null : section.id))} />
                        ))}
                        <li>
                            <A href="/contact" className={rowClass(contactActive)} aria-current={contactActive ? 'page' : undefined}>
                                <span className="flex items-center gap-2.5"><ActiveDot show={contactActive} />Contact Us</span>
                            </A>
                        </li>
                    </ul>

                    <div className="mt-5 grid grid-cols-2 gap-2 border-t border-white/10 pt-5">
                        <A href="/wishlist" aria-current={wishlistActive ? 'page' : undefined} className={`flex min-h-14 items-center justify-between gap-2 rounded-2xl border px-4 text-[15px] font-semibold transition-colors ${focusRing} ${wishlistActive ? 'border-brand bg-brand/15 text-white' : 'border-white/10 bg-white/[0.04] hover:border-brand/60 hover:bg-white/[0.08]'}`} aria-label={`Wishlist${shell?.wishlistCount ? `, ${shell.wishlistCount} saved` : ''}`}>
                            <span className="flex items-center gap-2"><span aria-hidden="true">♡</span>Wishlist</span>
                            <CountBadge count={shell?.wishlistCount || 0} />
                        </A>
                        <button type="button" className={`flex min-h-14 items-center justify-between gap-2 rounded-2xl border border-white/10 bg-white/[0.04] px-4 text-[15px] font-semibold transition-colors hover:border-brand/60 hover:bg-white/[0.08] ${focusRing}`} aria-label={`Cart, ${shell?.cartCount || 0} items`} onClick={onOpenCart}>
                            <span className="flex items-center gap-2"><CartIcon />Cart</span>
                            <CountBadge count={shell?.cartCount || 0} />
                        </button>
                    </div>
                </nav>

                <div className="relative border-t border-white/10 bg-black/20 px-5 pt-4 pb-[max(1rem,env(safe-area-inset-bottom))] backdrop-blur-sm">
                    {auth ? (
                        <div className="flex flex-col gap-2">
                            <p className="flex items-center gap-3 px-1 pb-1">
                                <span className="grid h-10 w-10 place-items-center rounded-full bg-gradient-to-br from-brand to-[#FF8A5C] text-[15px] font-bold text-white" aria-hidden="true">{(auth.name || '?').trim().charAt(0).toUpperCase()}</span>
                                <span className="min-w-0 truncate text-[15px] font-bold">{auth.name}</span>
                            </p>
                            <A href="/customer/dashboard" className="btn-primary w-full">My Dashboard</A>
                            {shell?.logoutHref ? <button type="button" className="inline-flex min-h-11 w-full items-center justify-center rounded-full border border-white/20 font-bold text-white transition hover:border-brand hover:text-brand" onClick={() => { onClose(); send(shell.logoutHref, 'POST', {}); }}>Logout</button> : null}
                        </div>
                    ) : (
                        <div className="grid grid-cols-2 gap-2">
                            <A href="/login" className="inline-flex min-h-11 w-full items-center justify-center rounded-full border border-white/20 font-bold text-white transition hover:border-brand hover:text-brand" aria-current={path === '/login' ? 'page' : undefined}>Login</A>
                            <A href="/customer/dashboard" className="btn-primary w-full">My Dashboard</A>
                        </div>
                    )}
                </div>
            </aside>
        </div>
    );
}

function CartIcon() {
    return <svg className="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.75" strokeLinejoin="round" aria-hidden="true"><path d="M6 7h15l-1.5 9h-12Z" /><path d="M6 7 5 4H2" /><circle cx="9" cy="20" r="1.25" fill="currentColor" stroke="none" /><circle cx="18" cy="20" r="1.25" fill="currentColor" stroke="none" /></svg>;
}

export function PublicChrome({ shell, path, view, flash, send, children }) {
    const menuButtonRef = useRef(null);
    const [menuOpen, setMenuOpen] = useState(false);
    const [scrolled, setScrolled] = useState(false);

    useEffect(() => {
        const onScroll = () => setScrolled(window.scrollY > 8);
        onScroll();
        window.addEventListener('scroll', onScroll, { passive: true });

        return () => window.removeEventListener('scroll', onScroll);
    }, []);
    const [cartOpen, setCartOpen] = useState(Boolean(flash?.open_cart));

    useEffect(() => {
        if (flash?.open_cart) {
            setCartOpen(true);
        }
    }, [flash?.open_cart]);

    useEffect(() => {
        setMenuOpen(false);
    }, [path]);

    const closeMenu = useCallback((restoreFocus = true) => {
        setMenuOpen(false);

        if (restoreFocus) {
            menuButtonRef.current?.focus();
        }
    }, []);

    const accountPage = accountViews.has(view);
    const registerPage = view === 'auth.register' || path === '/register' || path === '/register/';
    const authPage = view === 'auth.login' || view === 'auth.register' || view === 'auth.forgot-password' || view === 'auth.reset-password'
        || path === '/login' || path === '/login/'
        || path === '/register' || path === '/register/'
        || path === '/forgot-password' || path === '/forgot-password/'
        || path.startsWith('/reset-password/');
    const settings = shell?.settings || {};
    const websiteName = accountPage ? 'BacklinkPro' : (settings.websiteName || 'BacklinkPro');

    useEffect(() => {
        const root = document.documentElement;

        if (accountPage) {
            root.style.setProperty('--color-brand', '#FF4917');
            root.style.setProperty('--color-brand-dark', '#D63A10');
            root.style.setProperty('--color-navy', '#111111');
            root.style.removeProperty('--site-accent');
            root.style.removeProperty('--site-bg');
            root.style.removeProperty('--site-text');
            document.body.style.backgroundColor = '';
            document.body.style.color = '';
            document.body.style.backgroundImage = '';
            document.body.style.backgroundRepeat = '';
            document.body.style.backgroundSize = '';
            document.body.style.backgroundPosition = '';
            document.body.style.backgroundAttachment = '';

            return undefined;
        }

        const theme = settings.theme;

        if (theme) {
            root.style.setProperty('--color-brand', theme.button);
            root.style.setProperty('--color-brand-dark', theme.secondary);
            root.style.setProperty('--color-navy', theme.primary);
            root.style.setProperty('--site-accent', theme.accent);
            root.style.setProperty('--site-bg', theme.background);
            root.style.setProperty('--site-text', theme.text);
            document.body.style.backgroundColor = theme.background || '';
            document.body.style.color = theme.text || '';
        }

        if (settings.wallpaperUrl) {
            document.body.style.backgroundImage = `url("${settings.wallpaperUrl}")`;
            document.body.style.backgroundRepeat = 'no-repeat';
            document.body.style.backgroundSize = 'cover';
            document.body.style.backgroundPosition = settings.wallpaperCssPosition || 'center center';
            document.body.style.backgroundAttachment = 'fixed';
        } else {
            document.body.style.backgroundImage = '';
        }

        {
            let icon = document.querySelector('link[rel="icon"]');

            if (!icon) {
                icon = document.createElement('link');
                icon.rel = 'icon';
                document.head.appendChild(icon);
            }

            icon.type = 'image/png';
            icon.href = '/images/brand/linksbee-favicon.png';
        }

        return undefined;
    }, [accountPage, settings]);

    return (
        <div className={`min-h-screen ${accountPage ? 'customer-account-shell bg-[#FFF8F4]' : 'bg-white'}`}>
            {accountPage ? <AccountSidebar send={send} path={path} shell={shell} /> : null}
            <div className={accountPage ? 'customer-account-canvas min-h-screen md:pl-[4.5rem] lg:pl-64' : undefined}>
            <header className={`sticky top-0 z-50 overflow-hidden border-b border-white/10 bg-[#171B20] transition-[box-shadow,background-color] duration-300 ${scrolled ? "bg-[#171B20]/90 shadow-[0_12px_34px_-14px_rgba(0,0,0,0.8)] backdrop-blur-xl" : ""}`}>
                {/* dot grain, fading toward the centre */}
                <div className="pointer-events-none absolute inset-0 opacity-[.5] [mask-image:linear-gradient(90deg,#000_0%,transparent_30%,transparent_70%,#000_100%)]" style={{ backgroundImage: "url(\"data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='28' height='48' viewBox='0 0 28 48'%3E%3Cpath d='M14 0l14 8v16l-14 8L0 24V8z M14 32l14 8v16 M14 32L0 40v16' fill='none' stroke='%23FF510A' stroke-opacity='.22' stroke-width='1'/%3E%3C/svg%3E\")", backgroundSize: '28px 48px' }} aria-hidden="true" />
                {/* orange glows */}
                <div className="pointer-events-none absolute -left-16 top-1/2 h-28 w-72 -translate-y-1/2 rounded-full bg-brand/25 blur-3xl" aria-hidden="true" />
                <div className="pointer-events-none absolute -right-20 -top-10 h-28 w-72 rounded-full bg-brand/20 blur-3xl" aria-hidden="true" />
                {/* top brand strip */}
                <div className="pointer-events-none absolute inset-x-0 top-0 h-[3px] bg-gradient-to-r from-brand via-[#FF8A5C] to-brand" aria-hidden="true" />
                {/* scanning light along the bottom */}
                <div className="nav-scan pointer-events-none absolute bottom-0 h-px w-1/3 bg-gradient-to-r from-transparent via-brand to-transparent" aria-hidden="true" />
                <style>{`@keyframes nav-scan{from{left:-33%}to{left:100%}}.nav-scan{animation:nav-scan 6s linear infinite}
@keyframes nav-border{to{--nav-a:360deg}}
@property --nav-a{syntax:'<angle>';inherits:false;initial-value:0deg}
.nav-pill{position:relative;background:linear-gradient(180deg,rgba(255,255,255,.07),rgba(255,255,255,.02));box-shadow:inset 0 1px 0 rgba(255,255,255,.08),0 18px 40px -22px rgba(0,0,0,.9)}
.nav-pill::before{content:"";position:absolute;inset:0;border-radius:inherit;padding:1px;background:conic-gradient(from var(--nav-a),rgba(255,81,10,.9),rgba(255,255,255,.08) 25%,rgba(255,255,255,.08) 50%,rgba(255,138,92,.8) 70%,rgba(255,255,255,.08) 85%,rgba(255,81,10,.9));-webkit-mask:linear-gradient(#000 0 0) content-box,linear-gradient(#000 0 0);-webkit-mask-composite:xor;mask-composite:exclude;animation:nav-border 8s linear infinite;pointer-events:none}
@media (prefers-reduced-motion:reduce){.nav-scan{animation:none;left:33%}.nav-pill::before{animation:none}}`}</style>
                <div className="relative mx-auto max-w-[1440px] px-3 sm:px-5 lg:px-8">
                <div className={accountPage
                    ? `flex items-center justify-end gap-2 sm:gap-3 ${scrolled ? 'py-1.5' : 'py-2.5'}`
                    : `nav-pill mx-auto my-2.5 flex items-center justify-between gap-3 rounded-[22px] px-3 transition-[padding] duration-300 sm:px-4 ${scrolled ? 'py-1.5' : 'py-2.5'}`}>
                    {accountPage ? null : (
                        <span className="relative pl-1 drop-shadow-[0_6px_18px_rgba(255,81,10,0.35)]">
                            <BrandMark onDark />
                        </span>
                    )}
                    <div className="flex items-center gap-2 sm:gap-3">
                        <button type="button" className={`group relative grid h-11 w-11 place-items-center rounded-full border border-white/15 bg-white/5 text-white shadow-sm transition hover:-translate-y-0.5 hover:border-brand hover:bg-brand hover:text-white hover:shadow-[0_10px_24px_-10px_var(--color-brand)] motion-reduce:hover:translate-y-0 ${focusRing}`} aria-label={`Cart, ${shell?.cartCount || 0} items`} onClick={() => setCartOpen(true)}>
                            <CartIcon />
                            {shell?.cartCount > 0 ? <span className="absolute -top-1 -right-1 grid h-5 min-w-5 place-items-center rounded-full bg-gradient-to-br from-brand to-brand-dark px-1 text-[11px] font-bold text-white ring-2 ring-[#171B20]">{shell.cartCount}</span> : null}
                        </button>
                        <button
                            ref={menuButtonRef}
                            type="button"
                            className={`group relative inline-flex h-11 items-center gap-3 overflow-hidden rounded-full border border-white/15 bg-white/5 py-1 pr-1 pl-1 text-[14px] font-bold text-white shadow-[0_10px_24px_-12px_rgba(0,0,0,0.6)] transition hover:-translate-y-0.5 hover:shadow-[0_14px_28px_-12px_var(--color-brand)] active:scale-[0.96] motion-reduce:hover:translate-y-0 sm:pl-5 ${focusRing}`}
                            aria-label="Open menu"
                            aria-haspopup="dialog"
                            aria-expanded={menuOpen}
                            aria-controls="site-nav-drawer"
                            onClick={() => setMenuOpen(true)}
                        >
                            {/* orange wash that sweeps in from the left on hover */}
                            <span className="pointer-events-none absolute inset-0 -translate-x-full rounded-full bg-gradient-to-r from-brand to-brand-dark transition-transform duration-500 ease-out group-hover:translate-x-0 motion-reduce:transition-none" aria-hidden="true" />
                            {/* label rolls up to reveal a second copy */}
                            <span className="relative hidden h-5 overflow-hidden sm:block">
                                <span className="flex flex-col transition-transform duration-300 group-hover:-translate-y-5 motion-reduce:transition-none">
                                    <span className="h-5 leading-5">Menu</span>
                                    <span className="h-5 leading-5" aria-hidden="true">Menu</span>
                                </span>
                            </span>
                            {/* staggered bars in a white disc: align on hover, become an X while open */}
                            <span className="relative grid h-9 w-9 place-items-center rounded-full bg-white text-[#111111] transition-transform duration-500 group-hover:rotate-180 motion-reduce:transition-none" aria-hidden="true">
                                <span className="relative block h-3.5 w-[18px]">
                                    <span className={`absolute right-0 h-[2.5px] rounded-full bg-current transition-all duration-300 ${menuOpen ? 'top-1/2 w-full -translate-y-1/2 rotate-45' : 'top-0 w-[60%] group-hover:w-full'}`} />
                                    <span className={`absolute right-0 top-1/2 h-[2.5px] -translate-y-1/2 rounded-full bg-brand transition-all duration-300 ${menuOpen ? 'w-0 opacity-0' : 'w-full'}`} />
                                    <span className={`absolute right-0 h-[2.5px] rounded-full bg-current transition-all duration-300 ${menuOpen ? 'top-1/2 w-full -translate-y-1/2 -rotate-45' : 'bottom-0 w-[80%] group-hover:w-full'}`} />
                                </span>
                            </span>
                        </button>
                    </div>
                </div>
                </div>
            </header>
            <SiteNavDrawer
                open={menuOpen}
                onClose={closeMenu}
                onOpenCart={() => { closeMenu(false); setCartOpen(true); }}
                shell={shell}
                path={path}
                send={send}
            />
            <WelcomeGreeting name={flash?.welcome} cartCount={shell?.cartCount} />
            {accountPage ? <AccountLayout send={send} path={path} shell={shell}>{children}</AccountLayout> : <main>{children}</main>}
            {view === 'customer.pages.contact' || accountPage || authPage ? null : <Testimonials />}
            {view === 'customer.pages.contact' || authPage || accountPage ? null : <CountryBrowser countries={shell?.countries || []} />}
            {authPage || accountPage ? null : <SiteFooter shell={shell} />}
            <CartDrawer open={cartOpen} shell={shell} send={send} onClose={() => setCartOpen(false)} />
            {accountPage ? null : <CookieBanner />}
            {accountPage && view !== 'orders.payment' ? <SavedCouponDialog popup={flash?.saved_coupon_popup} /> : null}
            </div>
        </div>
    );
}

function SiteFooter({ shell, classic = false }) {
    const company = companyLines(shell?.settings);

    if (classic) {
        const link = 'group inline-flex min-h-10 items-center gap-2 text-[15px] text-[#D5DCE3] transition-colors hover:text-white focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-white';
        const services = [
            ['Guest Post', '/services/guest-post'],
            ['Niche Edit', '/sites/link-insertions-niche-edits'],
            ['Contextual Link', '/services/contextual-link'],
            ['Text Link', '/services/text-link'],
        ];
        const explore = [
            ['Publisher list', '/publishers'],
            ['Niches', '/niches'],
            ['Sites', '/sites'],
            ['Packages', '/packages'],
        ];
        const discover = [
            ['SEO Tools', '/tools'],
            ['Browse by Country', '/#countries'],
            ['About LinksBee', '/#about'],
            ['Contact', '/contact'],
        ];
        const legal = [
            ['Return & Refund Policy', '/return-refund-policy'],
            ['Terms & Conditions', '/terms-and-conditions'],
            ['Privacy Policy', '/privacy-policy'],
            ['FAQ', '/faq'],
        ];
        

        return (
            <footer className="relative isolate overflow-hidden border-t-4 border-brand bg-[#111111] text-white">
                <style>{`@keyframes ft-line{from{background-position:0 0}to{background-position:200% 0}}.ft-line{background:linear-gradient(90deg,transparent,var(--color-brand),#FF8A5C,transparent);background-size:200% 100%;animation:ft-line 6s linear infinite}.ft-h{position:relative;padding-bottom:.6rem}.ft-h::after{content:"";position:absolute;left:0;bottom:0;width:28px;height:3px;border-radius:9px;background:linear-gradient(90deg,var(--color-brand),#FF8A5C)}@media (prefers-reduced-motion:reduce){.ft-line{animation:none}}`}</style>
                <div className="ft-line pointer-events-none absolute inset-x-0 top-0 h-[2px]" aria-hidden="true" />
                <div className="pointer-events-none absolute inset-0 [mask-image:radial-gradient(ellipse_at_top_right,#000_0%,transparent_50%)]" style={{ backgroundImage: "url(\"data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='28' height='48' viewBox='0 0 28 48'%3E%3Cpath d='M14 0l14 8v16l-14 8L0 24V8z M14 32l14 8v16 M14 32L0 40v16' fill='none' stroke='%23FF510A' stroke-opacity='.25' stroke-width='1'/%3E%3C/svg%3E\")", backgroundSize: '28px 48px' }} aria-hidden="true" />
                <div className="pointer-events-none absolute -right-24 -bottom-24 h-80 w-80 rounded-full bg-brand/15 blur-3xl" aria-hidden="true" />
                <p className="pointer-events-none absolute inset-x-0 bottom-14 text-center font-display text-[18vw] leading-none font-black tracking-tighter text-white/[0.025] select-none" aria-hidden="true">LinksBee</p>
                <div className="w-full bg-[radial-gradient(ellipse_at_0%_0%,rgba(255,73,23,0.16),transparent_34%)] relative px-4 pt-16 pb-12 lg:px-6 lg:pt-20">
                    <div className="grid gap-8 md:grid-cols-2 lg:grid-cols-[minmax(300px,1.3fr)_repeat(3,minmax(0,1fr))] lg:gap-x-8">
                        <div>
                            <A href="/home" className="inline-flex items-center gap-2.5 rounded-xl focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-white">
                                <BrandMark onDark />
                            </A>
                            <p className="mt-5 max-w-[32ch] text-[15px] leading-7 text-[#D5DCE3]">Backlinks on real publisher websites, placed and verified by our SEO team.</p>
                        </div>
                        <nav aria-label="Services">
                            <h2 className="ft-h text-brand uppercase">Services</h2>
                            <ul className="mt-4">
                                {services.map(([label, href]) => <li key={href}><A href={href} className={link}><span className="h-px w-3 bg-brand/70 transition-all group-hover:w-5" aria-hidden="true" />{label}</A></li>)}
                            </ul>
                        </nav>
                        <nav aria-label="Explore">
                            <h2 className="ft-h text-brand uppercase">Explore</h2>
                            <ul className="mt-4">
                                {explore.map(([label, href]) => <li key={href}><A href={href} className={link}><span className="h-px w-3 bg-brand/70 transition-all group-hover:w-5" aria-hidden="true" />{label}</A></li>)}
                            </ul>
                        </nav>
                        <nav aria-label="Discover">
                            <h2 className="ft-h text-brand uppercase">Discover</h2>
                            <ul className="mt-4">
                                {discover.map(([label, href]) => <li key={href}><A href={href} className={link}><span className="h-px w-3 bg-brand/70 transition-all group-hover:w-5" aria-hidden="true" />{label}</A></li>)}
                            </ul>
                        </nav>
                    </div>
                    <div className="mt-12 flex flex-col gap-6 rounded-2xl border border-white/10 bg-gradient-to-r from-white/[0.06] to-brand/[0.08] px-6 py-5 shadow-[0_24px_60px_-30px_rgba(255,81,10,0.55)] backdrop-blur-sm lg:flex-row lg:items-center lg:justify-between">
                        <ul className="flex flex-1 flex-col gap-5 text-sm leading-6 text-[#D5DCE3] md:flex-row md:flex-wrap md:items-center md:gap-x-10">
                                <li className="flex items-center gap-3"><span className="grid h-9 w-9 shrink-0 place-items-center rounded-xl border border-brand/30 bg-brand/10 text-brand" aria-hidden="true"><svg viewBox="0 0 24 24" className="h-4 w-4" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round"><path d="M12 21s-7-6.2-7-11.5a7 7 0 0 1 14 0C19 14.8 12 21 12 21z" /><circle cx="12" cy="9.5" r="2.5" /></svg></span><address className="not-italic"><span className="font-semibold text-white">Prime One Global (PVT) LTD.</span>, #146B, Goodshed Road, Thonikkal, Vavuniya, NP, Sri Lanka</address></li>
                            </ul>
                            <A href="/contact" className="btn-primary shrink-0">Contact the team</A>
                    </div>
                </div>
                <div className="relative border-t border-white/10 bg-black/30 px-4 py-5 lg:px-6">
                    <div className="flex flex-wrap items-center justify-between gap-3 text-sm text-[#B8C2CC]">
                        <p>© {new Date().getFullYear()} BacklinkPro</p>
                        <nav aria-label="Legal">
                            <ul className="flex flex-wrap gap-x-5 gap-y-2">
                                {legal.map(([label, href]) => <li key={href}><A href={href} className="transition-colors hover:text-brand">{label}</A></li>)}
                            </ul>
                        </nav>
                    </div>
                </div>
            </footer>
        );
    }

    const settings = shell?.settings || {};
    const link = 'group inline-flex min-h-10 items-center gap-2 text-[15px] text-[#D5DCE3] transition-colors hover:text-white focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-white';
    const services = [
        ['Guest Post', '/services/guest-post'],
        ['Niche Edit', '/sites/link-insertions-niche-edits'],
        ['Contextual Link', '/services/contextual-link'],
        ['Text Link', '/services/text-link'],
    ];
    const explore = [
        ['Publisher list', '/publishers'],
        ['Niches', '/niches'],
        ['Sites', '/sites'],
        ['Packages', '/packages'],
    ];
    const discover = [
        ['SEO Tools', '/tools'],
        ['Browse by Country', '/#countries'],
        ['About LinksBee', '/#about'],
        ['Contact', '/contact'],
    ];
    const legal = [
        ['Return & Refund Policy', '/return-refund-policy'],
        ['Terms & Conditions', '/terms-and-conditions'],
        ['Privacy Policy', '/privacy-policy'],
        ['FAQ', '/faq'],
    ];
    
    const websiteName = settings.websiteName || 'BacklinkPro';
    const accent = settings.theme?.accent;

    return (
        <footer className="relative isolate overflow-hidden border-t-4 border-brand bg-[#111111] text-white" style={accent ? { borderColor: accent } : undefined}>
                <style>{`@keyframes ft-line{from{background-position:0 0}to{background-position:200% 0}}.ft-line{background:linear-gradient(90deg,transparent,var(--color-brand),#FF8A5C,transparent);background-size:200% 100%;animation:ft-line 6s linear infinite}.ft-h{position:relative;padding-bottom:.6rem}.ft-h::after{content:"";position:absolute;left:0;bottom:0;width:28px;height:3px;border-radius:9px;background:linear-gradient(90deg,var(--color-brand),#FF8A5C)}@media (prefers-reduced-motion:reduce){.ft-line{animation:none}}`}</style>
                <div className="ft-line pointer-events-none absolute inset-x-0 top-0 h-[2px]" aria-hidden="true" />
                <div className="pointer-events-none absolute inset-0 [mask-image:radial-gradient(ellipse_at_top_right,#000_0%,transparent_50%)]" style={{ backgroundImage: "url(\"data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='28' height='48' viewBox='0 0 28 48'%3E%3Cpath d='M14 0l14 8v16l-14 8L0 24V8z M14 32l14 8v16 M14 32L0 40v16' fill='none' stroke='%23FF510A' stroke-opacity='.25' stroke-width='1'/%3E%3C/svg%3E\")", backgroundSize: '28px 48px' }} aria-hidden="true" />
                <div className="pointer-events-none absolute -right-24 -bottom-24 h-80 w-80 rounded-full bg-brand/15 blur-3xl" aria-hidden="true" />
                <p className="pointer-events-none absolute inset-x-0 bottom-14 text-center font-display text-[18vw] leading-none font-black tracking-tighter text-white/[0.025] select-none" aria-hidden="true">LinksBee</p>
            <div className="w-full bg-[radial-gradient(ellipse_at_0%_0%,rgba(255,73,23,0.16),transparent_34%)] relative px-4 pt-16 pb-12 lg:px-6 lg:pt-20">
                <div className="grid gap-8 md:grid-cols-2 lg:grid-cols-[minmax(300px,1.3fr)_repeat(3,minmax(0,1fr))] lg:gap-x-8">
                    <div>
                        <A href="/home" className="inline-flex items-center gap-2.5 rounded-xl focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-white">
                            <BrandMark onDark />
                        </A>
                        <p className="mt-5 max-w-[32ch] text-[15px] leading-7 text-[#D5DCE3]">{settings.footerDescription || 'Backlinks on real publisher websites, placed and verified by our SEO team.'}</p>
                    </div>
                    <nav aria-label="Services">
                        <h2 className="ft-h text-brand uppercase">Services</h2>
                        <ul className="mt-4">
                            {services.map(([label, href]) => <li key={href}><A href={href} className={link}><span className="h-px w-3 bg-brand/70 transition-all group-hover:w-5" aria-hidden="true" />{label}</A></li>)}
                        </ul>
                    </nav>
                    <nav aria-label="Explore">
                        <h2 className="ft-h text-brand uppercase">Explore</h2>
                        <ul className="mt-4">
                            {explore.map(([label, href]) => <li key={href}><A href={href} className={link}><span className="h-px w-3 bg-brand/70 transition-all group-hover:w-5" aria-hidden="true" />{label}</A></li>)}
                        </ul>
                    </nav>
                    <nav aria-label="Discover">
                        <h2 className="ft-h text-brand uppercase">Discover</h2>
                        <ul className="mt-4">
                            {discover.map(([label, href]) => <li key={href}><A href={href} className={link}><span className="h-px w-3 bg-brand/70 transition-all group-hover:w-5" aria-hidden="true" />{label}</A></li>)}
                        </ul>
                    </nav>
                </div>
                <div className="mt-12 flex flex-col gap-6 rounded-2xl border border-white/10 bg-gradient-to-r from-white/[0.06] to-brand/[0.08] px-6 py-5 shadow-[0_24px_60px_-30px_rgba(255,81,10,0.55)] backdrop-blur-sm lg:flex-row lg:items-center lg:justify-between">
                    <ul className="flex flex-1 flex-col gap-5 text-sm leading-6 text-[#D5DCE3] md:flex-row md:flex-wrap md:items-center md:gap-x-10">
                            <li className="flex items-center gap-3"><span className="grid h-9 w-9 shrink-0 place-items-center rounded-xl border border-brand/30 bg-brand/10 text-brand" aria-hidden="true"><svg viewBox="0 0 24 24" className="h-4 w-4" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round"><path d="M12 21s-7-6.2-7-11.5a7 7 0 0 1 14 0C19 14.8 12 21 12 21z" /><circle cx="12" cy="9.5" r="2.5" /></svg></span><address className="not-italic"><span className="font-semibold text-white">{settings.companyName || 'BacklinkPro'}</span>, {settings.address || ''}, {[settings.city, settings.state, settings.postalCode].filter(Boolean).join(', ')}, {settings.country || ''}</address></li>
                            {settings.companyEmail ? <li className="flex items-center gap-3"><span className="grid h-9 w-9 shrink-0 place-items-center rounded-xl border border-brand/30 bg-brand/10 text-brand" aria-hidden="true"><svg viewBox="0 0 24 24" className="h-4 w-4" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round"><rect x="3" y="5" width="18" height="14" rx="2" /><path d="m3 7 9 6 9-6" /></svg></span><a href={`mailto:${settings.companyEmail}`} className="hover:text-white">{settings.companyEmail}</a></li> : null}
                            {settings.phoneNumber ? <li className="flex items-center gap-3"><span className="grid h-9 w-9 shrink-0 place-items-center rounded-xl border border-brand/30 bg-brand/10 text-brand" aria-hidden="true"><svg viewBox="0 0 24 24" className="h-4 w-4" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round"><path d="M22 16.9v3a2 2 0 0 1-2.2 2 19.8 19.8 0 0 1-8.6-3.1 19.5 19.5 0 0 1-6-6A19.8 19.8 0 0 1 2.1 4.2 2 2 0 0 1 4.1 2h3a2 2 0 0 1 2 1.7c.1.9.4 1.8.7 2.7a2 2 0 0 1-.5 2.1L8 9.8a16 16 0 0 0 6 6l1.3-1.3a2 2 0 0 1 2.1-.4c.9.3 1.8.6 2.7.7a2 2 0 0 1 1.7 2z" /></svg></span><a href={`tel:${settings.phoneNumber}`} className="hover:text-white">{settings.phoneNumber}</a></li> : null}
                        </ul>
                        <A href="/contact" className="btn-primary shrink-0">Contact the team</A>
                </div>
                {settings.footerHtml ? <div className="mt-8 max-w-3xl text-sm leading-7 text-[#D5DCE3]" dangerouslySetInnerHTML={{ __html: settings.footerHtml }} /> : null}
            </div>
            <div className="relative border-t border-white/10 bg-black/30 px-4 py-5 lg:px-6">
                <div className="flex flex-wrap items-center justify-between gap-3 text-sm text-[#B8C2CC]">
                    <p>{settings.footerCopyright || settings.copyright || `© ${new Date().getFullYear()} ${websiteName}`}</p>
                    <nav aria-label="Legal">
                        <ul className="flex flex-wrap gap-x-5 gap-y-2">
                            {legal.map(([label, href]) => <li key={href}><A href={href} className="transition-colors hover:text-brand">{label}</A></li>)}
                        </ul>
                    </nav>
                </div>
            </div>
        </footer>
    );
}

const accountViews = new Set([
    'customer.dashboard',
    'customer.profile',
    'customer.wallet',
    'customer.payment-methods',
    'customer.payment-history',
    'customer.invoices',
    'customer.addresses',
    'customer.saved-websites',
    'customer.coupons',
    'customer.notifications',
    'customer.projects',
    'customer.backlinks',
    'customer.reports',
    'customer.websites',
    'customer.services',
    'orders.order-history',
    'orders.order-detail',
    'orders.cart',
    'orders.checkout',
    'orders.payment',
    'orders.thanks',
]);

const accountLinks = [
    ['Dashboard', '/customer/dashboard', 'M3 12a9 9 0 1 1 18 0v6H3z M12 12l4-4'],
    ['Invoices', '/customer/invoices', 'M6 3h9l4 4v14H6z M9 12h7m-7 4h7'],
    ['Service orders', '/orders', 'M3 8h18v13H3z M7 8l2-5h6l2 5m-5 0v5'],
    ['Available coupons', '/customer/coupons', 'M4 7h16v10H4z M8 7v10 M4 12h4'],
    ['Addresses', '/customer/addresses', 'M3 10l9-7 9 7v11H3z M9 21v-7h6v7'],
    ['Notifications', '/customer/notifications', 'M5 17h14l-2-3V9a5 5 0 0 0-10 0v5z M10 21h4'],
    ['Payment methods', '/customer/payment-methods', 'M3 5h18v14H3z M3 10h18 M6 15h4'],
    ['Account details', '/customer/profile', 'M3 5h18v14H3z M8 10h2m-3 5h4m3-5h4m-4 5h4'],
    ['Security settings', '/customer/profile#security-settings', 'M6 10h12v11H6z M8 10V7a4 4 0 0 1 8 0v3 M12 14v3'],
];

function accountActive(href, path) {
    if (href.includes('#')) {
        return false;
    }

    if (href === '/orders') {
        return path === '/orders' || /^\/orders\/[^/]+$/.test(path) || /^\/orders\/[^/]+\/(payment|thanks)$/.test(path);
    }

    return path === href;
}

function AccountIcon({ d }) {
    return <svg className="size-[18px] shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.8" strokeLinecap="round" strokeLinejoin="round" aria-hidden="true"><path d={d} /></svg>;
}

const logoutIcon = 'M10 4H4v16h6m4-12 4 4-4 4m4-4H8';

function AccountTile({ d, active, tone = 'light' }) {
    const dark = tone === 'dark';

    return (
        <span className={`grid size-8 shrink-0 place-items-center rounded-lg transition-all duration-200 ${dark
            ? (active ? 'bg-[#FF4917] text-white shadow-[0_6px_14px_-4px_rgba(255,73,23,0.65)]' : 'bg-white/[0.08] text-[#9BB3C8] group-hover:bg-white/[0.14] group-hover:text-white')
            : (active ? 'bg-white/20 text-white' : 'bg-[#F2F3F5] text-[#3A4048] group-hover:bg-white group-hover:text-brand-dark group-hover:shadow-sm')
        }`} aria-hidden="true">
            <AccountIcon d={d} />
        </span>
    );
}

function accountItemClass(active, compact, tone = 'light') {
    const dark = tone === 'dark';
    const base = `group relative flex min-h-11 items-center gap-3 rounded-xl text-[14px] transition-all duration-200 focus-visible:outline-2 focus-visible:outline-offset-2 motion-reduce:transition-none ${dark ? 'focus-visible:outline-[#FF4917]' : 'focus-visible:outline-brand-dark'}`;
    const shape = compact
        ? 'shrink-0 whitespace-nowrap py-1.5 pr-4 pl-1.5'
        : 'w-full py-1.5 pr-3 pl-1.5 md:max-lg:justify-center md:max-lg:px-1.5 lg:justify-start';
    const state = dark
        ? (active
            ? 'bg-gradient-to-r from-[#FF4917]/22 via-[#FF4917]/10 to-white/[0.04] font-semibold text-white ring-1 ring-[#FF4917]/35 shadow-[0_10px_22px_-14px_rgba(255,73,23,0.65)] before:absolute before:inset-y-2 before:left-0 before:w-1 before:rounded-full before:bg-[#FF4917]'
            : 'font-medium text-[#B8C9D8] hover:bg-white/[0.08] hover:text-white')
        : (active
            ? 'bg-gradient-to-r from-brand-dark to-[#A8300C] font-semibold text-white shadow-[0_8px_20px_-8px_rgba(214,58,16,0.7)]'
            : `font-medium text-[#2A2F35] hover:bg-[#FFF1EC] hover:text-[#A8300C] ${compact ? '' : 'lg:hover:translate-x-1 motion-reduce:lg:hover:translate-x-0'}`);

    return `${base} ${shape} ${state}`;
}

function unreadNotifications(shell) {
    const count = Number(shell?.unreadNotifications || 0);

    return Number.isFinite(count) && count > 0 ? count : 0;
}

function NotificationCount({ count, compact = false }) {
    const label = count > 99 ? '99+' : String(count);

    return (
        <span className={`inline-flex min-w-5 items-center justify-center rounded-full bg-[#FF4917] px-1.5 py-0.5 text-[11px] font-semibold leading-none text-white ${compact ? '' : 'ml-auto md:max-lg:absolute md:max-lg:top-1.5 md:max-lg:right-1.5'}`} aria-label={`${count} unread notifications`}>{label}</span>
    );
}

function accountLogout(send) {
    return (event) => {
        event.preventDefault();
        send('/logout', 'POST', {});
    };
}

function AccountSidebar({ send, path, shell }) {
    const userName = shell?.auth?.name || 'Customer';
    const initial = userName.trim().charAt(0).toUpperCase() || 'C';
    const logout = accountLogout(send);
    const unread = unreadNotifications(shell);

    return (
        <aside className="fixed inset-y-0 left-0 z-[60] hidden w-[4.5rem] flex-col border-r border-white/10 bg-[linear-gradient(180deg,#0D0F12_0%,#14171C_55%,#0E1014_100%)] text-white shadow-[10px_0_32px_-12px_rgba(0,0,0,0.65)] lg:w-64 md:flex" aria-label="Customer navigation">
            <div className="pointer-events-none absolute inset-x-0 top-0 h-44 bg-[radial-gradient(ellipse_at_20%_0%,rgba(255,73,23,0.18),transparent_68%)]" aria-hidden="true" />
            <A href="/home" className="relative flex h-16 shrink-0 items-center justify-center border-b border-white/10 px-2 focus-visible:outline-2 focus-visible:outline-offset-[-4px] focus-visible:outline-[#FF4917] lg:justify-start lg:px-4" aria-label="LinksBee home">
                <img src={customerLogoOnDarkSrc} alt="LinksBee" width="1024" height="341" className="h-9 w-9 object-cover object-left lg:h-9 lg:w-auto lg:max-w-[12.5rem] lg:object-contain" />
            </A>
            <nav aria-label="My account" className="relative min-h-0 flex-1 overflow-y-auto px-2 py-4 lg:px-3">
                <p className="hidden px-3 pb-2 text-[11px] font-semibold tracking-wider text-[#7F99B0] uppercase lg:block">Your account</p>
                <ul className="flex flex-col gap-1">
                    {accountLinks.map(([label, href, icon]) => {
                        const active = accountActive(href, path);

                        return (
                            <li key={label}>
                                <A href={href} title={label} className={accountItemClass(active, false, 'dark')} aria-current={active ? 'page' : undefined}>
                                    <AccountTile d={icon} active={active} tone="dark" />
                                    <span className="truncate md:max-lg:sr-only">{label}</span>
                                    {label === 'Notifications' && unread > 0 ? <NotificationCount count={unread} /> : null}
                                </A>
                            </li>
                        );
                    })}
                </ul>
            </nav>
            <div className="relative shrink-0 border-t border-white/10 px-2.5 py-3.5 lg:px-3.5">
                <div className="flex items-center gap-3 rounded-xl bg-white/[0.06] p-2 ring-1 ring-white/10 lg:px-3 lg:py-2.5">
                    <span className="grid h-10 w-10 shrink-0 place-items-center rounded-full bg-gradient-to-br from-[#FF4917] to-[#D63A10] font-display text-sm font-bold text-white shadow-[0_6px_14px_-4px_rgba(255,73,23,0.65)]" aria-hidden="true">{initial}</span>
                    <span className="min-w-0 md:max-lg:hidden">
                        <span className="block truncate text-sm font-semibold text-white">{userName}</span>
                        <span className="mt-0.5 block text-xs text-[#8FA8BE]">Customer account</span>
                    </span>
                </div>
            </div>
            <form onSubmit={logout} className="relative shrink-0 border-t border-white/10 p-2 lg:p-3">
                <button type="submit" title="Logout" className={accountItemClass(false, false, 'dark')}>
                    <AccountTile d={logoutIcon} active={false} tone="dark" />
                    <span className="md:max-lg:sr-only">Logout</span>
                </button>
            </form>
        </aside>
    );
}

function AccountLayout({ send, path, shell, children }) {
    const logout = accountLogout(send);
    const unread = unreadNotifications(shell);

    return (
        <div className="relative mx-auto w-full max-w-[1440px] px-4 pt-6 pb-14 sm:px-6 lg:px-8">
            <div className="pointer-events-none absolute inset-x-4 top-0 h-72 rounded-b-[2rem] bg-[radial-gradient(ellipse_at_12%_0%,rgba(255,73,23,0.14),transparent_58%),radial-gradient(ellipse_at_90%_0%,rgba(255,168,122,0.16),transparent_54%)] sm:inset-x-6" aria-hidden="true" />
            <nav aria-label="My account" className="relative -mx-4 mb-5 bg-[linear-gradient(120deg,#0D0F12_0%,#171A20_100%)] text-white shadow-md md:hidden">
                <ul className="flex snap-x gap-2 overflow-x-auto px-4 py-3 [scrollbar-width:thin]">
                    {accountLinks.map(([label, href, icon]) => {
                        const active = accountActive(href, path);

                        return (
                            <li key={label} className="snap-start">
                                <A href={href} className={accountItemClass(active, true, 'dark')} aria-current={active ? 'page' : undefined}>
                                    <AccountTile d={icon} active={active} tone="dark" />
                                    {label}
                                    {label === 'Notifications' && unread > 0 ? <NotificationCount count={unread} compact /> : null}
                                </A>
                            </li>
                        );
                    })}
                    <li className="snap-start">
                        <form onSubmit={logout}>
                            <button type="submit" className={accountItemClass(false, true, 'dark')}>
                                <AccountTile d={logoutIcon} active={false} tone="dark" />
                                Logout
                            </button>
                        </form>
                    </li>
                </ul>
            </nav>

            <main className="relative min-w-0">{children}</main>
        </div>
    );
}
function SavedCouponDialog({ popup }) {
    const [open, setOpen] = useState(Boolean(popup?.code));

    useEffect(() => {
        setOpen(Boolean(popup?.code));
    }, [popup?.code]);

    if (!open || !popup?.code) {
        return null;
    }

    return (
        <div className="fixed inset-0 z-50 flex items-center justify-center bg-navy/45 p-4" role="dialog" aria-modal="true" aria-labelledby="saved-coupon-popup-title">
            <div className="w-full max-w-md rounded-2xl border border-navy/10 bg-white p-6">
                <h2 id="saved-coupon-popup-title" className="font-display text-2xl font-semibold">Saved for later</h2>
                <p className="mt-2 text-sm leading-6 text-navy/70">You must select this coupon before you make a payment.</p>
                <p className="mt-4 rounded-xl bg-canvas px-4 py-3 text-center font-sans text-2xl font-semibold tracking-wide">{popup.code}</p>
                <p className="mt-3 text-sm leading-6 text-navy/70">{popup.summary} on a package or an individual backlink. Use it before {popup.deadline}.</p>
                <button className="btn-navy mt-4 w-full" type="button" onClick={() => setOpen(false)}>OK</button>
            </div>
        </div>
    );
}

function useReviewColumns() {
    const [count, setCount] = useState(3);

    useEffect(() => {
        const wide = window.matchMedia('(min-width: 1200px)');
        const mid = window.matchMedia('(min-width: 700px)');
        const apply = () => setCount(wide.matches ? 3 : mid.matches ? 2 : 1);
        apply();
        wide.addEventListener('change', apply);
        mid.addEventListener('change', apply);

        return () => {
            wide.removeEventListener('change', apply);
            mid.removeEventListener('change', apply);
        };
    }, []);

    return count;
}

function Testimonials() {
    const [index, setIndex] = useState(0);
    const visible = useReviewColumns();
    const max = Math.max(0, reviews.length - visible);
    const start = Math.min(index, max);
    const shown = reviews.slice(start, start + visible);
    const end = start + shown.length;

    return (
        <section className="relative isolate overflow-hidden bg-[#111111] px-4 py-12 sm:px-6 sm:py-14 lg:px-12 lg:py-16" aria-labelledby="reviews-heading">
            {/* Real photo backdrop under a charcoal-to-orange overlay */}
            <img src="/images/hero/hero-typing-laptop.jpg" alt="" className="pointer-events-none absolute inset-0 -z-20 h-full w-full scale-105 object-cover opacity-40 blur-[2px]" loading="lazy" aria-hidden="true" />
            <div className="pointer-events-none absolute inset-0 -z-20 bg-[linear-gradient(180deg,rgba(17,17,17,0.97)_0%,rgba(23,27,32,0.86)_50%,rgba(17,17,17,0.97)_100%)]" aria-hidden="true" />
            {/* Spotlight behind the cards */}
            <div className="pointer-events-none absolute top-1/2 left-1/2 -z-10 h-[70%] w-[80%] -translate-x-1/2 -translate-y-1/2 rounded-[50%] bg-[radial-gradient(closest-side,rgba(255,81,10,0.28),rgba(255,81,10,0.08)_55%,transparent)] blur-2xl" aria-hidden="true" />
            {/* Fine perspective grid along the floor */}
            <div className="pointer-events-none absolute inset-x-0 bottom-0 -z-10 h-1/2 bg-[linear-gradient(rgba(255,255,255,0.06)_1px,transparent_1px),linear-gradient(90deg,rgba(255,255,255,0.06)_1px,transparent_1px)] bg-[size:56px_56px] [mask-image:linear-gradient(to_top,#000,transparent)] [transform:perspective(600px)_rotateX(55deg)] origin-bottom" aria-hidden="true" />
            {/* Diagonal orange light beams */}
            <div className="pointer-events-none absolute -top-1/3 left-[15%] -z-10 h-[160%] w-24 rotate-[25deg] bg-gradient-to-b from-brand/0 via-brand/15 to-brand/0 blur-xl" aria-hidden="true" />
            {/* Honeycomb texture, faded toward the centre */}
            <div className="pointer-events-none absolute inset-0 -z-10 [mask-image:radial-gradient(ellipse_at_top_left,#000_0%,transparent_45%)]" style={{ backgroundImage: "url(\"data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='28' height='48' viewBox='0 0 28 48'%3E%3Cpath d='M14 0l14 8v16l-14 8L0 24V8z M14 32l14 8v16 M14 32L0 40v16' fill='none' stroke='%23FF510A' stroke-opacity='.28' stroke-width='1'/%3E%3C/svg%3E\")", backgroundSize: '28px 48px' }} aria-hidden="true" />
            {/* Soft colour mesh */}
            <div className="pointer-events-none absolute inset-0 -z-10 bg-[radial-gradient(45%_55%_at_8%_15%,rgba(255,81,10,0.22)_0%,transparent_65%),radial-gradient(40%_50%_at_95%_10%,rgba(255,81,10,0.12)_0%,transparent_65%)]" aria-hidden="true" />
            {/* Dot texture, faded at the edges */}
            <div className="pointer-events-none absolute inset-0 -z-10 bg-[radial-gradient(rgba(255,255,255,0.08)_1px,transparent_1.2px)] bg-[size:24px_24px] [mask-image:radial-gradient(ellipse_65%_55%_at_50%_50%,#000_10%,transparent_75%)]" aria-hidden="true" />
            {/* Large quotation marks */}
            <svg className="pointer-events-none absolute top-10 left-[4%] -z-10 h-40 w-40 text-brand/10 lg:h-56 lg:w-56" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M9.6 5.5C6 6.9 3.5 9.9 3.5 14v4.5h6.3v-6.3H6.7c.2-2.3 1.6-4 3.9-4.9Zm10.4 0c-3.6 1.4-6.1 4.4-6.1 8.5v4.5h6.3v-6.3h-3.1c.2-2.3 1.6-4 3.9-4.9Z" /></svg>
            <svg className="pointer-events-none absolute right-[4%] bottom-10 -z-10 h-32 w-32 rotate-180 text-white/[0.06] lg:h-44 lg:w-44" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M9.6 5.5C6 6.9 3.5 9.9 3.5 14v4.5h6.3v-6.3H6.7c.2-2.3 1.6-4 3.9-4.9Zm10.4 0c-3.6 1.4-6.1 4.4-6.1 8.5v4.5h6.3v-6.3h-3.1c.2-2.3 1.6-4 3.9-4.9Z" /></svg>
            {/* Rings */}
            <div className="pointer-events-none absolute -top-24 right-[12%] -z-10 h-64 w-64 rounded-full border border-white/[0.08]" aria-hidden="true" />
            <div className="pointer-events-none absolute -top-12 right-[15%] -z-10 h-40 w-40 rounded-full border border-brand/15" aria-hidden="true" />
            <div className="pointer-events-none absolute -bottom-28 left-[18%] -z-10 h-72 w-72 rounded-full border border-white/[0.06]" aria-hidden="true" />
            {/* Fine top and bottom hairlines */}
            <div className="pointer-events-none absolute inset-x-0 top-0 -z-10 h-px bg-gradient-to-r from-transparent via-white/15 to-transparent" aria-hidden="true" />
            <div className="pointer-events-none absolute inset-x-0 bottom-0 -z-10 h-px bg-gradient-to-r from-transparent via-white/15 to-transparent" aria-hidden="true" />

            <div className="mx-auto w-full max-w-6xl">
                <div className="text-center">
                    <p className="text-[13px] font-medium tracking-wide text-brand">Testimonials</p>
                    <h2 id="reviews-heading" className="mx-auto mt-3 max-w-xl text-[32px] leading-tight text-white lg:text-[42px]">What our customers are saying</h2>
                    <p className="mx-auto mt-3 max-w-lg text-[15px] leading-7 text-white/60">Campaign notes from teams who order placements through BacklinkPro.</p>
                </div>

                <div className="mt-16 grid items-stretch gap-x-6 gap-y-14 md:grid-cols-2 xl:grid-cols-3">
                    {shown.map(([name, role, quote, photo]) => (
                        <figure key={name} className="relative flex h-full flex-col rounded-2xl bg-white px-5 pt-12 pb-5 shadow-[0_10px_30px_-12px_rgba(17,17,17,0.15)] transition duration-300 hover:-translate-y-1 hover:shadow-[0_18px_40px_-14px_rgba(17,17,17,0.22)] motion-reduce:hover:translate-y-0 sm:px-7 sm:pt-14 sm:pb-6">
                            <img src={photo} alt="" className="absolute -top-9 left-5 h-[72px] w-[72px] rounded-full border-4 border-white object-cover object-[center_20%] shadow-md sm:left-7" />
                            <blockquote className="flex-1 text-[14px] leading-6 text-[#4A5560]">{quote}</blockquote>
                            <figcaption className="mt-6 flex items-end justify-between gap-3 border-t border-[#E6E8EB] pt-4">
                                <span className="min-w-0">
                                    <span className="block text-[15px] font-bold text-[#111111]">{name}</span>
                                    <span className="mt-0.5 block text-[13px] text-[#8B939C]">{role}</span>
                                </span>
                                <span className="shrink-0 text-[13px] tracking-[0.1em] text-brand" role="img" aria-label="Rated 5 out of 5">★★★★★</span>
                            </figcaption>
                        </figure>
                    ))}
                </div>

                {reviews.length > visible ? (
                    <div className="mt-10 flex items-center justify-center gap-3">
                        <button type="button" className="grid h-11 w-11 place-items-center rounded-full border border-[#E3E5E8] bg-white text-lg text-[#111111] transition hover:border-brand hover:text-brand disabled:opacity-40 disabled:hover:border-[#E3E5E8] disabled:hover:text-[#111111]" aria-label="Previous reviews" disabled={start <= 0} onClick={() => setIndex((value) => Math.max(0, Math.min(value, max) - 1))}>‹</button>
                        <p className="min-w-16 text-center text-sm font-bold text-[#4A5560]" aria-live="polite">{start + 1}–{end} of {reviews.length}</p>
                        <button type="button" className="grid h-11 w-11 place-items-center rounded-full border border-[#E3E5E8] bg-white text-lg text-[#111111] transition hover:border-brand hover:text-brand disabled:opacity-40 disabled:hover:border-[#E3E5E8] disabled:hover:text-[#111111]" aria-label="Next reviews" disabled={start >= max} onClick={() => setIndex((value) => Math.min(max, Math.min(value, max) + 1))}>›</button>
                    </div>
                ) : null}
            </div>
        </section>
    );
}

const COUNTRY_VISIBLE = 16;

function CountryBrowser({ countries }) {
    const [open, setOpen] = useState(false);
    const [q, setQ] = useState('');
    const [focus, setFocus] = useState(null);
    const query = q.trim().toLowerCase();
    const list = query ? countries.filter((c) => `${c.label} ${c.code}`.toLowerCase().includes(query)) : open ? countries : countries.slice(0, COUNTRY_VISIBLE);
    const spot = focus || countries[0];
    const more = countries.length - COUNTRY_VISIBLE;

    return (
        <section id="countries" className="relative overflow-hidden bg-white px-4 py-12 sm:px-6 sm:py-14 lg:px-12 lg:py-16" aria-labelledby="countries-heading">
            <style>{`
                .cr-row{transition:background .3s,border-color .3s,box-shadow .3s,transform .3s}
                .cr-row:hover,.cr-row:focus-visible{background:#fff;border-color:var(--color-brand);box-shadow:0 14px 30px -18px rgba(255,73,23,.55);transform:translateY(-2px)}
                .cr-row .cr-go{transition:transform .3s,color .3s}
                .cr-row:hover .cr-go{transform:translateX(4px);color:var(--color-brand)}
                @keyframes cr-in{from{opacity:0;transform:translateY(8px)}to{opacity:1;transform:none}}
                .cr-new{animation:cr-in .4s ease both}
                @keyframes cr-ping{0%{transform:scale(.6);opacity:.9}100%{transform:scale(2.8);opacity:0}}
                .cr-ping{animation:cr-ping 2.4s ease-out infinite}
                @media (prefers-reduced-motion:reduce){.cr-row,.cr-row *{transition:none}.cr-new,.cr-ping{animation:none}}
            `}</style>

            <div className="mx-auto grid w-full max-w-7xl gap-12 lg:grid-cols-[0.9fr_1.1fr] lg:gap-16">
                {/* Left: intro + map panel */}
                <div className="min-w-0 lg:sticky lg:top-24 lg:self-start">
                    <p className="text-sm font-bold tracking-widest text-brand-dark uppercase">Browse by country</p>
                    <h2 id="countries-heading" className="mt-3 text-3xl font-extrabold lg:text-[44px] lg:leading-tight">Find Publisher Websites by Country</h2>
                    <p className="mt-4 max-w-md text-[#4A5560]">Target a specific market? Pick a country to see publisher websites with traffic from that audience.</p>

                    <div className="relative mt-8 overflow-hidden rounded-3xl bg-[#111111] p-6" aria-hidden="true">
                        <div className="pointer-events-none absolute -top-16 -right-16 h-48 w-48 rounded-full bg-brand/30 blur-3xl" />
                        {/* Globe with orbiting country flags */}
                        <div className="relative mx-auto aspect-square w-full max-w-[340px]">
                            <style>{`
                                @keyframes cg-spin{to{transform:rotate(360deg)}}
                                @keyframes cg-counter{to{transform:rotate(-360deg)}}
                                @keyframes cg-merid{from{transform:translateX(0)}to{transform:translateX(-40px)}}
                                .cg-orbit{animation:cg-spin 40s linear infinite}
                                .cg-orbit>span{animation:cg-counter 40s linear infinite}
                                .cg-merid{animation:cg-merid 6s linear infinite}
                                @media (prefers-reduced-motion:reduce){.cg-orbit,.cg-orbit>span,.cg-merid{animation:none}}
                            `}</style>
                            <svg viewBox="0 0 200 200" className="absolute inset-0 h-full w-full">
                                <defs>
                                    <radialGradient id="cg-sphere" cx="35%" cy="30%" r="75%">
                                        <stop offset="0" stopColor="#2a2f36" /><stop offset=".7" stopColor="#15181c" /><stop offset="1" stopColor="#0b0c0e" />
                                    </radialGradient>
                                    <clipPath id="cg-clip"><circle cx="100" cy="100" r="62" /></clipPath>
                                </defs>
                                <circle cx="100" cy="100" r="94" fill="none" stroke="#ffffff1a" strokeDasharray="2 5" />
                                <circle cx="100" cy="100" r="78" fill="none" stroke="var(--color-brand)" strokeOpacity=".35" />
                                <circle cx="100" cy="100" r="62" fill="url(#cg-sphere)" />
                                <g clipPath="url(#cg-clip)" fill="none" stroke="#ffffff22" strokeWidth=".7">
                                    {[-40, -20, 0, 20, 40].map((o) => <ellipse key={o} cx="100" cy={100 + o} rx={Math.sqrt(62 * 62 - o * o)} ry={Math.max(2, 10 - Math.abs(o) / 5)} />)}
                                    <g className="cg-merid">
                                        {[-60, -40, -20, 0, 20, 40, 60, 80, 100].map((o) => <ellipse key={o} cx={100 + o} cy="100" rx="14" ry="62" />)}
                                    </g>
                                </g>
                                <path d="M60 86 C 80 50, 130 50, 146 92" fill="none" stroke="var(--color-brand)" strokeWidth="1.4" strokeDasharray="3 4" />
                                <path d="M58 118 C 90 150, 128 146, 150 112" fill="none" stroke="#ffffff55" strokeWidth="1" strokeDasharray="3 4" />
                                {[[60, 86], [146, 92], [58, 118], [150, 112], [104, 62]].map(([cx, cy], k) => (
                                    <g key={k}>
                                        <circle cx={cx} cy={cy} r="3.4" fill="var(--color-brand)" className="cr-ping" style={{ transformOrigin: `${cx}px ${cy}px`, animationDelay: `${k * .45}s` }} />
                                        <circle cx={cx} cy={cy} r="2.4" fill="var(--color-brand)" stroke="#111111" strokeWidth="1" />
                                    </g>
                                ))}
                                <circle cx="100" cy="100" r="62" fill="none" stroke="#ffffff30" />
                            </svg>
                            <div className="cg-orbit absolute inset-[3%]">
                                {countries.slice(0, 6).map((c, k) => {
                                    const a = (k / Math.min(6, countries.length)) * Math.PI * 2 - Math.PI / 2;
                                    return (
                                        <span key={c.code} className="absolute grid h-10 w-10 -translate-x-1/2 -translate-y-1/2 place-items-center overflow-hidden rounded-full bg-white shadow-[0_8px_18px_-6px_rgba(0,0,0,.8)] ring-2 ring-[#111111]"
                                            style={{ left: `${50 + 50 * Math.cos(a)}%`, top: `${50 + 50 * Math.sin(a)}%` }}>
                                            <Flag code={c.flag} className="block h-[22px] w-[32px]" />
                                        </span>
                                    );
                                })}
                            </div>
                        </div>
                        <div className="relative mt-4 flex items-center gap-4 rounded-2xl border border-white/10 bg-white/5 p-4">
                            {spot ? <span key={spot.code} className="cr-new grid h-14 w-14 shrink-0 place-items-center overflow-hidden rounded-full bg-white ring-4 ring-brand/40"><Flag code={spot.flag} className="block h-[30px] w-[44px]" /></span> : null}
                            <span className="min-w-0 flex-1">
                                <span className="block text-[11px] font-bold tracking-widest text-brand uppercase">{spot?.code}</span>
                                <span className="block truncate text-xl font-extrabold text-white">{spot?.label}</span>
                            </span>
                            <span className="text-right"><span className="block font-display text-3xl font-extrabold text-white">{String(countries.length).padStart(2, "0")}</span><span className="text-[11px] font-semibold text-white/50">countries</span></span>
                        </div>
                    </div>
                </div>

                {/* Right: country directory */}
                <div className="min-w-0">
                    <label className="mb-5 flex items-center gap-2 rounded-2xl border border-[#E4E7EB] bg-[#F7F8FA] py-1.5 pr-1.5 pl-3 transition focus-within:border-brand focus-within:bg-white focus-within:shadow-[0_0_0_4px_rgba(255,73,23,.12)] sm:gap-3 sm:pl-4"><svg viewBox="0 0 24 24" className="h-5 w-5 shrink-0 text-[#8B939C]" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round"><circle cx="11" cy="11" r="7" /><path d="M20 20l-4-4" /></svg><input value={q} onChange={(e) => setQ(e.target.value)} placeholder="Search a country…" aria-label="Search countries" className="min-w-0 flex-1 bg-transparent py-2 text-sm font-semibold text-[#111111] outline-none placeholder:text-[#8B939C]" /><span className="shrink-0 rounded-xl bg-[#111111] px-2.5 py-1.5 text-[11px] font-bold text-white sm:px-3 sm:py-2 sm:text-xs">{query ? list.length : countries.length} countries</span></label>
                    {list.length === 0 ? <p className="py-10 text-center text-sm text-[#4A5560]">No country matches “{q}”.</p> : null}
                    <ul className="grid gap-2.5 sm:grid-cols-2">
                        {list.map((country, i) => (
                            <li key={country.code} className={i >= COUNTRY_VISIBLE ? 'cr-new' : ''} style={i >= COUNTRY_VISIBLE ? { animationDelay: `${(i - COUNTRY_VISIBLE) * 30}ms` } : undefined}>
                                <A href={`/publishers?country=${country.code}#all-publishers`} onMouseEnter={() => setFocus(country)} onFocus={() => setFocus(country)} className="cr-row group flex items-center gap-3 rounded-xl border border-[#EEF0F2] bg-[#F7F8FA] px-3 py-3 focus-visible:outline-2 focus-visible:outline-brand">
                                    <span className="w-6 text-xs font-bold text-[#C5CBD1] tabular-nums group-hover:text-brand">{String(i + 1).padStart(2, '0')}</span>
                                    <span className="grid h-10 w-10 shrink-0 place-items-center overflow-hidden rounded-full bg-white shadow-sm ring-1 ring-black/5"><Flag code={country.flag} className="block h-[22px] w-[32px]" /></span>
                                    <span className="min-w-0 flex-1 truncate text-[15px] font-bold text-[#111111]">{country.label}</span>
                                    <span className="rounded bg-[#F2F3F5] px-1.5 py-0.5 text-[11px] font-bold tracking-wider text-[#4A5560] uppercase">{country.code}</span>
                                    <span className="cr-go text-[#C5CBD1]" aria-hidden="true">→</span>
                                </A>
                            </li>
                        ))}
                    </ul>

                    <div className="mt-8 flex flex-wrap items-center gap-4">
                        {!query && more > 0 ? (
                            <button type="button" onClick={() => setOpen((v) => !v)} aria-expanded={open}
                                className="inline-flex items-center gap-3 rounded-full border-2 border-[#111111] py-1.5 pr-1.5 pl-6 text-sm font-bold text-[#111111] transition hover:border-brand hover:bg-brand hover:text-white">
                                {open ? 'Show less' : 'Show more countries'}
                                <span className="grid h-8 min-w-8 place-items-center rounded-full bg-[#111111] px-2 text-xs text-white">{open ? '↑' : `+${more}`}</span>
                            </button>
                        ) : null}
                        <A href="/publishers#all-publishers" className="inline-flex min-h-11 items-center font-bold text-brand-dark">View All Websites →</A>
                    </div>
                </div>
            </div>
        </section>
    );
}

function CartDrawer({ open, shell, send, onClose }) {
    const items = shell?.cartItems || [];
    const count = shell?.cartCount || 0;

    useEffect(() => {
        if (!open) {
            return undefined;
        }

        window.$chatwoot?.toggleBubbleVisibility?.('hide');

        return () => {
            const hideChat = /^\/packages\/[^/]+\/websites(\/|$)/.test(window.location.pathname)
                || /^\/cart(\/checkout)?(\/|$)/.test(window.location.pathname)
                || /^\/orders\/[^/]+\/payment(\/|$)/.test(window.location.pathname)
                || /^\/orders\/payment(\/|$)/.test(window.location.pathname)
                || /\/(checkout|payment)(\/|$)/.test(window.location.pathname)
                || /^\/(login|register|forgot-password|reset-password)(\/|$)/.test(window.location.pathname);

            if (!hideChat) {
                window.$chatwoot?.toggleBubbleVisibility?.('show');
            }
        };
    }, [open]);

    return (
        <div className={`${open ? '' : 'pointer-events-none'} fixed inset-0 z-[80]`} hidden={!open} aria-hidden={!open}>
            <button type="button" className={`absolute inset-0 bg-navy/45 transition-opacity ${open ? 'opacity-100' : 'opacity-0'}`} aria-label="Close cart" onClick={onClose} />
            <aside className={`absolute top-0 right-0 flex h-dvh w-full max-w-[420px] flex-col bg-[#FFF8F4] text-navy shadow-2xl transition-transform ${open ? 'translate-x-0' : 'translate-x-full'}`} role="dialog" aria-modal="true" aria-labelledby="cart-drawer-title">
                <div className="relative bg-[#111111] px-5 py-4 text-white">
                    <span aria-hidden="true" className="absolute inset-x-0 top-0 h-1 bg-gradient-to-r from-transparent via-[#FF4917] to-transparent" />
                    <div className="flex items-center justify-between gap-3">
                        <div>
                            <p className="text-[11px] font-bold tracking-[0.16em] text-[#FF8A5C] uppercase">Basket</p>
                            <h2 id="cart-drawer-title" className="text-[22px] font-extrabold">Cart ({count})</h2>
                        </div>
                        <button type="button" className={`grid h-11 w-11 shrink-0 place-items-center rounded-full border border-white/15 bg-white/5 text-white transition hover:border-brand hover:bg-brand ${focusRing}`} aria-label="Close cart" onClick={onClose}>
                            <svg className="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6 6 18" /></svg>
                        </button>
                    </div>
                </div>
                <div className="flex-1 overflow-auto px-4 py-4">
                    {items.length === 0 ? (
                        <div className="rounded-2xl border border-dashed border-[#E3E5E8] bg-white p-6 text-center">
                            <p className="text-[15px] leading-6 text-[#4A5560]">Your cart is empty. Add a package or publisher to get started.</p>
                            <A href="/publishers" className="btn-primary mt-4" onClick={onClose}>Browse publishers</A>
                        </div>
                    ) : (
                        <ul className="flex flex-col gap-3">
                            {items.map((item) => (
                                <li key={item.line} className="rounded-2xl border border-[#E3E5E8] border-l-4 border-l-[#FF4917] bg-white p-3.5 shadow-[0_10px_28px_-20px_rgba(17,17,17,0.35)]">
                                    <div className="flex items-start justify-between gap-3">
                                        <div className="min-w-0">
                                            <h3 className="truncate text-[15px] font-extrabold">{item.title}</h3>
                                            <p className="mt-1 text-[13px] text-[#4A5560]">{item.order_label}{item.quantity > 1 ? ` · Qty ${item.quantity}` : ''}</p>
                                            {item.websites_label ? <p className="text-[13px] text-[#4A5560]">{item.websites_label}</p> : null}
                                            <strong className="mt-2 block text-base text-brand-dark">{item.money}</strong>
                                        </div>
                                        <button type="button" className={`grid h-9 w-9 shrink-0 place-items-center rounded-full border border-[#E3E5E8] text-[#4A5560] transition hover:border-brand hover:bg-[#FFF1EC] hover:text-brand-dark ${focusRing}`} aria-label={`Remove ${item.title}`} onClick={() => send('/cart', 'DELETE', { line: item.line, domain: item.domain })}>
                                            <svg className="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.8" aria-hidden="true"><path d="M4 7h16M9 7V5h6v2M8 7l1 13h6l1-13" /></svg>
                                        </button>
                                    </div>
                                </li>
                            ))}
                        </ul>
                    )}
                </div>
                <div className="border-t border-[#FF4917]/20 bg-gradient-to-b from-[#FFF4EF] to-white px-4 pt-4 pb-[max(1rem,env(safe-area-inset-bottom))]">
                    <p className="mb-2 flex justify-between text-[15px]"><span>Subtotal ({count} {count === 1 ? 'item' : 'items'})</span><span>${Number(shell?.cartSubtotal || 0).toFixed(2)}</span></p>
                    {Number(shell?.cartDiscount) > 0 ? <p className="mb-2 flex justify-between text-[15px] font-bold text-[#17663A]"><span>{shell.cartOfferLabel || '10% new-customer offer'}</span><span>-${Number(shell.cartDiscount).toFixed(2)}</span></p> : null}
                    <p className="mb-3 flex items-center justify-between rounded-xl bg-[#111111] px-4 py-3 text-[15px] font-extrabold text-white"><span>Total</span><span className="text-[#FF8A5C]">${Number(shell?.cartTotal ?? shell?.cartSubtotal ?? 0).toFixed(2)}</span></p>
                    {items.length === 0 ? null : <A href="/cart/checkout" className="group inline-flex min-h-12 w-full items-center justify-center gap-2 rounded-xl bg-gradient-to-r from-[#FF4917] to-[#FF7A45] px-5 text-sm font-extrabold tracking-wide text-white uppercase shadow-[0_12px_26px_-10px_rgba(255,73,23,0.7)]" onClick={onClose}>Checkout<span aria-hidden="true" className="transition group-hover:translate-x-1">→</span></A>}
                    <A href="/cart" className="mt-3 inline-flex min-h-11 w-full items-center justify-center rounded-xl border-2 border-[#111111] text-sm font-extrabold text-[#111111] transition hover:bg-[#111111] hover:text-white" onClick={onClose}>View cart</A>
                </div>
            </aside>
        </div>
    );
}
