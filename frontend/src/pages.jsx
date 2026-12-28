import { useEffect, useRef, useState } from 'react';
import { useNavigate } from 'react-router-dom';
import { A, Flash, companyLines, money } from './chrome';
import { HomePage } from './home';
import { NicheFilters, PublisherBoard, PublisherTable } from './listings';
import { Flag, Sparkline, compact } from './marks';
import { MarketplaceView } from './marketplace-view';
import { PublishView } from './publish-view';
import { PackageTabs, ServicePage, ServicesOverview } from './services-view';
import { ToolView } from './tools-view';
import { accountScreens } from './account';
import { PrivacyPolicyScreen, ReturnRefundPolicyScreen, TermsConditionsScreen } from './legal';
import { FaqPage } from './faq-section';
import { TargetUrlField } from './target-url';
import { SampleBlogStudio } from './sample-blog-studio';
import { loadPage, submitForm } from './api';
import { firebaseAuth, googleSignInMessage } from './firebase-auth';

export function screenFor(view) {
    return screens[view] || MissingScreen;
}

const screens = {
    'customer.pages.home': HomeScreen,
    'customer.pages.contact': ContactScreen,
    'customer.pages.return-refund-policy': ReturnRefundPolicyScreen,
    'customer.pages.terms-and-conditions': TermsConditionsScreen,
    'customer.pages.privacy-policy': PrivacyPolicyScreen,
    'customer.pages.faq': FaqPage,
    'customer.services.index': ServicesScreen,
    'customer.services.show': ServiceScreen,
    'customer.packages.index': PackagesScreen,
    'customer.packages.show': PackageScreen,
    'customer.packages.websites': WebsiteSelectionScreen,
    'customer.publishers.index': PublishersScreen,
    'customer.niches.index': NichesScreen,
    'customer.niches.show': NicheScreen,
    'customer.sites.index': SitesScreen,
    'customer.sites.show': SiteCollectionScreen,
    'customer.sites.marketplace': PublishersScreen,
    'customer.tools.index': ToolsScreen,
    'customer.tools.show': ToolScreen,
    'customer.wishlist.index': WishlistScreen,
    'customer.shopping.index': CartScreen,
    'customer.shopping.checkout': CheckoutScreen,
    'customer.publish.show': PublishScreen,
    'customer.marketplace.show': MarketplaceScreen,
    'auth.login': LoginScreen,
    'auth.register': RegisterScreen,
    'auth.forgot-password': ForgotPasswordScreen,
    'auth.reset-password': ResetPasswordScreen,
    'orders.payment': PaymentScreen,
    'orders.thanks': ThanksScreen,
    ...accountScreens,
};

function MissingScreen({ page }) {
    return <section className="mx-auto max-w-3xl px-4 py-16"><h1 className="text-3xl font-extrabold">This page is still opening from the Laravel site</h1><p className="mt-3 text-navy/70">{page.view}</p></section>;
}

function useSend(send) {
    const [pending, setPending] = useState(false);
    const [errors, setErrors] = useState({});

    async function submit(action, method, fields) {
        setPending(true);
        try {
            const result = await send(action, method, fields);
            setErrors(result?.errors || {});

            return result;
        } finally {
            setPending(false);
        }
    }

    return { pending, errors, submit };
}

function HomeScreen({ page }) {
    return <HomePage page={page} />;
}

const contactTopics = ['General question', 'Guest post', 'Niche edit', 'Packages', 'Custom campaign'];

function ContactMark({ name }) {
    const paths = {
        mail: ['M4 7h16v10H4Z', 'm4 8 8 6 8-6'],
        phone: ['M8 3h3l1 4-2 1a12 12 0 0 0 6 6l1-2 4 1v3a2 2 0 0 1-2 2A16 16 0 0 1 4 5a2 2 0 0 1 2-2h2Z'],
        pin: ['M12 21s7-6 7-11a7 7 0 1 0-14 0c0 5 7 11 7 11Z', 'M12 10.5a1.5 1.5 0 1 0 0-3 1.5 1.5 0 0 0 0 3Z'],
    };

    return (
        <svg className="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round" aria-hidden="true">
            {(paths[name] || paths.mail).map((path) => <path key={path} d={path} />)}
        </svg>
    );
}

function ContactScreen({ page }) {
    const settings = page?.shell?.settings || {};
    const company = companyLines(settings);
    const email = 'info@linksbee.io';
    const phone = settings.phoneNumber || '';
    const office = [company.name, company.postal].filter(Boolean).join('. ');
    const channels = [
        email ? { label: 'Email', value: email, href: `mailto:${email}`, icon: 'mail' } : null,
        phone ? { label: 'Phone', value: phone, href: `tel:${phone.replace(/\s+/g, '')}`, icon: 'phone' } : null,
        office ? { label: 'Office', value: office, icon: 'pin' } : null,
    ].filter(Boolean);
    const [topic, setTopic] = useState(contactTopics[0]);
    const [body, setBody] = useState({ name: '', email: '', message: '' });
    const [note, setNote] = useState('');
    const [sending, setSending] = useState(false);
    const [sent, setSent] = useState(false);
    const [captchaToken, setCaptchaToken] = useState('');
    const captchaRef = useRef(null);
    const captchaWidgetId = useRef(null);
    const recaptchaSiteKey = import.meta.env.VITE_RECAPTCHA_SITE_KEY || settings.recaptchaSiteKey || '';

    useEffect(() => {
        if (!recaptchaSiteKey || !captchaRef.current) {
            return;
        }

        const renderWidget = () => {
            if (!captchaRef.current || captchaWidgetId.current !== null) {
                return;
            }

            if (window.grecaptcha?.ready) {
                window.grecaptcha.ready(() => {
                    if (!window.grecaptcha?.render || !captchaRef.current || captchaWidgetId.current !== null) {
                        return;
                    }

                    captchaWidgetId.current = window.grecaptcha.render(captchaRef.current, {
                        sitekey: recaptchaSiteKey,
                        callback: (token) => setCaptchaToken(token),
                        'expired-callback': () => setCaptchaToken(''),
                        'error-callback': () => setCaptchaToken(''),
                    });
                });
            }
        };

        if (window.grecaptcha?.ready) {
            renderWidget();

            return;
        }

        const existing = document.querySelector('script[data-recaptcha="true"]');
        if (existing) {
            existing.addEventListener('load', renderWidget);

            return () => existing.removeEventListener('load', renderWidget);
        }

        const script = document.createElement('script');
        script.src = 'https://www.google.com/recaptcha/api.js?render=explicit';
        script.async = true;
        script.defer = true;
        script.dataset.recaptcha = 'true';
        script.addEventListener('load', renderWidget);
        document.head.appendChild(script);

        return () => script.removeEventListener('load', renderWidget);
    }, [recaptchaSiteKey]);

    async function onSubmit(event) {
        event.preventDefault();

        if (!body.name.trim() || !body.email.trim() || !body.message.trim()) {
            setSent(false);
            setNote('Please fill in your name, email, and message.');

            return;
        }

        if (recaptchaSiteKey && !captchaToken) {
            setSent(false);
            setNote('Please complete the reCAPTCHA verification.');

            return;
        }

        setSending(true);
        setSent(false);
        setNote('Sending....');

        if (recaptchaSiteKey) {
            try {
                const verifyRes = await fetch('/api/recaptcha/verify', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        Accept: 'application/json',
                    },
                    body: JSON.stringify({ token: captchaToken }),
                });
                const verifyData = await verifyRes.json();

                if (!verifyRes.ok || !verifyData.success) {
                    setSending(false);
                    setSent(false);
                    setNote(verifyData.message || 'reCAPTCHA verification failed. Please try again.');
                    if (window.grecaptcha?.reset && captchaWidgetId.current !== null) {
                        window.grecaptcha.reset(captchaWidgetId.current);
                    }
                    setCaptchaToken('');

                    return;
                }
            } catch {
                setSending(false);
                setSent(false);
                setNote('Could not verify reCAPTCHA. Please try again.');

                return;
            }
        }

        const formData = new FormData(event.currentTarget);
        formData.append('access_key', 'd4d42bc1-3c46-4d7d-b4bb-752c84d05792');

        try {
            const response = await fetch('https://api.web3forms.com/submit', {
                method: 'POST',
                body: formData,
            });
            const data = await response.json();

            if (data.success) {
                setSent(true);
                setNote('Form Submitted Successfully');
                setBody({ name: '', email: '', message: '' });
            } else {
                setSent(false);
                setNote(data.message || 'Error');
            }
        } catch {
            setSent(false);
            setNote('Something went wrong. Please try again.');
        } finally {
            setSending(false);
            if (window.grecaptcha?.reset && captchaWidgetId.current !== null) {
                window.grecaptcha.reset(captchaWidgetId.current);
            }
            setCaptchaToken('');
        }
    }

    return (
        <div className="overflow-hidden bg-[#F4F6F8] text-navy">
            <section className="relative bg-[linear-gradient(145deg,#152029_0%,#1E303C_48%,#243844_100%)] px-6 pt-8 pb-24 text-white lg:px-14 lg:pt-10 lg:pb-28" aria-labelledby="contact-heading">
                <span className="pointer-events-none absolute -top-20 right-[-4rem] h-80 w-80 rounded-full bg-brand" aria-hidden="true" />
                <div className="relative mx-auto w-full max-w-[1120px]">
                    <p className="text-xs font-extrabold! tracking-[0.1em] text-[#FFB399] uppercase">BacklinkPro support</p>
                    <h1 id="contact-heading" className="mt-3 max-w-[14ch] text-4xl font-extrabold! tracking-tight text-white lg:text-6xl">Let’s plan your next backlink campaign</h1>
                    <p className="mt-4 max-w-xl text-base leading-7 text-white/80">Ask about guest posts, niche edits, packages, or a custom order. Our SEO team replies within one business day.</p>
                    <ul className="mt-7 flex flex-wrap gap-2.5">
                        {['Real publisher placements', 'Verified live URLs', 'Agency-ready reports'].map((item) => (
                            <li key={item} className="inline-flex min-h-10 items-center gap-2 rounded-full border border-white/20 bg-white/10 px-3.5 text-sm font-bold">
                                {item}
                            </li>
                        ))}
                    </ul>
                </div>
            </section>
            <section className="relative z-10 -mt-14 px-6 pb-16 lg:px-14" aria-label="Contact details and form">
                <div className="mx-auto grid w-full max-w-[1120px] items-start gap-5 lg:grid-cols-[minmax(0,0.92fr)_minmax(0,1.08fr)]">
                    <aside className="relative overflow-hidden rounded-3xl border border-[#F1E3DD] bg-gradient-to-br from-white via-white to-[#FFF4EF] p-6 shadow-[0_30px_60px_-30px_rgba(21,32,41,0.35)] lg:p-7">
                        <span className="absolute inset-x-0 top-0 h-1 bg-gradient-to-r from-brand via-[#FF8A5C] to-brand" aria-hidden="true" />
                        <span className="pointer-events-none absolute -right-16 -bottom-20 h-56 w-56 rounded-full bg-brand/10 blur-3xl" aria-hidden="true" />
                        <h2 className="relative text-xl font-extrabold!">Reach us directly</h2>
                        <p className="mt-2 text-[15px] leading-6 text-[#4A5560]">Prefer email or a call? Use the details below, or send a message beside them.</p>
                        <ul className="relative mt-5 grid gap-3">
                            {channels.map((channel) => {
                                const inner = (
                                    <>
                                        <span className="grid h-11 w-11 shrink-0 place-items-center rounded-xl bg-gradient-to-br from-brand to-[#FF7A45] text-white shadow-[0_8px_18px_-8px_rgba(255,73,23,0.7)] transition-transform duration-300 group-hover:scale-110 group-hover:rotate-3"><ContactMark name={channel.icon} /></span>
                                        <span>
                                            <span className="block text-xs font-extrabold! tracking-[0.06em] text-[#4A5560] uppercase">{channel.label}</span>
                                            <span className="mt-1 block text-[15px] leading-6 font-bold text-navy">{channel.value}</span>
                                        </span>
                                    </>
                                );

                                return (
                                    <li key={channel.label}>
                                        {channel.href ? (
                                            <a href={channel.href} className="group flex items-start gap-3.5 rounded-2xl border border-[#E9ECEF] bg-white/90 p-4 shadow-[0_10px_24px_-18px_rgba(21,32,41,0.4)] backdrop-blur-sm transition-all duration-300 hover:-translate-y-0.5 hover:border-brand/50 hover:shadow-[0_18px_32px_-18px_rgba(255,73,23,0.45)] motion-reduce:transition-none">{inner}</a>
                                        ) : (
                                            <div className="group flex items-start gap-3.5 rounded-2xl border border-[#E9ECEF] bg-white/90 p-4 shadow-[0_10px_24px_-18px_rgba(21,32,41,0.4)] backdrop-blur-sm">{inner}</div>
                                        )}
                                    </li>
                                );
                            })}
                        </ul>
                        <div className="relative mt-5 overflow-hidden rounded-2xl bg-[linear-gradient(135deg,#152029,#243844)] p-5 text-white shadow-[0_16px_32px_-18px_rgba(21,32,41,0.7)] ring-1 ring-white/10">
                            <span className="pointer-events-none absolute -top-10 -right-10 h-28 w-28 rounded-full bg-brand/35 blur-2xl" aria-hidden="true" />
                            <span className="absolute inset-y-0 left-0 w-1 bg-gradient-to-b from-brand to-[#FF8A5C]" aria-hidden="true" />
                            <p className="relative text-xs font-extrabold! tracking-[0.08em] text-[#FFB399] uppercase">Response time</p>
                            <p className="relative mt-2 text-sm leading-6 text-white/80">We reply within one business day, Monday to Friday. Questions about an active campaign are answered first.</p>
                        </div>
                    </aside>
                    <div className="relative overflow-hidden rounded-3xl border border-[#E3E8EE] bg-gradient-to-br from-white via-white to-[#F1F6FC] p-6 shadow-[0_30px_60px_-30px_rgba(21,32,41,0.35)] lg:p-8">
                        <span className="absolute inset-x-0 top-0 h-1 bg-gradient-to-r from-[#152029] via-brand to-[#152029]" aria-hidden="true" />
                        <span className="pointer-events-none absolute -top-20 -right-20 h-56 w-56 rounded-full bg-[#3D7BC4]/10 blur-3xl" aria-hidden="true" />
                        <h2 className="relative text-xl font-extrabold!">Send a message</h2>
                        <p className="relative mt-2 text-[15px] leading-6 text-[#4A5560]">Tell us what you need. We will follow up with the next step.</p>
                        <div className="relative mt-5 flex flex-wrap gap-2" role="group" aria-label="Quick topics">
                            {contactTopics.map((item) => (
                                <button key={item} type="button" className={`min-h-10 rounded-full border px-3.5 text-sm font-extrabold! transition-all duration-200 active:scale-95 ${item === topic ? 'border-transparent bg-gradient-to-r from-brand to-[#FF7A45] text-white shadow-[0_8px_18px_-8px_rgba(255,73,23,0.65)]' : 'border-[#E3E5E8] bg-white text-navy hover:-translate-y-0.5 hover:border-brand hover:text-brand-dark'}`} aria-pressed={item === topic} onClick={() => setTopic(item)}>{item}</button>
                            ))}
                        </div>
                        <form className="relative mt-5 grid gap-4" onSubmit={onSubmit}>
                            <input type="hidden" name="topic" value={topic} />
                            <input type="hidden" name="subject" value={`BacklinkPro contact: ${topic}`} />
                            <div className="grid gap-4 sm:grid-cols-2">
                                <label className="grid gap-1.5 text-sm font-extrabold!">
                                    Name
                                    <input className="min-h-12 rounded-xl border border-[#E3E5E8] bg-[#F7F8FA] px-3.5 text-[15px] font-medium focus:border-brand focus:bg-white focus:shadow-[0_0_0_4px_rgba(255,73,23,0.12)] focus:outline-none" name="name" required maxLength={80} autoComplete="name" placeholder="Your name" value={body.name} onChange={(event) => setBody({ ...body, name: event.target.value })} />
                                </label>
                                <label className="grid gap-1.5 text-sm font-extrabold!">
                                    Email
                                    <input className="min-h-12 rounded-xl border border-[#E3E5E8] bg-[#F7F8FA] px-3.5 text-[15px] font-medium focus:border-brand focus:bg-white focus:shadow-[0_0_0_4px_rgba(255,73,23,0.12)] focus:outline-none" name="email" type="email" required maxLength={120} autoComplete="email" placeholder="you@company.com" value={body.email} onChange={(event) => setBody({ ...body, email: event.target.value })} />
                                </label>
                            </div>
                            <label className="grid gap-1.5 text-sm font-extrabold!">
                                Message
                                <textarea className="min-h-36 rounded-xl border border-[#E3E5E8] bg-[#F7F8FA] px-3.5 py-3 text-[15px] font-medium focus:border-brand focus:bg-white focus:shadow-[0_0_0_4px_rgba(255,73,23,0.12)] focus:outline-none" name="message" required maxLength={2000} placeholder="Share your niche, target pages, budget, or timeline" value={body.message} onChange={(event) => setBody({ ...body, message: event.target.value })} />
                            </label>
                            {recaptchaSiteKey ? (
                                <div className="pt-1">
                                    <div ref={captchaRef} />
                                </div>
                            ) : null}
                            <button className="inline-flex min-h-[52px] items-center justify-center rounded-xl bg-gradient-to-r from-brand-dark to-brand px-6 text-[15px] font-extrabold! text-white shadow-[0_12px_26px_-12px_rgba(255,73,23,0.7)] transition-all duration-200 hover:-translate-y-0.5 hover:shadow-[0_18px_32px_-12px_rgba(255,73,23,0.8)] active:translate-y-0 disabled:opacity-60 disabled:hover:translate-y-0" type="submit" disabled={sending}>
                                {sending ? 'Sending....' : 'Send message'}
                            </button>
                        </form>
                        {note ? <p className={`mt-3 text-sm font-bold ${sent ? 'text-emerald-700' : 'text-brand-dark'}`} role="status">{note}</p> : null}
                        <p className="mt-3 text-sm leading-6 text-[#4A5560]">Your message will be sent directly to our team.</p>
                    </div>
                </div>
            </section>
        </div>
    );
}

function ServicesScreen({ page }) {
    return <ServicesOverview page={page} />;
}

function ServiceScreen({ page, send }) {
    return <ServicePage page={page} send={send} />;
}

function PackagesScreen({ page }) {
    const selections = page.data.packageSelections || [];
    const [service, setService] = useState(selections[0]?.slug || '');
    const current = selections.find((item) => item.slug === service) || selections[0];

    return (
        <section className="mx-auto w-full space-y-8 px-4 py-12">
            <div id="select">
                <h1 className="text-4xl font-extrabold">Choose a package</h1>
                <p className="mt-3 max-w-2xl text-[15px] leading-7 text-[#4A5560]">Pick a placement, then a campaign size. The price updates as you change the number of backlinks.</p>
                <div className="mt-5 flex flex-wrap gap-2" role="tablist" aria-label="Placement type">
                    {selections.map((item) => {
                        const on = item.slug === current?.slug;

                        return (
                            <button key={item.slug} type="button" role="tab" aria-selected={on} className={`min-h-11 rounded-full px-4 text-sm font-extrabold ${on ? 'bg-[#FFF1EC] text-brand-dark' : 'border border-[#E3E5E8] bg-white text-navy hover:border-navy'}`} onClick={() => setService(item.slug)}>{item.name}</button>
                        );
                    })}
                </div>
                {current?.tabs?.length ? <div className="mt-6"><PackageTabs key={current.slug} tabs={current.tabs} /></div> : null}
            </div>
        </section>
    );
}

const packageSamples = {
    'display-starter': 'reports/starter-backlink-sample-report.xlsx',
    'display-growth': 'reports/growth-backlink-sample-report.xlsx',
    'display-professional': 'reports/professional-backlink-sample-report.xlsx',
    'display-enterprise': 'reports/enterprise-backlink-sample-report.xlsx',
};

function packageMoney(prefix, amount) {
    if (amount === null) {
        return 'Price on request';
    }

    return `${prefix === '' ? '' : `${prefix} `}${money(amount)}`;
}

function highlightTier(text) {
    const value = String(text || '');
    const match = value.match(/\b(Professional|Enterprise|Starter|Growth|Pro)\b/);

    if (!match || match.index === undefined) {
        return value;
    }

    const start = match.index;

    return <>{value.slice(0, start)}<span className="inline-block rounded bg-black px-[0.28em] py-[0.04em] leading-none text-white">{match[0]}</span>{value.slice(start + match[0].length)}</>;
}

function PackageScreen({ page, search }) {
    const pack = page.data.package || {};
    const story = pack.story || {};
    const navigate = useNavigate();
    const params = new URLSearchParams(search);
    const types = story.order_types?.length
        ? story.order_types
        : [{ value: 'package', label: pack.slug === 'display-enterprise' ? 'Custom campaign (We review your goals and confirm the quotation.)' : 'Backlink campaign (We place the links and send the report.)' }];
    const [orderType, setOrderType] = useState(types[0]?.value || 'package');
    const [quantity, setQuantity] = useState(1);
    const prefix = String(pack.price_prefix || '').trim();
    const unit = Number.isFinite(Number(pack.price)) ? Number(pack.price) : null;
    const showQuantity = prefix === '' && !page.data.selectedBacklinks;
    const qty = showQuantity ? Math.min(10, Math.max(1, Number(quantity) || 1)) : 1;
    const priceLabel = packageMoney(prefix, unit);
    const lineLabel = packageMoney(prefix, unit === null ? null : unit * qty);
    const sample = story.sample || packageSamples[pack.slug];
    const title = pack.label || pack.name;
    const hero = story.hero || `${pack.name || title} Backlink Package`;
    const badge = story.badge || story.count || pack.size;
    const chips = story.chips?.length ? story.chips : [`${story.count || pack.size} backlinks`, story.delivery || 'Delivery confirmed with the order', 'Report included', 'Order tracking'];
    const rules = story.rules?.length ? story.rules : [
        'Our team keeps each placement relevant to the niche in the order.',
        'Anchor text is placed so it reads naturally on the page.',
        'We do not publish adult content, hate speech, or misleading claims.',
        story.delivery_note,
    ].filter(Boolean);
    const note = page.data.selectedBacklinks
        ? `Next, choose ${page.data.selectedBacklinks} websites for this package.`
        : (story.note || 'Next, choose the websites for this package. Anchor text and target pages are added at checkout.');

    function choose(event) {
        event.preventDefault();
        const next = new URLSearchParams();
        next.set('quantity', String(qty));
        next.set('order_type', orderType);
        if (page.data.selectedBacklinks) {
            next.set('backlinks', String(page.data.selectedBacklinks));
        }
        if (params.get('backlinks')) {
            next.set('backlinks', params.get('backlinks'));
        }
        navigate(`/packages/${pack.slug}/websites?${next.toString()}`);
    }

    return (
        <section className="bg-[#F7F8FA] px-5 py-7 text-navy">
            <div className="w-full">
                <Flash flash={page.flash} errors={page.errors} />
                <div className="grid items-start gap-5 lg:grid-cols-[minmax(0,0.9fr)_minmax(0,1.1fr)]">
                    <aside className="relative min-h-[420px] overflow-hidden rounded-2xl border border-[#C6A15B]/45 bg-[linear-gradient(160deg,#152029_0%,#0c0c0e_62%,#2a2114_100%)] px-7 py-9 text-white" aria-label={title}>
                        <div className="absolute top-0 right-0 h-[180px] w-[180px] bg-[#C6A15B]" style={{ clipPath: 'polygon(100% 0, 0 0, 100% 100%)' }} aria-hidden="true" />
                        <div className="absolute top-0 right-0 h-[164px] w-[164px] bg-brand" style={{ clipPath: 'polygon(100% 0, 0 0, 100% 100%)' }}>
                            <span className="absolute top-7 right-3 max-w-24 text-right font-sans text-[22px] leading-tight font-extrabold">{badge}</span>
                        </div>
                        <h2 className="relative z-10 mt-12 max-w-md font-display text-[34px] leading-[1.15] font-extrabold uppercase lg:text-5xl">{highlightTier(hero)}</h2>
                        <ul className="relative z-10 mt-7 max-w-md">
                            {(story.gets || []).map((point) => (
                                <li key={point} className="relative mt-2.5 pl-4 text-base leading-snug before:absolute before:top-[0.55em] before:left-0 before:h-1.5 before:w-1.5 before:rounded-full before:bg-[#C6A15B]">{point}</li>
                            ))}
                        </ul>
                        {story.marks?.length ? (
                            <div className="relative z-10 mt-7 flex max-w-md flex-wrap gap-2">
                                {story.marks.map((mark) => <span key={mark} className="inline-flex min-h-9 items-center rounded-lg border border-[#C6A15B]/55 bg-white/10 px-2.5 text-xs font-extrabold tracking-wide uppercase">{mark}</span>)}
                            </div>
                        ) : null}
                    </aside>
                    <article className="rounded-2xl border border-[#E3E5E8] bg-white p-6">
                        <h1 className="font-display text-3xl leading-tight font-extrabold lg:text-4xl">{highlightTier(title)}</h1>
                        <div className="mt-4 flex flex-wrap items-center gap-3">
                            <p className="font-sans text-[34px] font-extrabold">{priceLabel}</p>
                            {story.category ? <span className="inline-flex min-h-9 items-center rounded-lg border border-[#E3E5E8] px-2.5 text-sm font-bold text-[#4A5560]">{story.category}</span> : null}
                        </div>
                        {story.lead ? <p className="mt-4 text-[15px] leading-relaxed">{story.lead}</p> : <p className="mt-4 text-[15px] leading-relaxed">{pack.summary}</p>}
                        {story.support ? <p className="mt-3 text-[15px] leading-relaxed">{story.support}</p> : null}
                        <p className="mt-4 text-sm font-semibold leading-6 text-[#4A5560]">
                            {chips.map((chip, index) => (
                                <span key={chip}>
                                    {index > 0 ? <span className="px-2 text-[#C5CAD1]" aria-hidden="true">|</span> : null}
                                    {chip}
                                </span>
                            ))}
                        </p>
                        {sample ? <a className="mt-4 inline-flex min-h-11 items-center rounded-lg border border-brand px-4 text-sm font-extrabold text-brand hover:bg-[#FFF1EC] hover:text-brand-dark" href={`/${sample}`} target="_blank" rel="noopener">View Sample Report</a> : null}
                        {story.layout === 'offer' ? null : (
                            <div className="mt-6 space-y-2 text-[15px] leading-relaxed">
                                {story.headline ? <h2 className="font-display text-xl font-extrabold">{story.headline}</h2> : null}
                                <h2 className="pt-3 font-display text-xl font-extrabold">What you get</h2>
                                <ul className="list-disc space-y-1.5 pl-5">{(story.gets || []).map((point) => <li key={point}>{point}</li>)}</ul>
                                <h2 className="pt-3 font-display text-xl font-extrabold">Who is this package for?</h2>
                                <ul className="list-disc space-y-1.5 pl-5">{(story.audience || []).map((point) => <li key={point}>{point}</li>)}</ul>
                                <h2 className="pt-3 font-display text-xl font-extrabold">How it works</h2>
                                <ol className="list-decimal space-y-1.5 pl-5">{(story.steps || []).map((point) => <li key={point}>{point}</li>)}</ol>
                            </div>
                        )}
                        <div className="mt-5 rounded-xl bg-[#EEF5FC] p-4">
                            <h2 className="text-base font-extrabold">Publishing rules</h2>
                            <ul className="mt-2 list-disc space-y-1.5 pl-5 text-[15px]">{rules.map((rule) => <li key={rule}>{rule}</li>)}</ul>
                        </div>
                        <form className="mt-5" onSubmit={choose}>
                            <fieldset>
                                <legend className="font-extrabold">Order type *</legend>
                                <div className="mt-2 space-y-2">
                                    {types.map((type) => (
                                        <label key={type.value} className="flex min-h-11 items-start gap-2.5">
                                            <input className="mt-1" type="radio" name="order_type" value={type.value} checked={orderType === type.value} onChange={() => setOrderType(type.value)} />
                                            <span>{type.label}</span>
                                        </label>
                                    ))}
                                </div>
                            </fieldset>
                            {showQuantity ? (
                                <div className="mt-4 flex items-center gap-2">
                                    <button type="button" className="grid h-11 w-11 place-items-center rounded-xl border border-[#E3E5E8]" aria-label="Decrease quantity" onClick={() => setQuantity((value) => Math.max(1, Number(value) - 1))}>−</button>
                                    <input className="h-11 w-16 rounded-xl border border-[#E3E5E8] text-center" type="number" min="1" max="10" aria-label="Quantity" value={qty} onChange={(event) => setQuantity(event.target.value)} />
                                    <button type="button" className="grid h-11 w-11 place-items-center rounded-xl border border-[#E3E5E8]" aria-label="Increase quantity" onClick={() => setQuantity((value) => Math.min(10, Number(value) + 1))}>+</button>
                                </div>
                            ) : null}
                            <div className="mt-4 space-y-2 border-t border-[#E3E5E8] pt-3 text-sm">
                                <p className="flex justify-between gap-3"><span>{qty}× {title}</span><span>{lineLabel}</span></p>
                                <p className="flex items-center justify-between border-t border-[#E3E5E8] pt-3 font-sans font-extrabold"><span>Subtotal</span><strong className="text-[22px]">{lineLabel}</strong></p>
                            </div>
                            <p className="my-3.5 text-sm leading-relaxed text-[#4A5560]">{note}</p>
                            <button className="inline-flex min-h-[52px] w-full items-center justify-center rounded-lg bg-brand-dark text-base font-extrabold text-white hover:bg-brand" type="submit">Choose Backlinks</button>
                        </form>
                        <p className="mt-3 flex items-center gap-2.5 rounded-xl bg-[#E7F5EC] p-3 text-sm"><b className="rounded-full bg-[#17663A] px-2 py-1 text-[13px] text-white">Estimated delivery</b><span>{story.delivery || 'Confirmed with the order'}{story.delivery_note ? `. ${story.delivery_note}` : ''}</span></p>
                        <p className="mt-3"><strong>Questions?</strong> <A href="/contact" className="font-bold text-brand-dark">Contact us</A></p>
                        {pack.slug === 'display-enterprise' ? <p className="mt-3">Contact our team to discuss your custom backlink campaign.</p> : null}
                    </article>
                </div>
            </div>
        </section>
    );
}

function WebsiteSelectionScreen({ page, send }) {
    const rows = page.data.rows || [];
    const limit = page.data.limit == null ? 0 : Number(page.data.limit);
    const pack = page.data.package || {};
    const [picked, setPicked] = useState([]);
    const { pending, errors, submit } = useSend(send);

    function toggle(domain) {
        setPicked((current) => {
            if (current.includes(domain)) {
                return current.filter((item) => item !== domain);
            }

            if (limit > 0 && current.length >= limit) {
                return current;
            }

            return [...current, domain];
        });
    }

    function save() {
        const fields = {
            package_slug: pack.slug,
            quantity: page.data.quantity || 1,
            order_type: page.data.orderType || 'package',
            websites: picked,
        };

        if (pack.package_id) {
            fields.package_id = pack.package_id;
        }

        if (page.data.backlinks) {
            fields.backlinks = page.data.backlinks;
        }

        if (page.data.orderId) {
            fields.order = page.data.orderId;
            submit(`/packages/${pack.slug}/websites`, 'POST', fields);

            return;
        }

        if (page.data.backlinks) {
            fields.website_selection = true;
        }

        submit('/cart', 'POST', fields);
    }

    return (
        <>
            <Flash flash={page.flash} errors={{ ...page.errors, ...errors }} />
            <PublisherBoard
                rows={rows}
                shell={page.shell}
                send={send}
                title="Select Backlink Websites"
                lead={page.data.lead}
                breadcrumb={page.data.choice || 'Packages'}
                demo={page.data.demo}
                categories={page.data.categories || {}}
                sampleNote={rows.some((row) => row.sample_metrics)}
                selectable
                picked={picked}
                limit={limit}
                onToggle={toggle}
                onSubmit={save}
                pending={pending}
                submitLabel={page.data.orderId ? 'Confirm websites' : 'Continue to Checkout'}
            />
        </>
    );
}

function PublishersScreen({ page, send }) {
    const country = page.data.country || {};
    const heading = country.label
        ? `${country.label} publisher websites`
        : (page.data.defaultType ? `${page.data.defaultType} websites` : (page.data.site?.headline || 'List of posting websites (All publishers)'));
    const lead = country.label
        ? `This chart lists only the publisher websites whose strongest traffic comes from ${country.label}.`
        : (page.data.site?.detail || page.data.lead || 'Every publisher website on this list is included. Filter by the niche, language, metrics and price stored on each site, then open the one you want.');
    const nicheEditPrices = page.data.site?.kind === 'niche-edit';

    return (
        <>
            <Flash flash={page.flash} errors={page.errors} />
            <PublisherBoard
                rows={page.data.rows || []}
                shell={page.shell}
                send={send}
                buyAfterPrice
                title={heading}
                lead={lead}
                breadcrumb={country.label || page.data.defaultType || page.data.site?.label || 'Publisher list'}
                demo={page.data.demo}
                categories={page.data.categories || {}}
                defaults={{ dr: page.data.defaultDr || '', type: page.data.defaultType || '', country: country.code || '' }}
                paidLabel={page.data.paidLabel || ''}
                sampleNote={(page.data.rows || []).some((row) => row.sample_metrics)}
                priceMinOptions={nicheEditPrices ? [6, 8, 10] : undefined}
                priceMaxOptions={nicheEditPrices ? [8, 10, 12] : undefined}
            />
        </>
    );
}

function NichesScreen({ page }) {
    return (
        <section className="w-full px-4 py-14 lg:px-6 lg:py-20">
            <h1 className="text-4xl font-extrabold text-navy lg:text-5xl">Niches</h1>
            <div className="mt-8 grid items-stretch gap-4 sm:grid-cols-2 xl:grid-cols-4">
                {(page.data.niches || []).map((niche) => (
                    <A key={niche.slug} href={`/niches/${niche.slug}`} className="panel flex h-full min-h-14 items-center justify-between gap-4 px-5 py-4 font-extrabold">
                        <span>{niche.name}</span>
                        <span className="min-w-8 shrink-0 text-right text-sm font-bold tabular-nums text-navy/50">{niche.total}</span>
                    </A>
                ))}
            </div>
        </section>
    );
}

function NicheScreen({ page, search, send }) {
    const websites = page.data.websites?.data || [];
    const cards = new URLSearchParams(search).get('view') === 'cards';
    const name = page.data.name || 'Niche';
    const intro = page.data.custom_intro || [
        `Looking to reach readers in ${name}? Browse our list of ${name} websites that accept guest posts, contextual links, niche edits and text links. Every site is checked for real traffic before it's listed.`,
        'Compare publishers by DR, DA, monthly traffic, spam score and price, then add the ones that fit your campaign to your cart.',
    ];
    const related = page.data.intro_related || [];
    const newest = new URLSearchParams(search);
    newest.set('sort', 'newest');
    newest.delete('page');

    return (
        <div>
            <section className="relative overflow-hidden bg-[#F2F2F2] px-4 py-14 sm:px-6 lg:py-20">
                <div className="pointer-events-none absolute -top-32 left-1/2 h-80 w-[40rem] -translate-x-1/2 rounded-full bg-brand/10 blur-[110px]" aria-hidden="true" />
                <div className="relative mx-auto flex w-full max-w-3xl flex-col items-center text-center">
                    <span className="inline-flex min-h-9 items-center rounded-full border border-brand/20 bg-[#FFF1EC] px-4 text-sm font-bold text-brand-dark">{page.data.total} Publishers</span>
                    <h1 className="mt-5 text-4xl font-extrabold tracking-tight text-balance lg:text-5xl">{name} Guest Posting Sites</h1>
                    <div className="mt-5 text-[17px] leading-8 text-[#4A5560]">
                        <p>{intro[0]}</p>
                        <p className="mt-4">
                            {intro[1]}
                            {!page.data.custom_intro && related.length ? (
                                <> Related niches: {related.map((item, index) => (
                                    <span key={item.slug}>{index > 0 ? ', ' : ''}<A href={`/niches/${item.slug}`} className="font-bold text-brand-dark">{item.name}</A></span>
                                ))}.</>
                            ) : null}
                        </p>
                    </div>
                    <A href={`/niches/${page.data.slug}?${newest.toString()}`} className="mt-6 inline-flex min-h-11 items-center gap-2 rounded-full border border-brand/30 bg-white px-5 text-sm font-bold text-brand-dark shadow-sm transition hover:-translate-y-0.5 hover:border-brand">See recently added sites <span aria-hidden="true">→</span></A>
                </div>
            </section>
            <section className="relative -mt-8 px-4 pb-6 sm:px-8 lg:px-12">
                <div className="mx-auto w-full max-w-[1400px]">
                    <NicheFilters page={page} search={search} />
                </div>
            </section>
            <section className="bg-[#F7F8F9] px-4 py-6 sm:px-8 lg:px-12">
                <div className="mx-auto w-full max-w-[1400px] space-y-4">
                    <p className="font-extrabold">Showing {page.data.websites?.from || 0} – {page.data.websites?.to || 0} of {page.data.websites?.total || page.data.total || 0} publishers</p>
                    {websites.length === 0 ? <p className="panel p-8 text-center font-bold">No {name} websites match these filters.</p> : cards ? (
                        <div className="space-y-3">
                            {websites.map((row) => <NicheCard key={row.domain} row={row} />)}
                        </div>
                    ) : <PublisherTable rows={websites} shell={page.shell} send={send} buyAfterPrice />}
                    <div className="flex flex-wrap gap-2">
                        {(page.data.websites?.links || []).filter((link) => link.url).map((link) => (
                            <A key={`${link.url}-${link.label}`} href={link.url} className={`inline-flex min-h-11 items-center rounded-xl px-3 text-sm font-bold ${link.active ? 'bg-brand-dark text-white' : 'border border-[#E3E5E8] bg-white'}`}>{String(link.label).replace(/<[^>]+>/g, '')}</A>
                        ))}
                    </div>
                </div>
            </section>
            {(page.data.related || []).length ? (
                <section className="bg-white px-4 pb-14 sm:px-8 lg:px-12" aria-labelledby="related-heading">
                    <div className="mx-auto w-full max-w-[1400px]">
                        <h2 id="related-heading" className="text-3xl font-extrabold">Related niches</h2>
                        <div className="mt-5 flex flex-wrap gap-2">
                            {page.data.related.map((item) => <A key={item.slug} href={`/niches/${item.slug}`} className="inline-flex min-h-11 items-center rounded-full border border-[#E3E5E8] bg-white px-4 text-[15px] font-bold hover:border-navy">{item.name}</A>)}
                        </div>
                    </div>
                </section>
            ) : null}
        </div>
    );
}

function NicheCard({ row }) {
    const publish = `/publish/${encodeURIComponent(row.id && !row.demo ? row.id : row.domain)}`;

    return (
        <article className="rounded-[20px] border border-[#E3E5E8] bg-white p-4">
            <div className="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <A href={row.demo || !row.id ? publish : `/marketplace/${row.id}`} className="text-lg font-extrabold">{row.domain}</A>
                    <ul className="mt-1 flex flex-wrap gap-x-3 text-sm text-[#4A5560]">{(row.niches || []).map((niche) => <li key={niche}>{niche}</li>)}</ul>
                    <p className="mt-1 text-sm text-[#4A5560]">{row.language}</p>
                </div>
                <div className="flex items-center gap-3">
                    <p className="text-lg font-extrabold">{row.price == null ? '' : money(row.price)}</p>
                    <A href={publish} className="inline-flex min-h-11 items-center rounded-xl bg-brand-dark px-4 text-xs font-extrabold tracking-wide text-white uppercase">Publish</A>
                </div>
            </div>
            <div className="mt-3 flex flex-wrap items-start gap-6 border-t border-[#F0F1F3] pt-3">
                <dl className="grid grid-cols-2 gap-x-4 gap-y-2 sm:grid-cols-4">
                    {[['AS', row.as], ['DA', row.da], ['DR', row.dr], ['Ahrefs keywords', compact(row.keywords)]].map(([label, value]) => (
                        <div key={label}><dt className="text-xs font-bold text-[#4A5560]">{label}</dt><dd className="font-extrabold">{value ?? ''}</dd></div>
                    ))}
                </dl>
                <div>
                    <p className="text-xs font-bold text-[#4A5560]">Ahrefs traffic</p>
                    <Sparkline seed={`${row.domain}-ahrefs`} color="#E98989" value={row.traffic} label={`Ahrefs traffic trend for ${row.domain}`} />
                </div>
                <div>
                    <p className="mb-1 text-xs font-bold text-[#4A5560]">Countries</p>
                    <div className="flex flex-col gap-1">
                        {(row.top_countries || []).slice(0, 3).map((country) => {
                            const code = String(country[0] || '');

                            return <span key={code} className="inline-flex items-center gap-1.5 text-xs font-bold"><Flag code={code.toUpperCase() === 'UK' ? 'gb' : code.toLowerCase()} />{Number(country[1] || 0).toFixed(1)}%</span>;
                        })}
                    </div>
                </div>
                <div>
                    <p className="text-xs font-bold text-[#4A5560]">Semrush traffic</p>
                    <Sparkline seed={`${row.domain}-semrush`} color="#7DCEA0" value={row.semrush_traffic} label={`Semrush traffic trend for ${row.domain}`} />
                </div>
            </div>
        </article>
    );
}

function SitesScreen({ page }) {
    const sites = page.data.sites || [];

    return (
        <section className="bg-[#F7F8FA]">
            <div className="w-full px-4 py-14 lg:px-6 lg:py-20">
                <p className="eyebrow mt-6 text-brand">Publisher lists</p>
                <h1 className="mt-3 text-4xl font-extrabold text-navy lg:text-5xl">Sites</h1>
                <p className="mt-4 max-w-[68ch] text-[17px] leading-7 text-[#4A5560]">Choose a publisher list. Each one opens the websites that match.</p>
                <div className="mt-10 grid items-stretch gap-4 sm:grid-cols-2">
                    {sites.map((site, index) => {
                        const wide = sites.length % 2 === 1 && index === sites.length - 1;

                        return (
                            <A key={site.slug} href={`/sites/${site.slug}`} className={`group flex h-full rounded-[20px] border border-[#E3E5E8] bg-white p-6 transition hover:border-brand hover:shadow-[0_18px_40px_rgba(17,17,17,0.08)] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand ${wide ? 'flex-col justify-between gap-6 sm:col-span-2 sm:flex-row sm:items-center' : 'flex-col'}`}>
                                <div className={wide ? 'max-w-3xl' : 'flex h-full flex-col'}>
                                    <p className="font-sans text-[12px] font-extrabold tracking-[0.14em] text-brand">{String(index + 1).padStart(2, '0')}</p>
                                    <h2 className={`mt-3 text-[18px] leading-snug font-extrabold text-navy group-hover:text-brand-dark ${wide ? '' : 'min-h-[2.8em]'}`}>{site.label}</h2>
                                    <p className={`mt-2 text-[15px] leading-7 text-[#4A5560] ${wide ? '' : 'flex-1'}`}>{site.about}</p>
                                </div>
                                <span className={`inline-flex shrink-0 items-center gap-1.5 text-sm font-extrabold text-brand-dark ${wide ? '' : 'mt-6'}`}>
                                    View websites
                                    <span aria-hidden="true" className="transition-transform group-hover:translate-x-0.5">→</span>
                                </span>
                            </A>
                        );
                    })}
                </div>
            </div>
        </section>
    );
}

function SiteCollectionScreen({ page, send }) {
    const nicheEditPrices = page.data.site?.kind === 'niche-edit';

    return (
        <PublisherBoard
            rows={page.data.rows || []}
            shell={page.shell}
            send={send}
            buyAfterPrice
            title={page.data.site?.headline || page.data.site?.label || 'Sites'}
            lead={page.data.site?.detail || ''}
            breadcrumb={page.data.site?.label || 'Sites'}
            demo={page.data.demo}
            categories={page.data.categories || {}}
            defaults={{ dr: page.data.defaultDr || '', type: page.data.defaultType || '' }}
            sampleNote={(page.data.rows || []).some((row) => row.sample_metrics)}
            priceMinOptions={nicheEditPrices ? [6, 8, 10] : undefined}
            priceMaxOptions={nicheEditPrices ? [8, 10, 12] : undefined}
        />
    );
}

function ToolsScreen({ page }) {
    return (
        <section className="mx-auto w-full px-4 py-12">
            <h1 className="text-4xl font-extrabold">Tools</h1>
            <div className="mt-6 grid gap-4 md:grid-cols-2">
                {(page.data.tools || []).map((tool) => (
                    <A key={tool.slug} href={`/tools/${tool.slug}`} className="panel p-5">
                        <h2 className="text-lg font-extrabold">{tool.label}</h2>
                        <p className="mt-2 text-sm text-navy/65">{tool.summary}</p>
                    </A>
                ))}
            </div>
        </section>
    );
}

function ToolScreen({ page }) {
    return <ToolView page={page} />;
}

function WishlistScreen({ page, send }) {
    return (
        <section className="relative isolate overflow-hidden bg-gradient-to-b from-[#FFF6F1] via-[#F7F8FA] to-[#EEF4FB]">
            <span className="pointer-events-none absolute inset-0 -z-10 opacity-60 [mask-image:linear-gradient(180deg,#000_0%,transparent_50%)]" style={{ backgroundImage: "url(\"data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='28' height='48' viewBox='0 0 28 48'%3E%3Cpath d='M14 0l14 8v16l-14 8L0 24V8z M14 32l14 8v16 M14 32L0 40v16' fill='none' stroke='%23FF510A' stroke-opacity='.14' stroke-width='1'/%3E%3C/svg%3E\")", backgroundSize: '28px 48px' }} aria-hidden="true" />
            <span className="pointer-events-none absolute -top-32 -left-24 -z-10 h-80 w-80 rounded-full bg-brand/10 blur-3xl" aria-hidden="true" />
            <span className="pointer-events-none absolute top-1/2 -right-32 -z-10 h-96 w-96 rounded-full bg-[#3D7BC4]/10 blur-3xl" aria-hidden="true" />
            <div className="mx-auto max-w-3xl space-y-4 px-4 py-12">
                <div className="flex items-center gap-3">
                    <span className="grid h-12 w-12 place-items-center rounded-2xl bg-gradient-to-br from-brand to-[#FF7A45] text-white shadow-[0_10px_22px_-10px_rgba(255,73,23,0.75)]" aria-hidden="true">
                        <svg viewBox="0 0 24 24" className="h-6 w-6" fill="currentColor"><path d="M12 21s-7.5-4.6-9.6-9.2C.9 8.4 3 4.5 6.8 4.5c2.1 0 3.6 1.1 5.2 3 1.6-1.9 3.1-3 5.2-3 3.8 0 5.9 3.9 4.4 7.3C19.5 16.4 12 21 12 21Z" /></svg>
                    </span>
                    <h1 className="text-4xl font-extrabold tracking-tight">Wishlist</h1>
                </div>
                <Flash flash={page.flash} errors={page.errors} />
                {(page.data.saved || []).length === 0 ? (
                    <p className="rounded-3xl border border-dashed border-[#F1C9B8] bg-white/80 p-10 text-center text-sm font-semibold text-navy/60 shadow-[0_20px_40px_-30px_rgba(21,32,41,0.4)] backdrop-blur-sm">No saved publishers yet.</p>
                ) : (page.data.saved || []).map((item) => (
                    <article key={item.domain} className="group relative flex items-center justify-between gap-3 overflow-hidden rounded-2xl border border-[#E9ECEF] bg-white/90 p-4 pl-5 shadow-[0_14px_30px_-22px_rgba(21,32,41,0.45)] backdrop-blur-sm transition-all duration-300 hover:-translate-y-0.5 hover:border-brand/40 hover:shadow-[0_20px_36px_-20px_rgba(255,73,23,0.4)] motion-reduce:transition-none">
                        <span className="absolute inset-y-0 left-0 w-1 bg-gradient-to-b from-brand to-[#FF8A5C] opacity-60 transition-opacity duration-300 group-hover:opacity-100" aria-hidden="true" />
                        <div className="flex min-w-0 items-center gap-3.5">
                            <span className="grid h-11 w-11 shrink-0 place-items-center rounded-xl bg-[#FFF1EC] text-lg font-extrabold text-brand-dark uppercase transition-colors duration-300 group-hover:bg-brand group-hover:text-white" aria-hidden="true">{String(item.domain || '?').charAt(0)}</span>
                            <div className="min-w-0"><h2 className="truncate font-extrabold">{item.domain}</h2><p className="text-sm text-navy/60">{[item.niche, item.dr ? `DR ${item.dr}` : ''].filter(Boolean).join(' · ')}</p></div>
                        </div>
                        <RemoveButton action="/wishlist" fields={{ domain: item.domain }} send={send} label="Remove" />
                    </article>
                ))}
            </div>
        </section>
    );
}

const cartCss = `@keyframes ct-up{from{opacity:0;transform:translateY(18px)}to{opacity:1;transform:none}}.ct-up{animation:ct-up .6s cubic-bezier(.22,1,.36,1) both}@keyframes ct-float{0%,100%{transform:translateY(0)}50%{transform:translateY(-10px)}}.ct-float{animation:ct-float 6s ease-in-out infinite}@keyframes ct-shine{from{transform:translateX(-120%) skewX(-12deg)}to{transform:translateX(320%) skewX(-12deg)}}.ct-shine{animation:ct-shine 3.2s ease-in-out infinite}@keyframes ct-bob{0%,100%{transform:translateY(0) rotate(-4deg)}50%{transform:translateY(-8px) rotate(4deg)}}.ct-bob{animation:ct-bob 2.6s ease-in-out infinite}@media (prefers-reduced-motion:reduce){.ct-up,.ct-float,.ct-shine,.ct-bob{animation:none}}`;

function CartScreen({ page, send }) {
    const items = page.data.items || [];
    const count = Number(page.data.quantity || 0);
    const saved = (Number(page.data.packageDiscount) || 0) + (Number(page.data.discount) || 0);

    return (
        <div className="bg-[#F6F7F9]">
            <style>{cartCss}</style>
            <section className="relative isolate overflow-hidden bg-[#151A20] px-4 pt-14 pb-28 text-white sm:px-6">
                <span className="ct-float pointer-events-none absolute -top-32 -left-24 -z-10 h-96 w-96 rounded-full bg-brand/30 blur-[110px]" aria-hidden="true" />
                <span className="ct-float pointer-events-none absolute -right-24 -bottom-40 -z-10 h-96 w-96 rounded-full bg-[#3D7BC4]/25 blur-[110px]" style={{ animationDelay: '-3s' }} aria-hidden="true" />
                <span className="pointer-events-none absolute inset-0 -z-10 opacity-[.07] [background-image:linear-gradient(#fff_1px,transparent_1px),linear-gradient(90deg,#fff_1px,transparent_1px)] [background-size:48px_48px] [mask-image:radial-gradient(ellipse_at_center,#000_20%,transparent_75%)]" aria-hidden="true" />
                <div className="ct-up mx-auto flex max-w-6xl flex-col items-center text-center">
                    <span className="grid h-16 w-16 place-items-center rounded-[20px] bg-gradient-to-br from-brand to-[#FF8A5C] shadow-[0_18px_40px_-12px_rgba(255,81,10,.9)]" aria-hidden="true">
                        <svg className="h-8 w-8" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round"><path d="M3 4h2l2.4 11.2a2 2 0 0 0 2 1.6h7.7a2 2 0 0 0 2-1.5L21 8H6" /><circle cx="10" cy="20" r="1.3" /><circle cx="17" cy="20" r="1.3" /></svg>
                    </span>
                    <h1 className="mt-5 text-4xl font-extrabold tracking-tight text-white lg:text-5xl">Cart</h1>
                    <p className="mt-3 text-white/65">{items.length === 0 ? 'Nothing here yet.' : `${count} ${count === 1 ? 'item' : 'items'} ready for checkout`}</p>
                    {items.length > 0 ? (
                        <ol className="mt-7 flex items-center gap-2 text-xs font-bold text-white/60" aria-label="Order steps">
                            <li className="inline-flex items-center gap-2 rounded-full bg-brand px-3 py-1.5 text-white">1 · Cart</li>
                            <li aria-hidden="true" className="h-px w-8 bg-white/25" />
                            <li className="inline-flex items-center gap-2 rounded-full bg-white/10 px-3 py-1.5 ring-1 ring-white/15">2 · Checkout</li>
                            <li aria-hidden="true" className="h-px w-8 bg-white/25" />
                            <li className="inline-flex items-center gap-2 rounded-full bg-white/10 px-3 py-1.5 ring-1 ring-white/15">3 · Live links</li>
                        </ol>
                    ) : null}
                </div>
            </section>

            <section className="relative mx-auto -mt-16 max-w-6xl px-4 pb-16 sm:px-6">
                <Flash flash={page.flash} errors={page.errors} />
                {items.length === 0 ? (
                    <div className="ct-up mx-auto max-w-xl rounded-[28px] bg-white p-10 text-center shadow-[0_30px_60px_-30px_rgba(17,17,17,.35)] ring-1 ring-[#E3E5E8]">
                        <span className="mx-auto grid h-20 w-20 place-items-center rounded-full bg-[#FFF1EC] text-3xl" aria-hidden="true">🛒</span>
                        <p className="mt-5 text-xl font-extrabold">The cart is empty. Add a publisher or a package first.</p>
                        <div className="mt-6 flex flex-wrap justify-center gap-3">
                            <A href="/publishers" className="inline-flex min-h-12 items-center rounded-full bg-gradient-to-r from-brand to-[#FF8A5C] px-6 font-extrabold text-white shadow-[0_14px_30px_-10px_rgba(255,81,10,.85)] transition hover:-translate-y-0.5">Browse publishers</A>
                            <A href="/packages" className="inline-flex min-h-12 items-center rounded-full border border-navy/15 px-6 font-extrabold transition hover:border-navy">View packages</A>
                        </div>
                    </div>
                ) : (
                    <div className="grid items-start gap-6 lg:grid-cols-[minmax(0,1fr)_380px]">
                        <div className="space-y-4">
                            {items.map((item, index) => {
                                const name = item.display_name || item.domain || '';
                                const prefix = (item.price_prefix || '').trim();
                                const lineTotal = Number(item.price) * Number(item.quantity || 1);
                                const priced = Number.isFinite(Number(item.price));

                                return (
                                    <article key={item.line || item.domain} className="ct-up group relative overflow-hidden rounded-[24px] bg-white p-5 shadow-[0_14px_34px_-24px_rgba(17,17,17,.4)] ring-1 ring-[#E3E5E8] transition duration-300 hover:-translate-y-0.5 hover:shadow-[0_26px_50px_-26px_rgba(255,81,10,.5)] hover:ring-brand/40 sm:p-6" style={{ animationDelay: `${index * 90}ms` }}>
                                        <span className="absolute inset-y-0 left-0 w-1 origin-top scale-y-0 bg-gradient-to-b from-brand to-[#FF8A5C] transition duration-300 group-hover:scale-y-100" aria-hidden="true" />
                                        <div className="flex flex-wrap items-start gap-4">
                                            <span className="grid h-12 w-12 shrink-0 place-items-center bg-[#FFF1EC] text-lg font-extrabold text-brand-dark transition duration-300 group-hover:bg-brand group-hover:text-white" style={{ clipPath: 'polygon(50% 0%, 95% 25%, 95% 75%, 50% 100%, 5% 75%, 5% 25%)' }} aria-hidden="true">{name.trim().charAt(0).toUpperCase() || '?'}</span>
                                            <div className="min-w-0 flex-1">
                                                <div className="flex flex-wrap items-center gap-2">
                                                    <h2 className="truncate text-lg font-extrabold">{item.kind === 'package' ? (name || 'Package') : `Publish on ${name}`}</h2>
                                                    <span className="rounded-full bg-[#F2F4F6] px-2.5 py-0.5 text-[11px] font-bold tracking-wide text-navy/60 uppercase">{item.kind === 'package' ? 'Package' : 'Publisher'}</span>
                                                </div>
                                                <p className="mt-1 text-sm text-navy/60">{item.order_label || 'Guest post'} · Qty {item.quantity}{Array.isArray(item.websites) && item.websites.length ? ` · ${item.websites.join(', ')}` : ''}</p>
                                            </div>
                                            <p className="text-xl font-extrabold tabular-nums">{priced ? `${prefix ? `${prefix} ` : ''}${money(lineTotal)}` : 'Price on request'}</p>
                                        </div>
                                        <div className="mt-4 flex flex-wrap items-center justify-end gap-2 border-t border-dashed border-[#E3E5E8] pt-4">
                                            {item.kind !== 'package' ? <QuantityForm item={item} send={send} /> : null}
                                            <RemoveButton action="/cart" fields={{ line: item.line, domain: item.domain }} send={send} label="Remove" />
                                        </div>
                                    </article>
                                );
                            })}
                            <div className="ct-up flex flex-wrap items-center justify-between gap-3 px-1" style={{ animationDelay: `${items.length * 90}ms` }}>
                                <A href="/publishers" className="text-sm font-bold text-brand-dark hover:underline">← Keep shopping</A>
                                <RemoveButton action="/cart/clear" method="POST" fields={{}} send={send} label="Clear cart" />
                            </div>
                        </div>

                        <aside className="ct-up relative isolate overflow-hidden rounded-[28px] bg-[#151A20] p-6 text-white shadow-[0_34px_70px_-30px_rgba(255,81,10,.6)] ring-1 ring-white/10 lg:sticky lg:top-24" style={{ animationDelay: '150ms' }}>
                            <span className="pointer-events-none absolute -top-20 -right-16 -z-10 h-56 w-56 rounded-full bg-brand/35 blur-3xl" aria-hidden="true" />
                            <p className="text-xs font-extrabold tracking-[0.12em] text-[#FF8A5C] uppercase">Order summary</p>
                            <div className="mt-5 space-y-3 text-sm">
                                <p className="flex justify-between text-white/75"><span>Subtotal</span><strong className="text-white tabular-nums">{money(page.data.subtotal)}</strong></p>
                                {page.data.packageDiscount > 0 ? <p className="flex justify-between text-white/75"><span>Package discount</span><strong className="text-[#5EE0B5] tabular-nums">-{money(page.data.packageDiscount)}</strong></p> : null}
                                {page.data.discount > 0 ? <p className="flex justify-between text-white/75"><span>{page.data.offerLabel || 'Coupon'} {page.data.coupon}</span><strong className="text-[#5EE0B5] tabular-nums">-{money(page.data.discount)}</strong></p> : null}
                            </div>
                            <div className="mt-5 flex items-end justify-between border-t border-white/10 pt-5">
                                <span className="text-sm font-bold text-white/70">Total</span>
                                <span className="font-display text-4xl font-black tabular-nums">{money(page.data.total)}</span>
                            </div>
                            {saved > 0 ? <p className="mt-3 inline-flex rounded-full bg-[#5EE0B5]/15 px-3 py-1 text-xs font-bold text-[#5EE0B5] ring-1 ring-[#5EE0B5]/30">You save {money(saved)}</p> : null}
                            <div className="ct-dark mt-5 rounded-2xl bg-white p-4 text-navy">
                                {page.data.firstOrderOnly ? <p className="text-sm text-navy/70">Your first order includes the required 10% new-customer offer.</p> : <CouponBox coupon={page.data.coupon} send={send} />}
                            </div>
                            <A href="/cart/checkout" className="group relative mt-5 flex min-h-14 w-full items-center justify-center gap-3 overflow-hidden rounded-full bg-gradient-to-r from-brand to-[#FF8A5C] text-base font-extrabold text-white shadow-[0_0_0_4px_rgba(255,81,10,0.25),0_16px_36px_-10px_rgba(255,81,10,0.95)] transition hover:-translate-y-0.5">
                                <span className="ct-shine pointer-events-none absolute inset-y-0 left-0 w-1/4 bg-white/35 blur-md" aria-hidden="true" />
                                <span className="relative">Checkout</span>
                                <span className="relative grid h-8 w-8 place-items-center rounded-full bg-white text-brand transition group-hover:translate-x-1" aria-hidden="true">→</span>
                            </A>
                            <ul className="mt-5 grid grid-cols-3 gap-2 text-center text-[11px] font-bold text-white/60">
                                <li className="rounded-xl bg-white/5 px-2 py-2.5 ring-1 ring-white/10"><span className="block text-base" aria-hidden="true">🔒</span>Secure payment</li>
                                <li className="rounded-xl bg-white/5 px-2 py-2.5 ring-1 ring-white/10"><span className="block text-base" aria-hidden="true">✓</span>Checked sites</li>
                                <li className="rounded-xl bg-white/5 px-2 py-2.5 ring-1 ring-white/10"><span className="block text-base" aria-hidden="true">📈</span>Live report</li>
                            </ul>
                        </aside>
                    </div>
                )}
            </section>
        </div>
    );
}

function QuantityForm({ item, send }) {
    const { submit, pending } = useSend(send);

    return (
        <form className="flex gap-2" onSubmit={(event) => { event.preventDefault(); submit('/cart', 'PATCH', { line: item.line, quantity: Number(new FormData(event.currentTarget).get('quantity')) }); }}>
            <input className="field w-20 rounded-full! text-center" type="number" name="quantity" min="1" max="20" defaultValue={item.quantity} aria-label="Quantity" />
            <button className="btn-outline rounded-full!" type="submit" disabled={pending}>Update</button>
        </form>
    );
}

function CouponBox({ coupon, send }) {
    const { submit, pending, errors } = useSend(send);
    const [code, setCode] = useState('');

    if (coupon) {
        return (
            <div className="rounded-2xl border border-dashed border-[#E3E5E8] bg-[#FFF8F5] p-4">
                <p className="text-sm font-extrabold">Coupon {coupon} is applied.</p>
                <button className="btn-outline mt-3" type="button" disabled={pending} onClick={() => submit('/cart/coupon', 'DELETE', {})}>Remove</button>
            </div>
        );
    }

    return (
        <div className="flex flex-wrap gap-2">
            <input className="field max-w-xs uppercase" name="coupon_code" maxLength={40} placeholder="Coupon code" aria-label="Coupon code" value={code} onChange={(event) => setCode(event.target.value)} />
            <button className="btn-navy rounded-xl bg-[#FF4917] px-5 font-extrabold text-white shadow-[0_8px_18px_-8px_rgba(255,73,23,0.7)] hover:bg-[#D63A10]" type="button" disabled={pending} onClick={() => submit('/cart/coupon', 'POST', { coupon_code: code })}>Apply</button>
            {Object.values(errors).flat().slice(0, 1).map((message) => <p key={message} className="w-full text-sm font-bold text-brand-dark" role="alert">{message}</p>)}
        </div>
    );
}

function RemoveButton({ action, method = 'DELETE', fields, send, label, className = 'btn-outline rounded-full! transition hover:border-brand hover:text-brand-dark' }) {
    const { submit, pending } = useSend(send);

    return <button className={className} type="button" disabled={pending} onClick={() => submit(action, method, fields)}>{label}</button>;
}

function CheckoutScreen({ page, send }) {
    const items = page.data.items || [];
    const reward = page.data.couponPopup?.code ? page.data.couponPopup : null;
    const showCouponChoice = Boolean(reward) && !page.flash?.saved_coupon_popup;
    const { submit, pending } = useSend(send);
    const couponAction = useSend(send);
    const errors = couponAction.errors;
    const formRef = useRef(null);
    const [previewReady, setPreviewReady] = useState(false);
    const [previewAsk, setPreviewAsk] = useState(0);

    function place() {
        const form = formRef.current;
        if (!form || !form.reportValidity()) {
            return;
        }
        const data = new FormData(form);
        const fields = { items: items.map(() => ({})), coupon_code: page.data.coupon || '' };
        data.forEach((value, key) => {
            const match = key.match(/^items\[(\d+)\]\[(.+)\]$/);
            if (match) {
                fields.items[Number(match[1])][match[2]] = value;
            }
        });
        submit('/cart/checkout', 'POST', fields);
    }

    return (
        <section className="relative isolate overflow-hidden bg-gradient-to-b from-[#FFF6F2] via-[#F7F8FA] to-[#FFF1EA]">
            <span aria-hidden="true" className="pointer-events-none absolute inset-0 -z-10 bg-[radial-gradient(#FF4917_1px,transparent_1px)] [background-size:22px_22px] opacity-[0.08]" />
            <span aria-hidden="true" className="pointer-events-none absolute -top-24 -left-24 -z-10 h-80 w-80 rounded-full bg-[#FF4917]/20 blur-3xl" />
            <span aria-hidden="true" className="pointer-events-none absolute top-1/2 -right-32 -z-10 h-96 w-96 rounded-full bg-[#FF8A5C]/20 blur-3xl" />
            <span aria-hidden="true" className="pointer-events-none absolute bottom-0 left-1/3 -z-10 h-72 w-72 rounded-full bg-[#111111]/5 blur-3xl" />
            {showCouponChoice ? (
                <div className="fixed inset-0 z-[100] flex items-center justify-center bg-navy/45 p-4" role="dialog" aria-modal="true" aria-labelledby="saved-coupon-select-title">
                    <div className="w-full max-w-md rounded-2xl border border-navy/10 bg-white p-6">
                        <h2 id="saved-coupon-select-title" className="font-display text-2xl font-semibold">Your new coupon</h2>
                        <p className="mt-2 text-sm leading-6 text-navy/70">{reward.discount_summary} on a package or an individual backlink. Apply this coupon before you place the order.</p>
                        <p className="mt-4 rounded-xl bg-[#f2f2f2] px-4 py-3 text-center font-sans text-2xl font-semibold tracking-wide">{reward.code}</p>
                        {Object.values(errors).flat().slice(0, 1).map((message) => <p key={message} className="mt-3 text-sm text-red-800" role="alert">{message}</p>)}
                        <div className="mt-4">
                            <button className="inline-flex min-h-11 w-full items-center justify-center rounded-xl bg-brand px-4 py-2.5 text-sm font-medium text-white hover:bg-brand-dark" type="button" disabled={couponAction.pending} onClick={() => couponAction.submit('/cart/coupon', 'POST', { coupon_code: reward.code })}>Apply</button>
                        </div>
                    </div>
                </div>
            ) : null}
            <div className="mx-auto w-full max-w-7xl px-4 py-10 lg:px-6">
                <div className="relative isolate overflow-hidden rounded-3xl bg-[#111111] px-6 py-12 text-center shadow-[0_24px_50px_-28px_rgba(17,17,17,0.7)] lg:py-14">
                    <img src="/images/hero/hero-typing-laptop.jpg" alt="" aria-hidden="true" className="absolute inset-0 -z-20 h-full w-full object-cover opacity-30" />
                    <span aria-hidden="true" className="absolute inset-0 -z-10 bg-[radial-gradient(ellipse_at_top,rgba(255,73,23,0.35),transparent_60%),linear-gradient(180deg,rgba(17,17,17,0.55),#111111)]" />
                    <span aria-hidden="true" className="absolute inset-x-0 top-0 h-1 bg-gradient-to-r from-transparent via-[#FF4917] to-transparent" />
                    <h1 className="text-4xl font-extrabold text-white lg:text-5xl">Checkout</h1>
                    <span aria-hidden="true" className="mx-auto mt-4 block h-1 w-16 rounded-full bg-gradient-to-r from-[#FF4917] to-[#FF8A5C]" />
                    <p className="mx-auto mt-4 max-w-2xl text-[15px] leading-7 text-white/75">{page.data.firstOrderOnly ? 'Your first order includes the required 10% new-customer offer. Preview the sample blog here before payment.' : 'Preview the sample blog on this page. Payment stays closed until you choose to continue.'}</p>
                </div>
                <div className="mt-4"><Flash flash={page.flash} errors={{ ...page.errors, ...errors }} /></div>
                <form ref={formRef} className="mt-6 grid gap-5 lg:grid-cols-[minmax(0,1.35fr)_minmax(280px,0.65fr)]" onSubmit={(event) => { event.preventDefault(); event.stopPropagation(); }}>
                    <div className="space-y-4">
                        {items.length === 0 ? <p className="panel p-8 text-sm text-navy/60">The cart is empty. Add a publisher or a package first.</p> : items.map((item, index) => <CheckoutItem key={item.line || index} item={item} index={index} page={page} previewAsk={index === 0 ? previewAsk : 0} onPreviewed={() => setPreviewReady(true)} />)}
                    </div>
                    <aside className="panel relative h-fit space-y-3 overflow-hidden rounded-2xl border-2 border-[#FF4917]/40 bg-gradient-to-b from-[#FFF4EF] to-white p-5 shadow-[0_18px_40px_-22px_rgba(255,73,23,0.55)] lg:sticky lg:top-24">
                        <span aria-hidden="true" className="absolute inset-x-0 top-0 h-1.5 bg-gradient-to-r from-[#FF4917] to-[#FF8A5C]" />
                        <h2 className="flex items-center gap-2 border-b border-dashed border-[#FF4917]/30 pb-3 text-lg font-extrabold"><span aria-hidden="true" className="grid h-8 w-8 place-items-center rounded-lg bg-[#111111] text-sm text-white">🧾</span>Order summary</h2>
                        <p className="flex justify-between"><span>Items</span><strong>{page.data.quantity}</strong></p>
                        <p className="flex justify-between"><span>Subtotal</span><strong>{money(page.data.subtotal)}</strong></p>
                        {page.data.packageDiscount > 0 ? <p className="flex justify-between"><span>Package discount</span><strong>-{money(page.data.packageDiscount)}</strong></p> : null}
                        {page.data.discount > 0 ? <p className="flex justify-between"><span>{page.data.offerLabel || 'Discount'} {page.data.coupon}</span><strong>-{money(page.data.discount)}</strong></p> : null}
                        <p className="flex items-center justify-between rounded-xl bg-[#111111] px-4 py-3 text-lg font-extrabold text-white"><span>Total</span><span className="text-[#FF8A5C]">{money(page.data.total)}</span></p>
                        {page.data.firstOrderOnly ? <p className="text-sm text-navy/70">The 10% first-order offer is included. Other coupons can be used after this order is paid.</p> : <CouponBox coupon={page.data.coupon} send={send} />}
                        {items.length === 0 ? null : previewReady ? (
                            <button className="group inline-flex min-h-12 w-full items-center justify-center gap-2 rounded-xl bg-gradient-to-r from-[#FF4917] to-[#FF7A45] px-5 text-sm font-extrabold tracking-wide text-white uppercase shadow-[0_12px_26px_-10px_rgba(255,73,23,0.7)] ring-1 ring-[#FF4917]/40 transition hover:-translate-y-0.5 hover:shadow-[0_16px_30px_-10px_rgba(255,73,23,0.85)] disabled:opacity-60" type="button" disabled={pending} onClick={place}>{pending ? 'Placing…' : 'Continue to payment'}<span aria-hidden="true" className="transition group-hover:translate-x-1">→</span></button>
                        ) : (
                            <button className="group inline-flex min-h-12 w-full items-center justify-center gap-2 rounded-xl bg-gradient-to-r from-[#FF4917] to-[#FF7A45] px-5 text-sm font-extrabold tracking-wide text-white uppercase shadow-[0_12px_26px_-10px_rgba(255,73,23,0.7)] ring-1 ring-[#FF4917]/40 transition hover:-translate-y-0.5 hover:shadow-[0_16px_30px_-10px_rgba(255,73,23,0.85)] disabled:opacity-60" type="button" onClick={() => setPreviewAsk((count) => count + 1)}>Preview sample blog</button>
                        )}
                        <A href="/cart" className="inline-flex min-h-11 w-full items-center justify-center rounded-xl border-2 border-[#111111] text-sm font-extrabold text-[#111111] transition hover:bg-[#111111] hover:text-white">← Back to cart</A>
                    </aside>
                </form>
            </div>
        </section>
    );
}

function CheckoutItem({ item, index, page, previewAsk = 0, onPreviewed }) {
    const prefix = (item.price_prefix || '').trim();
    const total = Number(item.price) * Number(item.quantity || 1);
    const articleRef = useRef(null);
    const [studioOpen, setStudioOpen] = useState(false);
    const [capturedTargetUrl, setCapturedTargetUrl] = useState('');
    const [topic, setTopic] = useState(() => nestedOld(page, `items.${index}.article_topic`) || item.content_topic || '');
    const [anchor, setAnchor] = useState(() => nestedOld(page, `items.${index}.anchor_text`) || '');
    const [keywords, setKeywords] = useState(() => nestedOld(page, `items.${index}.keywords`) || '');
    const [requirements, setRequirements] = useState(() => nestedOld(page, `items.${index}.requirements`) || '');
    const websites = Array.isArray(item.websites) ? item.websites.filter(Boolean) : [];
    const hostDomain = item.kind === 'package' ? (websites[0] || '') : (item.domain || websites[0] || '');
    const niche = item.niche && item.niche !== 'Packages' ? item.niche : '';

    useEffect(() => {
        if (previewAsk > 0) {
            openStudio();
        }
    }, [previewAsk]);

    function openStudio() {
        const rawUrl = articleRef.current?.querySelector(`input[name="items[${index}][target_url]"]`)?.value?.trim() || '';
        const format = articleRef.current?.querySelector(`input[name="items[${index}][url_format]"]:checked`)?.value || 'https';
        const fullUrl = rawUrl
            ? (/^https?:\/\//i.test(rawUrl) ? rawUrl : `${format === 'http' ? 'http' : 'https'}://${rawUrl}`)
            : '';
        setCapturedTargetUrl(fullUrl);
        setStudioOpen(true);
    }

    return (
        <article ref={articleRef} className="panel space-y-4 rounded-2xl border border-[#E3E5E8] border-l-4 border-l-[#FF4917] bg-white p-5 shadow-[0_10px_28px_-20px_rgba(17,17,17,0.3)]">
            <div className="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <h2 className="text-lg font-extrabold">{item.kind === 'package' ? item.display_name : `Publish on ${item.display_name || item.domain}`}</h2>
                    <p className="text-sm text-navy/65">{item.order_label} · Qty {item.quantity}{Array.isArray(item.websites) && item.websites.length ? ` · ${item.websites.join(', ')}` : ''}</p>
                    <p className="mt-1 font-extrabold text-brand-dark">{prefix ? `${prefix} ` : ''}{money(total)}</p>
                </div>
                <button
                    type="button"
                    onClick={openStudio}
                    className="inline-flex h-10 cursor-pointer items-center gap-1.5 rounded-xl bg-[#111111] px-4 text-xs font-bold text-white shadow-[0_8px_18px_-8px_rgba(17,17,17,0.6)] ring-2 ring-[#FF4917]/50 transition hover:-translate-y-0.5 hover:bg-[#FF4917]"
                >
                    <span aria-hidden="true">✦</span> AI Sample Blog (Claude)
                </button>
            </div>
            <input type="hidden" name={`items[${index}][line]`} value={item.line} />
            <div className="grid gap-3 md:grid-cols-2">
                <TargetUrlField className="md:col-span-2" index={index} defaultUrl={nestedOld(page, `items.${index}.target_url`)} defaultFormat={nestedOld(page, `items.${index}.url_format`) || 'https'} error={page.errors?.[`items.${index}.target_url`]?.[0]} />
                <label className="text-sm font-extrabold">Anchor text *<input className="field mt-1" name={`items[${index}][anchor_text]`} value={anchor} onChange={(e) => setAnchor(e.target.value)} required minLength={15} maxLength={20} placeholder="15–20 characters" /><span className="mt-1 block text-xs font-semibold text-navy/55">Use 15–20 characters.</span></label>
                <label className="text-sm font-extrabold">Article topic *<input className="field mt-1" name={`items[${index}][article_topic]`} value={topic} onChange={(e) => setTopic(e.target.value)} required maxLength={255} /></label>
                <KeywordField name={`items[${index}][keywords]`} externalValue={keywords} onChangeExternal={setKeywords} />
                <label className="text-sm font-extrabold md:col-span-2">Additional requirements<textarea className="field mt-1 min-h-24" name={`items[${index}][requirements]`} value={requirements} onChange={(e) => setRequirements(e.target.value)} maxLength={5000} /></label>
            </div>
            <SampleBlogStudio
                open={studioOpen}
                onClose={() => setStudioOpen(false)}
                initial={{
                    topic,
                    keywords,
                    targetUrl: capturedTargetUrl,
                    anchorText: anchor,
                    hostDomain,
                    niche,
                }}
                onGenerated={() => {
                    onPreviewed?.();
                }}
                onApply={({ title: generatedTitle, keywords: usedKeywords, summary }) => {
                    if (generatedTitle) {
                        setTopic(generatedTitle.slice(0, 255));
                    }
                    if (usedKeywords) {
                        setKeywords(usedKeywords);
                    }
                    if (summary) {
                        setRequirements((prev) => (prev ? `${prev}\n\n${summary}` : summary).slice(0, 5000));
                    }
                }}
            />
        </article>
    );
}

function nestedOld(page, key) {
    let cursor = page?.old || {};

    for (const part of key.split('.')) {
        if (cursor == null || typeof cursor !== 'object') {
            return '';
        }
        cursor = cursor[part];
    }

    return cursor == null ? '' : String(cursor);
}

function KeywordField({ name, externalValue, onChangeExternal }) {
    const [internalValue, setInternalValue] = useState('');
    const value = externalValue !== undefined ? externalValue : internalValue;
    const setValue = onChangeExternal || setInternalValue;
    const count = value.split(',').map((item) => item.trim()).filter(Boolean).length;

    return (
        <label className="text-sm font-extrabold md:col-span-2">Keywords
            <input className="field mt-1" name={name} value={value} maxLength={500} placeholder="keyword one, keyword two" onChange={(event) => {
                const next = event.target.value;
                const words = next.split(',').map((item) => item.trim()).filter(Boolean);
                if (words.length > 5 && next.trim().endsWith(',')) {
                    return;
                }
                if (words.length > 5) {
                    return;
                }
                setValue(next);
            }} />
            <span className="mt-1 block text-xs font-semibold text-navy/55">{Math.min(count, 5)} / 5 keywords.</span>
        </label>
    );
}

function PublishScreen({ page, send }) {
    return <PublishView page={page} send={send} />;
}

function MarketplaceScreen({ page, send }) {
    return <MarketplaceView page={page} send={send} />;
}

let cachedFirebaseConfig = null;

async function resolveFirebaseConfig(initialConfig) {
    if (initialConfig?.apiKey && initialConfig?.authDomain && initialConfig?.projectId) {
        cachedFirebaseConfig = initialConfig;

        return initialConfig;
    }

    if (cachedFirebaseConfig) {
        return cachedFirebaseConfig;
    }

    try {
        const loginPayload = await loadPage('/login');
        if (loginPayload?.firebase?.apiKey) {
            cachedFirebaseConfig = loginPayload.firebase;

            return cachedFirebaseConfig;
        }
    } catch {
        return null;
    }

    return null;
}

function GoogleLogoIcon() {
    return (
        <svg viewBox="0 0 48 48" className="size-5 shrink-0" aria-hidden="true">
            <path fill="#EA4335" d="M24 9.5c3.54 0 6.71 1.22 9.21 3.6l6.85-6.85C35.9 2.38 30.47 0 24 0 14.62 0 6.51 5.38 2.56 13.22l7.98 6.19C12.43 13.72 17.74 9.5 24 9.5Z" transform="translate(0 4)" />
            <path fill="#4285F4" d="M46.98 24.55c0-1.57-.15-3.09-.38-4.55H24v9.02h12.94c-.58 2.96-2.26 5.48-4.71 7.18l7.62 5.91c4.45-4.1 7.13-10.14 7.13-17.56Z" />
            <path fill="#FBBC05" d="M10.53 28.59a14.4 14.4 0 0 1 0-9.18l-7.98-6.19a23.98 23.98 0 0 0 0 21.56l7.98-6.19Z" transform="translate(0 1)" />
            <path fill="#34A853" d="M24 48c6.47 0 11.91-2.13 15.88-5.79l-7.62-5.91c-2.12 1.42-4.83 2.27-8.26 2.27-6.26 0-11.57-4.22-13.47-9.91l-7.98 6.19C6.51 42.62 14.62 48 24 48Z" />
        </svg>
    );
}

function GoogleAuthSection({ firebaseConfig, disabled = false, compact = false }) {
    const [googlePending, setGooglePending] = useState(false);
    const [googleError, setGoogleError] = useState('');

    async function continueWithGoogle() {
        setGooglePending(true);
        setGoogleError('');
        let firebase;

        try {
            const config = await resolveFirebaseConfig(firebaseConfig);
            firebase = await firebaseAuth(config);

            if (!firebase) {
                setGoogleError('Google sign-in could not load. Please try again.');

                return;
            }

            const result = await firebase.signInWithPopup(firebase.auth, new firebase.GoogleAuthProvider());
            const response = await submitForm('/login/google/firebase', 'POST', {
                id_token: await result.user.getIdToken(),
            });

            if (response.redirect) {
                window.location.assign(response.redirect);

                return;
            }

            setGoogleError(response.errors?.google?.[0] || response.message || 'Google sign-in failed. Please try again.');
        } catch (failure) {
            setGoogleError(failure.payload?.errors?.google?.[0] || failure.payload?.message || googleSignInMessage(failure.code));
        } finally {
            setGooglePending(false);

            if (firebase?.auth?.currentUser) {
                await firebase.signOut(firebase.auth).catch(() => {});
            }
        }
    }

    return (
        <div className={`flex flex-col ${compact ? 'gap-2' : 'gap-3.5'}`}>
            <div className="flex items-center gap-3.5 text-[11px] font-semibold tracking-[0.14em] text-[#64788A] uppercase">
                <span className="h-px flex-1 bg-[#C7D4E0]" />
                <span>or</span>
                <span className="h-px flex-1 bg-[#C7D4E0]" />
            </div>
            <button
                type="button"
                className={`auth-google-btn inline-flex w-full cursor-pointer items-center justify-center gap-3 rounded-xl border border-white/80 bg-white/80 px-4 text-sm font-semibold text-[#10202D] ring-1 ring-[#B8C8D8]/65 shadow-[0_4px_14px_-4px_rgba(16,32,45,0.12)] backdrop-blur-md transition hover:-translate-y-0.5 hover:bg-white/95 hover:ring-[#8FA8BF] hover:shadow-[0_10px_22px_-10px_rgba(16,32,45,0.28)] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#FF4917] disabled:cursor-not-allowed disabled:opacity-60 ${compact ? 'min-h-10 py-2' : 'min-h-12 py-3'}`}
                disabled={googlePending || disabled}
                onClick={continueWithGoogle}
            >
                <GoogleLogoIcon />
                <span>{googlePending ? 'Opening Google…' : 'Continue with Google'}</span>
            </button>
            {googleError ? <p className="rounded-xl border border-[#FF4917]/25 bg-[#FFF1EC] px-4 py-3 text-sm font-semibold text-[#B9300C]" role="alert">{googleError}</p> : null}
        </div>
    );
}

function LoginVisualPanel({ compact = false }) {
    return (
        <aside className={`relative hidden flex-col justify-between overflow-hidden bg-[linear-gradient(160deg,#090E14_0%,#0C131B_55%,#0A1017_100%)] text-white backdrop-blur-xl lg:flex ${compact ? 'p-6 lg:p-7' : 'p-8 lg:p-10'}`} aria-hidden="true">
            <div className="pointer-events-none absolute inset-0 bg-[radial-gradient(65%_50%_at_75%_18%,rgba(255,73,23,0.18),transparent_62%),radial-gradient(50%_50%_at_18%_90%,rgba(45,212,191,0.1),transparent_60%)]" />

            <div className="relative z-10 flex items-center">
                <span className="inline-flex items-center gap-2 rounded-full border border-white/15 bg-white/[0.07] px-3.5 py-1.5 text-xs font-semibold tracking-wide text-white/85 backdrop-blur-md">
                    Verified Publisher Network
                </span>
            </div>

            <div className={`relative z-10 flex items-center justify-center ${compact ? 'my-3' : 'my-4'}`}>
                <div className={`relative w-full ${compact ? 'max-w-[280px]' : 'max-w-[360px]'}`}>
                    <div className="auth-float relative overflow-hidden rounded-3xl border border-white/12 bg-[#090E14]/60 shadow-[0_24px_56px_-18px_rgba(0,0,0,0.75)] ring-1 ring-[#FF4917]/15">
                        <img
                            src="/images/auth/linksbee-login-graphic.jpg?v=2"
                            alt=""
                            className="block aspect-square w-full object-cover"
                        />
                        <div className="pointer-events-none absolute inset-0 bg-[radial-gradient(circle_at_50%_50%,transparent_58%,rgba(9,14,20,0.55)_100%)]" />
                    </div>

                    <div className="auth-float-delayed absolute -bottom-3 left-3 rounded-2xl border border-white/20 bg-[#0D1620]/80 px-3.5 py-2 shadow-[0_14px_28px_rgba(0,0,0,0.45)] backdrop-blur-md">
                        <p className="text-[10px] font-semibold tracking-[0.14em] text-[#FFB199] uppercase">Live Placements</p>
                        <p className="mt-0.5 font-display text-sm font-bold text-white">Real-time link tracking</p>
                    </div>
                </div>
            </div>

            <div className="relative z-10 mt-2 space-y-2">
                <p className="text-[11px] font-semibold tracking-[0.16em] text-[#FF8B66] uppercase">Your next placement</p>
                <h2 className={`font-display font-bold leading-snug text-white ${compact ? 'text-xl' : 'text-2xl'}`}>Authority links, tracked from order to live URL.</h2>
                <p className="text-sm leading-6 text-[#9FB3C6]">Monitor placements, review published backlinks, and manage invoices in one calm workspace.</p>
            </div>
        </aside>
    );
}

function LoginScreen({ page, send }) {
    const { submit, pending, errors } = useSend(send);
    const [showPassword, setShowPassword] = useState(false);
    const merged = { ...page.errors, ...errors };
    const emailError = merged.email?.[0];
    const passwordError = merged.password?.[0];
    const rest = { ...merged };
    delete rest.email;
    delete rest.password;

    return (
        <section className="relative isolate flex min-h-[calc(100dvh-4.75rem)] items-center overflow-hidden bg-[linear-gradient(145deg,#D5E1EE_0%,#C6D6E7_50%,#D3DFEC_100%)] px-4 py-8 sm:px-6 lg:px-10 lg:py-12" aria-label="Customer sign in">
            <div className="pointer-events-none absolute inset-0 -z-10 bg-[radial-gradient(48%_55%_at_10%_12%,rgba(255,73,23,0.22),transparent_60%),radial-gradient(46%_52%_at_88%_85%,rgba(14,116,144,0.24),transparent_60%),radial-gradient(36%_42%_at_52%_20%,rgba(59,130,246,0.16),transparent_62%)]" aria-hidden="true" />
            <div className="pointer-events-none absolute -top-24 -left-16 -z-10 h-80 w-80 rounded-full bg-[#FF4917]/15 blur-3xl" aria-hidden="true" />
            <div className="pointer-events-none absolute -right-16 -bottom-24 -z-10 h-96 w-96 rounded-full bg-[#0EA5E9]/16 blur-3xl" aria-hidden="true" />
            <div className="relative mx-auto w-full max-w-[980px]">
                <div className="grid overflow-hidden rounded-[28px] border border-white/65 bg-white/35 shadow-[0_28px_64px_-24px_rgba(14,26,36,0.38),inset_0_1px_0_rgba(255,255,255,0.75)] backdrop-blur-2xl lg:grid-cols-[minmax(0,1.04fr)_minmax(0,0.96fr)]">
                    <div className="flex flex-col justify-center gap-6 bg-white/70 p-6 backdrop-blur-xl sm:p-9 lg:border-r lg:border-white/45 lg:p-11">
                        <div className="flex flex-col gap-2">
                            <img src="/images/brand/linksbee-logo.png?v=2" alt="LinksBee" width="893" height="251" className="mb-1 h-9 w-auto self-start object-contain" />
                            <p className="eyebrow text-[#D63A10]">Customer access</p>
                            <h1 className="font-display text-3xl font-extrabold tracking-tight text-[#0F1E2A]">Welcome back</h1>
                            <p className="text-sm leading-6 text-[#4D6275]">Sign in to track your placements, orders, and backlinks.</p>
                        </div>
                        <Flash flash={page.flash} errors={rest} />
                        <form className="flex flex-col gap-5" onSubmit={(event) => {
                            event.preventDefault();
                            const data = new FormData(event.currentTarget);
                            const payload = {};
                            data.forEach((value, key) => { payload[key] = value; });
                            submit('/login', 'POST', payload);
                        }}>
                            <div className="flex flex-col gap-2">
                                <label className="text-sm font-semibold text-[#10202D]" htmlFor="email">Email address</label>
                                <input id="email" className="field border-white/80 bg-white/70 ring-1 ring-[#A8BCD0]/55 backdrop-blur-sm focus:bg-white/95 aria-invalid:border-brand-dark" name="email" type="email" autoComplete="email" required placeholder="Enter your email" defaultValue={page.old?.email || ''} aria-invalid={emailError ? 'true' : undefined} aria-describedby={emailError ? 'email-error' : undefined} />
                                {emailError ? <p id="email-error" className="text-sm font-semibold text-brand-dark" role="alert">{emailError}</p> : null}
                            </div>
                            <div className="flex flex-col gap-2">
                                <div className="flex items-center justify-between gap-3">
                                    <label className="text-sm font-semibold text-[#10202D]" htmlFor="password">Password</label>
                                    <a className="text-sm font-semibold text-brand-dark hover:underline focus-visible:rounded focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand" href="/forgot-password">Forgot password?</a>
                                </div>
                                <div className="relative">
                                    <input id="password" className="field border-white/80 bg-white/70 pr-16 ring-1 ring-[#A8BCD0]/55 backdrop-blur-sm focus:bg-white/95 aria-invalid:border-brand-dark" name="password" type={showPassword ? 'text' : 'password'} autoComplete="current-password" required placeholder="Enter your password" aria-invalid={passwordError ? 'true' : undefined} aria-describedby={passwordError ? 'password-error' : undefined} />
                                    <button type="button" className="absolute top-1/2 right-3 -translate-y-1/2 rounded px-1 text-xs font-semibold text-[#4D6275] hover:text-[#10202D] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand" aria-pressed={showPassword} onClick={() => setShowPassword((value) => !value)}>{showPassword ? 'Hide' : 'Show'}</button>
                                </div>
                                {passwordError ? <p id="password-error" className="text-sm font-semibold text-brand-dark" role="alert">{passwordError}</p> : null}
                            </div>
                            <label className="flex min-h-6 cursor-pointer items-center gap-2.5 text-sm text-[#4D6275]">
                                <input name="remember" type="checkbox" value="1" defaultChecked={Boolean(page.old?.remember)} className="size-4 rounded border-[#B8C8D8] accent-brand" />
                                Remember me
                            </label>
                            <button className="btn-primary min-h-12 w-full" type="submit" disabled={pending}>{pending ? 'Signing in…' : 'Sign in'}</button>
                        </form>
                        <GoogleAuthSection firebaseConfig={page.firebase} disabled={pending} />
                        <p className="text-center text-sm text-[#4D6275]">New to BacklinkPro? <A href="/register" className="font-bold text-brand-dark hover:underline">Create form</A></p>
                    </div>
                    <LoginVisualPanel />
                </div>
            </div>
        </section>
    );
}

function PasswordField({ id, name, label, error, autoComplete, hint, placeholder, compact = false }) {
    const [shown, setShown] = useState(false);
    const describedBy = [error ? `${id}-error` : null, hint ? `${id}-hint` : null].filter(Boolean).join(' ') || undefined;

    return (
        <div className={`flex flex-col ${compact ? 'gap-1' : 'gap-2'}`}>
            <label className="text-sm font-semibold text-[#10202D]" htmlFor={id}>{label}</label>
            <div className="relative">
                <input id={id} className={`field border-white/80 bg-white/70 pr-16 ring-1 ring-[#A8BCD0]/55 backdrop-blur-sm focus:bg-white/95 aria-invalid:border-brand-dark ${compact ? 'auth-field-compact' : ''}`} name={name} type={shown ? 'text' : 'password'} autoComplete={autoComplete} required minLength={12} placeholder={placeholder} aria-invalid={error ? 'true' : undefined} aria-describedby={describedBy} />
                <button type="button" className="absolute top-1/2 right-3 -translate-y-1/2 cursor-pointer rounded px-1 text-xs font-semibold text-[#4D6275] hover:text-[#10202D] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand" aria-pressed={shown} onClick={() => setShown((value) => !value)}>{shown ? 'Hide' : 'Show'}</button>
            </div>
            {error ? <p id={`${id}-error`} className="text-sm font-semibold text-brand-dark" role="alert">{error}</p> : null}
            {hint ? <p id={`${id}-hint`} className="text-xs leading-5 text-[#4D6275]">{hint}</p> : null}
        </div>
    );
}

function ForgotPasswordScreen({ page, send }) {
    const { submit, pending, errors } = useSend(send);
    const [action, setAction] = useState('');
    const reset = page.data?.reset;
    const merged = { ...page.errors, ...errors };
    const emailError = merged.email?.[0];
    const codeError = merged.code?.[0];
    const passwordError = merged.password?.[0];
    const rest = { ...merged };
    delete rest.email;
    delete rest.code;
    delete rest.password;
    const stage = reset?.stage;

    return (
        <section className="relative isolate flex min-h-[calc(100dvh-4.75rem)] items-center overflow-hidden bg-[#F6F4F1] px-4 py-10 sm:px-6 lg:px-10 lg:py-14" aria-labelledby="reset-request-heading">
            <div className="pointer-events-none absolute inset-0 -z-10 bg-[radial-gradient(42%_50%_at_0%_0%,#FFE4D8_0%,transparent_70%),radial-gradient(36%_42%_at_100%_8%,#E3E8F6_0%,transparent_68%)]" aria-hidden="true" />
            <div className="mx-auto w-full max-w-md rounded-[28px] bg-white p-6 shadow-[0_24px_60px_-28px_rgba(17,17,17,0.45)] ring-1 ring-[#111111]/8 sm:p-8">
                <p className="eyebrow text-brand-dark">Customer access</p>
                <h1 id="reset-request-heading" className="mt-3 text-3xl text-navy">{stage === 'password' ? 'Choose a new password' : stage === 'code' ? 'Enter your reset code' : 'Reset your password'}</h1>
                <p className="mt-2 text-sm leading-6 text-[#4A5560]">
                    {stage === 'password'
                        ? 'Use at least 12 characters with uppercase and lowercase letters, a number, and a symbol.'
                        : stage === 'code'
                            ? <>If an account matches <strong className="text-navy">{reset.email}</strong>, we sent a 6-digit code. Open that inbox, including spam. The code expires in 10 minutes.</>
                            : 'Enter your account email. If it matches an account, we will send a 6-digit code to that inbox.'}
                </p>
                <div className="mt-6"><Flash flash={page.flash} errors={rest} /></div>
                {stage === 'password' ? (
                    <form className="mt-6 flex flex-col gap-5" onSubmit={(event) => {
                        event.preventDefault();
                        const data = new FormData(event.currentTarget);
                        submit('/forgot-password/password', 'POST', {
                            password: data.get('password'),
                            password_confirmation: data.get('password_confirmation'),
                        });
                    }}>
                        <PasswordField id="password" name="password" label="New password" error={passwordError} autoComplete="new-password" />
                        <PasswordField id="password_confirmation" name="password_confirmation" label="Confirm new password" autoComplete="new-password" />
                        <button className="btn-primary w-full" type="submit" disabled={pending}>{pending ? 'Saving…' : 'Save new password'}</button>
                    </form>
                ) : stage === 'code' ? (
                    <form className="mt-6 flex flex-col gap-5" onSubmit={(event) => {
                        event.preventDefault();
                        const data = new FormData(event.currentTarget);
                        submit('/forgot-password/verify', 'POST', { code: data.get('code') });
                    }}>
                        <div className="flex flex-col gap-2">
                            <label className="text-sm font-semibold text-navy" htmlFor="code">Reset code</label>
                            <input id="code" className="field tracking-[0.3em] aria-invalid:border-brand-dark" name="code" inputMode="numeric" autoComplete="one-time-code" pattern="[0-9]{6}" minLength={6} maxLength={6} required aria-invalid={codeError ? 'true' : undefined} aria-describedby={codeError ? 'code-error' : undefined} />
                            {codeError ? <p id="code-error" className="text-sm font-semibold text-brand-dark" role="alert">{codeError}</p> : null}
                        </div>
                        <button className="btn-primary w-full" type="submit" disabled={pending}>{pending && action === '' ? 'Checking…' : 'Confirm code'}</button>
                        <div className="flex flex-col items-start gap-1">
                            <button className="inline-flex min-h-11 cursor-pointer items-center text-sm font-extrabold text-brand underline decoration-2 underline-offset-4 hover:text-brand-dark disabled:cursor-wait disabled:opacity-60" type="button" disabled={pending} onClick={() => { setAction('resend'); submit('/forgot-password/resend', 'POST', {}); }}>{pending && action === 'resend' ? 'Sending the code…' : 'Send the code again'}</button>
                            <button className="inline-flex min-h-11 cursor-pointer items-center text-sm font-extrabold text-brand underline decoration-2 underline-offset-4 hover:text-brand-dark disabled:cursor-wait disabled:opacity-60" type="button" disabled={pending} onClick={() => { setAction('cancel'); submit('/forgot-password/cancel', 'POST', {}); }}>{pending && action === 'cancel' ? 'Please wait…' : 'Use a different email'}</button>
                        </div>
                    </form>
                ) : (
                    <form className="mt-6 flex flex-col gap-5" onSubmit={(event) => {
                        event.preventDefault();
                        const data = new FormData(event.currentTarget);
                        submit('/forgot-password', 'POST', { email: data.get('email') });
                    }}>
                        <div className="flex flex-col gap-2">
                            <label className="text-sm font-semibold text-navy" htmlFor="email">Email</label>
                            <input id="email" className="field aria-invalid:border-brand-dark" name="email" type="email" autoComplete="email" required defaultValue={page.old?.email || ''} aria-invalid={emailError ? 'true' : undefined} aria-describedby={emailError ? 'email-error' : undefined} />
                            {emailError ? <p id="email-error" className="text-sm font-semibold text-brand-dark" role="alert">{emailError}</p> : null}
                        </div>
                        <button className="btn-primary w-full" type="submit" disabled={pending}>{pending ? 'Sending…' : 'Email me a reset code'}</button>
                    </form>
                )}
                <p className="mt-6 text-center text-sm text-[#4A5560]"><A href="/login" className="font-bold text-brand-dark hover:underline">Back to sign in</A></p>
            </div>
        </section>
    );
}

function ResetPasswordScreen({ page, send }) {
    const { submit, pending, errors } = useSend(send);
    const [showPassword, setShowPassword] = useState(false);
    const [showConfirmation, setShowConfirmation] = useState(false);
    const merged = { ...page.errors, ...errors };
    const emailError = merged.email?.[0];
    const passwordError = merged.password?.[0];
    const rest = { ...merged };
    delete rest.email;
    delete rest.password;

    return (
        <section className="relative isolate flex min-h-[calc(100dvh-4.75rem)] items-center overflow-hidden bg-[#F6F4F1] px-4 py-10 sm:px-6 lg:px-10 lg:py-14" aria-labelledby="reset-password-heading">
            <div className="pointer-events-none absolute inset-0 -z-10 bg-[radial-gradient(42%_50%_at_0%_0%,#FFE4D8_0%,transparent_70%),radial-gradient(36%_42%_at_100%_8%,#E3E8F6_0%,transparent_68%)]" aria-hidden="true" />
            <div className="mx-auto w-full max-w-md rounded-[28px] bg-white p-6 shadow-[0_24px_60px_-28px_rgba(17,17,17,0.45)] ring-1 ring-[#111111]/8 sm:p-8">
                <p className="eyebrow text-brand-dark">Customer access</p>
                <h1 id="reset-password-heading" className="mt-3 text-3xl text-navy">Choose a new password</h1>
                <p className="mt-2 text-sm leading-6 text-[#4A5560]">Use at least 12 characters with uppercase and lowercase letters, a number, and a symbol.</p>
                <div className="mt-6"><Flash flash={page.flash} errors={rest} /></div>
                <form className="mt-6 flex flex-col gap-5" onSubmit={(event) => {
                    event.preventDefault();
                    const data = new FormData(event.currentTarget);
                    submit('/reset-password', 'POST', {
                        token: page.data?.token || '',
                        email: data.get('email'),
                        password: data.get('password'),
                        password_confirmation: data.get('password_confirmation'),
                    });
                }}>
                    <div className="flex flex-col gap-2">
                        <label className="text-sm font-semibold text-navy" htmlFor="email">Email</label>
                        <input id="email" className="field aria-invalid:border-brand-dark" name="email" type="email" autoComplete="email" required defaultValue={page.old?.email || page.data?.email || ''} aria-invalid={emailError ? 'true' : undefined} aria-describedby={emailError ? 'email-error' : undefined} />
                        {emailError ? <p id="email-error" className="text-sm font-semibold text-brand-dark" role="alert">{emailError}</p> : null}
                    </div>
                    <div className="flex flex-col gap-2">
                        <label className="text-sm font-semibold text-navy" htmlFor="password">New password</label>
                        <div className="relative">
                            <input id="password" className="field pr-16 aria-invalid:border-brand-dark" name="password" type={showPassword ? 'text' : 'password'} autoComplete="new-password" required aria-invalid={passwordError ? 'true' : undefined} aria-describedby={passwordError ? 'password-error' : undefined} />
                            <button type="button" className="absolute top-1/2 right-3 -translate-y-1/2 cursor-pointer rounded px-1 text-xs font-semibold text-[#4A5560] hover:text-navy focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand" aria-pressed={showPassword} onClick={() => setShowPassword((value) => !value)}>{showPassword ? 'Hide' : 'Show'}</button>
                        </div>
                        {passwordError ? <p id="password-error" className="text-sm font-semibold text-brand-dark" role="alert">{passwordError}</p> : null}
                    </div>
                    <div className="flex flex-col gap-2">
                        <label className="text-sm font-semibold text-navy" htmlFor="password_confirmation">Confirm new password</label>
                        <div className="relative">
                            <input id="password_confirmation" className="field pr-16" name="password_confirmation" type={showConfirmation ? 'text' : 'password'} autoComplete="new-password" required />
                            <button type="button" className="absolute top-1/2 right-3 -translate-y-1/2 cursor-pointer rounded px-1 text-xs font-semibold text-[#4A5560] hover:text-navy focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand" aria-pressed={showConfirmation} onClick={() => setShowConfirmation((value) => !value)}>{showConfirmation ? 'Hide' : 'Show'}</button>
                        </div>
                    </div>
                    <button className="btn-primary w-full" type="submit" disabled={pending}>{pending ? 'Saving…' : 'Save new password'}</button>
                </form>
            </div>
        </section>
    );
}

function VerificationActions({ pending, post }) {
    const [action, setAction] = useState('');

    function run(path) {
        setAction(path);
        post(path, 'POST', {});
    }

    return (
        <div className="flex flex-col items-start gap-1">
            <button className="inline-flex min-h-11 cursor-pointer items-center text-sm font-extrabold text-brand underline decoration-2 underline-offset-4 hover:text-brand-dark disabled:cursor-wait disabled:opacity-60" type="button" disabled={pending} onClick={() => run('/register/resend')}>{pending && action === '/register/resend' ? 'Sending the code…' : 'Send the code again'}</button>
            <button className="inline-flex min-h-11 cursor-pointer items-center text-sm font-extrabold text-brand underline decoration-2 underline-offset-4 hover:text-brand-dark disabled:cursor-wait disabled:opacity-60" type="button" disabled={pending} onClick={() => run('/register/cancel')}>{pending && action === '/register/cancel' ? 'Please wait…' : 'Use a different email'}</button>
        </div>
    );
}

function RegisterScreen({ page, send }) {
    const verification = page.data?.verification;
    const { submit, pending, errors } = useSend(send);
    const merged = { ...page.errors, ...errors };
    const nameError = merged.name?.[0];
    const emailError = merged.email?.[0];
    const passwordError = merged.password?.[0];
    const confirmationError = merged.password_confirmation?.[0];
    const codeError = merged.code?.[0];
    const rest = { ...merged };
    delete rest.name;
    delete rest.email;
    delete rest.password;
    delete rest.password_confirmation;
    delete rest.code;

    function sendForm(event, path) {
        event.preventDefault();
        const data = new FormData(event.currentTarget);
        const payload = {};
        data.forEach((value, key) => { payload[key] = value; });
        submit(path, 'POST', payload);
    }

    return (
        <section className="relative isolate flex min-h-[calc(100dvh-4.75rem)] items-center overflow-hidden bg-[linear-gradient(145deg,#D5E1EE_0%,#C6D6E7_50%,#D3DFEC_100%)] px-4 py-5 sm:px-6 lg:px-10 lg:py-6" aria-labelledby="register-heading">
            <div className="pointer-events-none absolute inset-0 -z-10 bg-[radial-gradient(48%_55%_at_10%_12%,rgba(255,73,23,0.22),transparent_60%),radial-gradient(46%_52%_at_88%_85%,rgba(14,116,144,0.24),transparent_60%),radial-gradient(36%_42%_at_52%_20%,rgba(59,130,246,0.16),transparent_62%)]" aria-hidden="true" />
            <div className="pointer-events-none absolute -top-24 -left-16 -z-10 h-80 w-80 rounded-full bg-[#FF4917]/15 blur-3xl" aria-hidden="true" />
            <div className="pointer-events-none absolute -right-16 -bottom-24 -z-10 h-96 w-96 rounded-full bg-[#0EA5E9]/16 blur-3xl" aria-hidden="true" />
            <div className="relative mx-auto w-full max-w-[980px]">
                <div className="grid overflow-hidden rounded-[28px] border border-white/65 bg-white/35 shadow-[0_28px_64px_-24px_rgba(14,26,36,0.38),inset_0_1px_0_rgba(255,255,255,0.75)] backdrop-blur-2xl lg:grid-cols-[minmax(0,1.04fr)_minmax(0,0.96fr)]">
                    <div className="flex flex-col justify-center gap-4 bg-white/70 p-5 backdrop-blur-xl sm:p-6 lg:border-r lg:border-white/45 lg:px-8 lg:py-6">
                        <div className="flex flex-col gap-1">
                            <img src="/images/brand/linksbee-logo.png?v=2" alt="LinksBee" width="893" height="251" className="mb-1 h-8 w-auto self-start object-contain" />
                            <p className="eyebrow text-[#D63A10]">Customer access</p>
                            <h1 id="register-heading" className="font-display text-2xl font-extrabold tracking-tight text-[#0F1E2A]">{verification?.email ? 'Enter your verification code' : 'Create form'}</h1>
                            <p className="text-sm leading-5 text-[#4D6275]">
                                {verification?.email
                                    ? <>We sent a 6-digit code to <strong className="text-[#0F1E2A]">{verification.email}</strong>. Open that inbox, including spam. The code is sent only to that address.</>
                                    : 'Use the email where you want order updates. We will send a 6-digit code before the account is created.'}
                            </p>
                        </div>
                        <Flash flash={page.flash} errors={rest} />
                        {verification?.email ? (
                            <form className="flex flex-col gap-5" onSubmit={(event) => sendForm(event, '/register/verify')}>
                                <div className="flex flex-col gap-2">
                                    <label className="text-sm font-semibold text-[#10202D]" htmlFor="code">Verification code</label>
                                    <input id="code" className="field border-white/80 bg-white/70 tracking-[0.3em] ring-1 ring-[#A8BCD0]/55 backdrop-blur-sm placeholder:tracking-normal focus:bg-white/95 aria-invalid:border-brand-dark" name="code" inputMode="numeric" autoComplete="one-time-code" pattern="[0-9]{6}" minLength={6} maxLength={6} required placeholder="Enter the 6-digit code" aria-invalid={codeError ? 'true' : undefined} aria-describedby={codeError ? 'code-error' : undefined} />
                                    {codeError ? <p id="code-error" className="text-sm font-semibold text-brand-dark" role="alert">{codeError}</p> : null}
                                </div>
                                <button className="btn-primary min-h-12 w-full" type="submit" disabled={pending}>{pending ? 'Checking…' : 'Verify and create account'}</button>
                                <VerificationActions pending={pending} post={submit} />
                            </form>
                        ) : (
                            <>
                                <form className="flex flex-col gap-3" onSubmit={(event) => sendForm(event, '/register')}>
                                    <div className="flex flex-col gap-1">
                                        <label className="text-sm font-semibold text-[#10202D]" htmlFor="name">Full name</label>
                                        <input id="name" className="field auth-field-compact border-white/80 bg-white/70 ring-1 ring-[#A8BCD0]/55 backdrop-blur-sm focus:bg-white/95 aria-invalid:border-brand-dark" name="name" autoComplete="name" required placeholder="Enter your name" defaultValue={page.old?.name || ''} aria-invalid={nameError ? 'true' : undefined} aria-describedby={nameError ? 'name-error' : undefined} />
                                        {nameError ? <p id="name-error" className="text-sm font-semibold text-brand-dark" role="alert">{nameError}</p> : null}
                                    </div>
                                    <div className="flex flex-col gap-1">
                                        <label className="text-sm font-semibold text-[#10202D]" htmlFor="email">Email address</label>
                                        <input id="email" className="field auth-field-compact border-white/80 bg-white/70 ring-1 ring-[#A8BCD0]/55 backdrop-blur-sm focus:bg-white/95 aria-invalid:border-brand-dark" name="email" type="email" autoComplete="email" required placeholder="Enter your email" defaultValue={page.old?.email || ''} aria-invalid={emailError ? 'true' : undefined} aria-describedby={emailError ? 'email-error' : undefined} />
                                        {emailError ? <p id="email-error" className="text-sm font-semibold text-brand-dark" role="alert">{emailError}</p> : null}
                                    </div>
                                    <PasswordField id="password" name="password" label="Password" error={passwordError} autoComplete="new-password" placeholder="Enter your password" hint="At least 12 characters, with uppercase and lowercase letters, a number, and a symbol." compact />
                                    <PasswordField id="password_confirmation" name="password_confirmation" label="Confirm password" error={confirmationError} autoComplete="new-password" placeholder="Confirm your password" compact />
                                    <button className="btn-primary mt-1 min-h-10 w-full" type="submit" disabled={pending}>{pending ? 'Sending code…' : 'Send verification code'}</button>
                                </form>
                                <GoogleAuthSection firebaseConfig={page.firebase} disabled={pending} compact />
                            </>
                        )}
                        <p className="text-center text-sm text-[#4D6275]">Already have an account? <A href="/login" className="font-bold text-brand-dark hover:underline">Sign in</A></p>
                    </div>
                    <LoginVisualPanel compact />
                </div>
            </div>
        </section>
    );
}

function PaymentScreen({ page, send }) {
    const order = page.data.order || {};
    const due = Number(order.total_amount || 0);
    const savings = Number(order.discount_amount || 0);
    const original = Math.round((due + savings) * 100) / 100;
    const applied = page.data.appliedCoupons || [];
    const available = page.data.availableCoupons || [];
    const { submit, pending, errors } = useSend(send);
    const [agreed, setAgreed] = useState({ refund: false, terms: false, privacy: false });
    const [problem, setProblem] = useState('');
    const allAgreed = agreed.refund && agreed.terms && agreed.privacy;
    const alert = problem || Object.values({ ...page.errors, ...errors }).flat().find(Boolean);
    const items = Array.isArray(order.items) ? order.items : [];

    async function pay(body) {
        setProblem('');

        try {
            await submit(`/orders/${order.id}/payment`, 'POST', body);
        } catch (failure) {
            const payload = failure?.payload;
            setProblem(payload?.errors?.payment?.[0] || payload?.message || failure?.message || 'Payment could not be completed. Please try again.');
        }
    }

    return (
        <div className="mx-auto flex w-full max-w-xl flex-col gap-5">
            <header className="flex flex-col gap-2">
                <p className="text-xs font-semibold tracking-[0.14em] text-brand uppercase">Secure checkout</p>
                <h1 className="text-3xl font-semibold text-navy">Complete payment</h1>
                <p className="text-sm leading-6 text-navy/65">Accept the policies, then continue to Stripe. Card details are entered there and are not stored on this site.</p>
            </header>
            {page.flash?.success ? <p className="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800" role="status">{page.flash.success}</p> : null}
            {alert ? <p className="rounded-xl border border-red-200 bg-[#FFF1EC] px-4 py-3 text-sm font-medium text-brand-dark" role="alert">{alert}</p> : null}
            <section className="overflow-hidden rounded-2xl bg-white shadow-[0_18px_40px_-28px_rgba(21,32,41,0.55)] ring-1 ring-navy/10">
                <div className="flex items-end justify-between gap-4 bg-[#152029] px-5 py-6 text-white sm:px-7">
                    <div className="min-w-0">
                        <p className="text-[11px] font-semibold tracking-[0.14em] text-white/55 uppercase">Order</p>
                        <p className="mt-1 truncate font-semibold tracking-tight">{order.order_number}</p>
                    </div>
                    <div className="text-right">
                        <p className="text-[11px] font-semibold tracking-[0.14em] text-white/55 uppercase">Amount due</p>
                        {savings > 0 ? (
                            <>
                                <p className="mt-1 text-sm text-white/45 line-through tabular-nums">{money(original)}</p>
                                <p className="font-display text-3xl font-bold tabular-nums">{money(due)}</p>
                                <p className="mt-1 text-sm font-medium text-emerald-300">You save {money(savings)}</p>
                            </>
                        ) : <p className="mt-1 font-display text-3xl font-bold tabular-nums">{money(due)}</p>}
                    </div>
                </div>
                <div className="flex flex-col gap-5 px-5 py-6 sm:px-7">
                {items.length ? (
                    <ul className="flex flex-col gap-3 border-b border-[#E6E8EB] pb-5">
                        {items.map((item) => {
                            const quantity = Math.max(1, Number(item.quantity) || 1);

                            return (
                                <li key={item.id || item.item_name} className="flex items-baseline justify-between gap-4">
                                    <span className="min-w-0 text-sm leading-5">
                                        <span className="font-medium text-navy">{item.item_name}</span>
                                        {quantity > 1 ? <span className="text-navy/50"> × {quantity}</span> : null}
                                    </span>
                                    <span className="shrink-0 text-sm font-semibold text-navy tabular-nums">{money(Number(item.unit_price) * quantity)}</span>
                                </li>
                            );
                        })}
                        {savings > 0 ? (
                            <li className="flex items-baseline justify-between gap-4 text-sm">
                                <span className="text-navy/70">Discount</span>
                                <span className="shrink-0 font-semibold text-emerald-700 tabular-nums">-{money(savings)}</span>
                            </li>
                        ) : null}
                    </ul>
                ) : null}
                {applied.length ? (
                    <div className="rounded-xl border border-emerald-200 bg-emerald-50/60">
                        <div className="border-b border-emerald-200 px-4 py-3">
                            <h2 className="font-semibold">On this order</h2>
                            <p className="mt-1 text-sm text-navy/60">Each coupon here is included in the amount due.</p>
                        </div>
                        <div className="divide-y divide-emerald-200">
                            {applied.map((coupon) => (
                                <div key={coupon.id || coupon.code} className="flex flex-wrap items-center justify-between gap-3 px-4 py-3">
                                    <div className="min-w-0">
                                        <p className="font-semibold">Coupon {coupon.code} is applied</p>
                                        <p className="mt-1 text-sm text-emerald-800">Saves {money(couponSavings(coupon, original))} · {coupon.discount_summary}</p>
                                    </div>
                                    <button className="text-sm font-medium text-navy/70 hover:text-brand" type="button" disabled={pending} onClick={() => submit(`/orders/${order.id}/coupon`, 'DELETE', { coupon_code: coupon.code })}>Remove coupon</button>
                                </div>
                            ))}
                        </div>
                    </div>
                ) : null}
                {available.length ? (
                    <div className="rounded-xl border border-navy/10">
                        <div className="border-b border-navy/10 px-4 py-3">
                            <h2 className="font-semibold">Available coupons</h2>
                            <p className="mt-1 text-sm text-navy/60">Use a coupon to move it onto this order. The amount due changes by that coupon.</p>
                        </div>
                        <div className="divide-y divide-navy/10">
                            {available.map((coupon) => {
                                const extra = couponSavings(coupon, original);
                                const nextDue = Math.max(0, Math.round((original - (savings + extra)) * 100) / 100);

                                return (
                                    <div key={coupon.id || coupon.code} className="flex flex-wrap items-center justify-between gap-3 px-4 py-3">
                                        <div className="min-w-0">
                                            <p className="font-semibold">{coupon.code}</p>
                                            <p className="mt-1 text-sm text-navy/70">{coupon.discount_summary}{coupon.expires_at ? ` · Use before ${formatDay(coupon.expires_at)}` : ''}</p>
                                            <p className="mt-1 text-sm font-medium text-emerald-700">Amount due becomes {money(nextDue)} · save {money(extra)} more</p>
                                        </div>
                                        <button className="inline-flex min-h-11 items-center justify-center rounded-xl bg-brand px-4 py-2.5 text-sm font-medium text-white hover:bg-brand-dark" type="button" disabled={pending} onClick={() => submit(`/orders/${order.id}/coupon`, 'POST', { coupon_code: coupon.code })}>Use coupon</button>
                                    </div>
                                );
                            })}
                        </div>
                    </div>
                ) : null}
                <fieldset className="flex flex-col gap-2">
                    <legend className="text-sm font-semibold text-navy">Agreements</legend>
                    <p className="text-sm leading-5 text-navy/60">Tick each policy. Payment stays off until all three are accepted.</p>
                    <div className="flex flex-col gap-2">
                        {[
                            ['refund', 'Return & Refund Policy', '/return-refund-policy'],
                            ['terms', 'Terms & Conditions', '/terms-and-conditions'],
                            ['privacy', 'Privacy Policy', '/privacy-policy'],
                        ].map(([key, label, href]) => (
                            <label key={key} className={`flex min-h-12 cursor-pointer items-center gap-3 rounded-xl border px-3 py-2.5 text-sm transition ${agreed[key] ? 'border-brand/35 bg-[#FFF4EF]' : 'border-[#E6E8EB] bg-[#F7F8FA] hover:border-navy/15'}`}>
                                <input
                                    type="checkbox"
                                    className="size-4 shrink-0 accent-brand"
                                    checked={agreed[key]}
                                    onChange={(event) => {
                                        setAgreed((prev) => ({ ...prev, [key]: event.target.checked }));
                                        setProblem('');
                                    }}
                                />
                                <span className="leading-5 text-navy/80">
                                    I agree to the{' '}
                                    <A href={href} className="font-semibold text-brand underline underline-offset-2 hover:text-brand-dark">{label}</A>.
                                </span>
                            </label>
                        ))}
                    </div>
                </fieldset>
                {page.payments?.stripe ? (
                    <div className="flex flex-col gap-3">
                        <button className="inline-flex min-h-12 w-full items-center justify-center gap-2 rounded-xl bg-brand px-4 text-sm font-semibold text-white transition hover:bg-brand-dark focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand disabled:cursor-not-allowed disabled:bg-navy/20 disabled:text-navy/50" type="button" disabled={pending || !allAgreed} aria-describedby="payment-continue-hint" onClick={() => { if (!allAgreed) { setProblem('Accept the three policies above to pay.'); return; } void pay({ payment_method: 'stripe' }); }}>
                            <svg className="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.8" strokeLinecap="round" strokeLinejoin="round" aria-hidden="true"><rect x="5" y="11" width="14" height="9" rx="2" /><path d="M8 11V8a4 4 0 0 1 8 0v3" /></svg>
                            {pending ? 'Opening Stripe…' : 'Pay with Stripe'}
                        </button>
                        <p id="payment-continue-hint" className="text-center text-sm leading-5 text-navy/55">{allAgreed ? 'Stripe Checkout opens next. You return here after payment.' : 'Accept all three policies to continue.'}</p>
                    </div>
                ) : <p className="rounded-xl bg-[#F7F8FA] px-4 py-3 text-sm text-navy/65" role="status">Stripe checkout is currently unavailable.</p>}
                </div>
            </section>
        </div>
    );
}

function couponSavings(coupon, subtotal) {
    const value = Number(coupon.discount_value || 0);
    let raw = coupon.discount_type === 'percentage' ? subtotal * (value / 100) : value;

    if (coupon.maximum_discount_amount !== null && coupon.maximum_discount_amount !== undefined && coupon.maximum_discount_amount !== '') {
        raw = Math.min(raw, Number(coupon.maximum_discount_amount));
    }

    return Math.max(0, Math.min(subtotal, Math.round(raw * 100) / 100));
}

function formatDay(value) {
    const match = String(value).match(/^(\d{4})-(\d{2})-(\d{2})/);

    if (!match) {
        return '';
    }

    return new Date(Number(match[1]), Number(match[2]) - 1, Number(match[3])).toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' });
}

function ThanksScreen({ page }) {
    const order = page.data.order || {};
    const paid = order.payment_status === 'paid';
    const invoiceId = order.invoice?.id;
    const items = Array.isArray(order.items) ? order.items : [];
    const awaiting = order.order_status === 'awaiting_approval';
    const inProgress = order.order_status === 'processing';
    const finished = order.order_status === 'completed';
    const saved = Number(order.discount_amount || 0);
    const steps = [
        { label: 'Payment received', detail: 'Your payment is confirmed.', state: 'complete' },
        { label: 'Approval', detail: awaiting ? 'A teammate reviews the order before work starts.' : 'The order has been accepted.', state: awaiting ? 'current' : 'complete' },
        { label: 'Placement', detail: finished ? 'This order is complete.' : 'Backlinks are placed after approval.', state: finished ? 'complete' : (inProgress ? 'current' : 'upcoming') },
    ];

    if (!paid) {
        return (
            <div className="mx-auto max-w-3xl space-y-5 py-6">
                <section className="overflow-hidden rounded-2xl bg-white shadow-sm ring-1 ring-navy/10">
                    <div className="flex gap-4 p-6 sm:p-8">
                        <span className="grid h-12 w-12 shrink-0 place-items-center rounded-full bg-amber-50 text-amber-700 ring-1 ring-amber-200" aria-hidden="true">
                            <svg className="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.75" strokeLinecap="round" strokeLinejoin="round"><circle cx="12" cy="12" r="8" /><path d="M12 8v5l3 2" /></svg>
                        </span>
                        <div className="min-w-0">
                            <p className="text-xs font-semibold tracking-[0.14em] text-brand uppercase">Payment</p>
                            <h1 className="mt-2 text-3xl font-semibold">Waiting for confirmation</h1>
                            <p className="mt-3 text-sm leading-6 text-navy/70" role="status">Stripe has not confirmed payment for {order.order_number}.</p>
                        </div>
                    </div>
                </section>
            </div>
        );
    }

    return (
        <div className="mx-auto max-w-3xl space-y-5 py-6">
            <section className="overflow-hidden rounded-2xl bg-white shadow-sm ring-1 ring-navy/10">
                <div className="flex gap-4 p-6 sm:p-8">
                    <span className="grid h-12 w-12 shrink-0 place-items-center rounded-full bg-brand text-white" aria-hidden="true">
                        <svg className="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.75" strokeLinecap="round" strokeLinejoin="round"><path d="M20 6 9 17l-5-5" /></svg>
                    </span>
                    <div className="min-w-0">
                        <p className="text-xs font-semibold tracking-[0.14em] text-brand uppercase">Payment complete</p>
                        <h1 className="mt-2 text-3xl font-semibold">Thank you</h1>
                        <p className="mt-3 max-w-xl text-sm leading-6 text-navy/70">Your payment for {order.order_number} is confirmed. The order total is {money(order.total_amount)}{awaiting ? ' and it is awaiting approval. The order confirmation email is sent after that approval.' : '.'}</p>
                    </div>
                </div>
                <dl className="grid border-t border-navy/10 sm:grid-cols-3">
                    <div className="px-6 py-4 sm:px-8">
                        <dt className="text-xs font-medium text-navy/50">Order number</dt>
                        <dd className="mt-1 break-all text-sm font-semibold">{order.order_number}</dd>
                        {order.created_at ? <dd className="mt-1 text-xs text-navy/50">Placed {formatDay(order.created_at)}</dd> : null}
                    </div>
                    <div className="border-t border-navy/10 px-6 py-4 sm:border-t-0 sm:border-l sm:px-8">
                        <dt className="text-xs font-medium text-navy/50">Amount paid</dt>
                        <dd className="mt-1 text-sm font-semibold tabular-nums">{money(order.total_amount)}</dd>
                        {saved > 0 ? <dd className="mt-1 text-xs text-emerald-700">Saved {money(saved)}</dd> : null}
                    </div>
                    <div className="border-t border-navy/10 px-6 py-4 sm:border-t-0 sm:border-l sm:px-8">
                        <dt className="text-xs font-medium text-navy/50">Status</dt>
                        <dd className="mt-1 inline-flex items-center gap-2 text-sm font-semibold">
                            <span className={`h-2 w-2 rounded-full ${finished ? 'bg-emerald-500' : 'bg-brand'}`} aria-hidden="true" />
                            {statusLabel(order.order_status)}
                        </dd>
                    </div>
                </dl>
                <div className="flex flex-wrap items-center gap-3 border-t border-navy/10 px-6 py-5 sm:px-8">
                    {invoiceId ? <a className="inline-flex min-h-11 items-center justify-center rounded-xl bg-brand px-4 py-2.5 text-sm font-medium text-white hover:bg-brand-dark" href={`/customer/invoices/${invoiceId}/download`}>Download invoice</a> : null}
                    <A href="/packages" className="inline-flex min-h-11 items-center justify-center rounded-xl bg-navy px-4 py-2.5 text-sm font-medium text-white hover:bg-[#1C1C1C]">Shop more</A>
                    <A href={`/orders/${order.id}`} className="inline-flex min-h-11 items-center text-sm font-semibold text-navy underline-offset-4 hover:underline sm:ml-auto">View order</A>
                </div>
            </section>
            {page.flash?.success ? <p className="rounded-xl bg-emerald-50 p-4 text-sm text-emerald-800" role="status">{page.flash.success}</p> : null}
            {items.length > 0 ? (
                <section className="rounded-2xl bg-white p-6 shadow-sm ring-1 ring-navy/10" aria-labelledby="thanks-items-heading">
                    <h2 id="thanks-items-heading" className="text-base font-semibold">In this order</h2>
                    <ul className="mt-4 flex flex-col gap-3">
                        {items.map((item) => {
                            const quantity = Math.max(1, Number(item.quantity) || 1);

                            return (
                                <li key={item.id || item.item_name} className="flex items-baseline justify-between gap-4 border-b border-navy/10 pb-3 last:border-b-0 last:pb-0">
                                    <span className="min-w-0 text-sm">
                                        <span className="font-medium">{item.item_name}</span>
                                        {quantity > 1 ? <span className="text-navy/50"> × {quantity}</span> : null}
                                    </span>
                                    <span className="shrink-0 text-sm font-semibold tabular-nums">{money(Number(item.unit_price) * quantity)}</span>
                                </li>
                        );
                    })}
                        {saved > 0 ? (
                            <li className="flex items-baseline justify-between gap-4 text-sm">
                                <span className="text-navy/70">Discount</span>
                                <span className="shrink-0 font-semibold text-emerald-700 tabular-nums">-{money(saved)}</span>
                            </li>
                        ) : null}
                    </ul>
                </section>
            ) : null}
            <section className="rounded-2xl bg-white p-6 shadow-sm ring-1 ring-navy/10" aria-labelledby="thanks-next-heading">
                <h2 id="thanks-next-heading" className="text-base font-semibold">What happens next</h2>
                <ol className="mt-5 flex flex-col gap-5">
                    {steps.map((step, index) => (
                        <li key={step.label} className="flex gap-3">
                            <span className={`grid h-7 w-7 shrink-0 place-items-center rounded-full border text-xs font-bold ${step.state === 'complete' ? 'border-brand bg-brand text-white' : step.state === 'current' ? 'border-brand bg-white text-brand ring-4 ring-brand/10' : 'border-navy/15 bg-white text-navy/40'}`}>
                                {step.state === 'complete' ? (
                                    <svg className="h-3.5 w-3.5" viewBox="0 0 16 16" fill="none" aria-hidden="true"><path d="m3.5 8.5 3 3 6-7" stroke="currentColor" strokeWidth="1.8" strokeLinecap="round" strokeLinejoin="round" /></svg>
                                ) : index + 1}
                            </span>
                            <span className="min-w-0 pt-0.5">
                                <span className="block text-sm font-semibold">{step.label}</span>
                                <span className="mt-0.5 block text-sm leading-5 text-navy/60">{step.detail}</span>
                                <span className="sr-only">{step.state}</span>
                            </span>
                        </li>
                    ))}
                </ol>
            </section>
            <section className="rounded-2xl bg-white p-6 shadow-sm ring-1 ring-navy/10">
                <h2 className="font-semibold">Shop more to gain more discounts</h2>
                <p className="mt-2 text-sm leading-6 text-navy/70">{page.data.shopMore}</p>
                <a className="mt-4 inline-flex font-semibold text-brand hover:underline" href="/customer/coupons">View coupons</a>
            </section>
        </div>
    );
}

function statusLabel(value) {
    return String(value || 'paid').split('_').filter(Boolean).map((word) => word.charAt(0).toUpperCase() + word.slice(1)).join(' ');
}
