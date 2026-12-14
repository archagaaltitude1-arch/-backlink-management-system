import { useState } from 'react';
import { A, money } from './chrome';
import { Flag, Sparkline, compact } from './marks';

function ReasonMark({ name }) {
    const paths = {
        shield: <><path d="M12 3 5 6v6c0 4.2 2.8 7.2 7 8.5 4.2-1.3 7-4.3 7-8.5V6Z" /><path d="m9 12 2 2 4-4" /></>,
        search: <><circle cx="11" cy="11" r="6.5" /><path d="m16 16 4 4" /></>,
        chart: <><path d="M4 19V5" /><path d="M4 19h16" /><path d="m8 15 3.5-4 2.5 2.5L19 8" /></>,
        layers: <><path d="m12 3 9 5-9 5L3 8Z" /><path d="m3 13 9 5 9-5" /></>,
        file: <><path d="M7 3h7l5 5v13H7Z" /><path d="M14 3v5h5" /><path d="M9 13h6M9 17h6" /></>,
        users: <><path d="M16 20v-1.5a3.5 3.5 0 0 0-3.5-3.5h-5A3.5 3.5 0 0 0 4 18.5V20" /><circle cx="10" cy="8" r="3" /><path d="M20 20v-1.5a3.2 3.2 0 0 0-2.4-3.1" /><path d="M16.5 5.2a3 3 0 0 1 0 5.6" /></>,
    };

    return (
        <svg viewBox="0 0 24 24" className="h-5 w-5" fill="none" stroke="currentColor" strokeWidth="1.75" strokeLinecap="round" strokeLinejoin="round" aria-hidden="true">
            {paths[name] || <circle cx="12" cy="12" r="8" />}
        </svg>
    );
}

// Every homepage section shares one frame: full width, same padding, one screen tall, content centred.
const sectionFrame = 'flex min-h-[calc(100dvh-4.5rem)] w-full items-center px-6 py-16 lg:px-12 lg:py-20';

const servicePhotos = {
    'contextual-link': ['/images/services/hero-contextual.jpg', 'Three colleagues reviewing an article on a laptop in a dark office'],
    'text-link': ['/images/services/hero-text-link.jpg', 'Two people working on laptops facing each other at night'],
    'guest-post': ['/images/services/hero-guest-post.jpg', 'Two editors reviewing an article under a desk lamp at night'],
    'niche-edit': ['/images/services/hero-niche-edit.jpg', 'Two editors marking a sentence into an existing article at night'],
};

function ServicesShowcase({ cards, servicesPublished }) {
    const ordered = [
        ...cards.filter((card) => card.featured),
        ...cards.filter((card) => !card.featured),
    ];
    const [slug, setSlug] = useState(ordered[0]?.slug ?? '');
    const active = ordered.find((card) => card.slug === slug) || ordered[0];

    if (!active) {
        return null;
    }

    const photo = servicePhotos[active.slug];

    return (
        <section className={`${sectionFrame} bg-[#0c0c0e]`} aria-labelledby="services-heading">
            <div className="mx-auto grid w-full max-w-7xl items-center gap-12 lg:grid-cols-2 lg:gap-16">
                <div>
                    <p className="eyebrow text-brand">Our services</p>
                    <h2 id="services-heading" className="mt-3 max-w-xl text-4xl text-white lg:text-5xl">Link building services built around real results</h2>
                    <p className="mt-5 max-w-md text-[17px] leading-7 text-[#A7ADB4]">Order text links, contextual links, guest posts and niche edits on checked publisher websites—with clear metrics, fast delivery, and reports made for agencies and in-house teams.</p>
                    {servicesPublished ? null : <p className="mt-4 max-w-md text-sm leading-6 text-[#A7ADB4]" role="status">Service prices are not published yet. A starting price appears once that service is active.</p>}
                    <div className="mt-8 grid grid-cols-2 justify-items-start gap-3 xl:flex xl:flex-wrap" role="tablist" aria-label="Services">
                        {ordered.map((card) => {
                            const selected = card.slug === active.slug;

                            return (
                                <button
                                    key={card.slug}
                                    type="button"
                                    role="tab"
                                    aria-selected={selected}
                                    className={`relative inline-flex min-h-11 shrink-0 items-center gap-2 whitespace-nowrap rounded-full border-2 px-5 text-[15px] font-bold transition duration-200 focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-brand active:scale-[0.96] motion-reduce:transition-none ${selected ? 'border-brand bg-brand text-white shadow-[0_0_0_4px_rgba(255,73,23,0.25),0_10px_28px_rgba(255,73,23,0.45)]' : 'border-white bg-white text-[#111111] hover:-translate-y-0.5 hover:border-brand hover:bg-[#FFF1EC] hover:text-brand-dark hover:shadow-[0_0_0_4px_rgba(255,73,23,0.18),0_10px_24px_rgba(255,73,23,0.25)] motion-reduce:hover:translate-y-0'}`}
                                    onClick={() => setSlug(card.slug)}
                                >
                                    <span className={`h-2 w-2 rounded-full transition-colors ${selected ? 'bg-white motion-safe:animate-pulse' : 'bg-[#C5CBD1]'}`} aria-hidden="true" />
                                    {card.title}
                                </button>
                            );
                        })}
                    </div>
                </div>
                <div className="overflow-hidden rounded-[28px] border border-[#E6E8EB] bg-white shadow-[0_18px_40px_rgba(17,17,17,0.08)]" role="tabpanel">
                    <div className="service-dots flex items-center gap-2 bg-[#f3f4f6] px-4 py-3">
                        <span className="h-2.5 w-2.5 rounded-full" />
                        <span className="h-2.5 w-2.5 rounded-full" />
                        <span className="h-2.5 w-2.5 rounded-full" />
                        <p className="min-w-0 flex-1 truncate text-center">
                            <span className="inline-block max-w-full truncate rounded-full border border-[#e5e7eb] bg-white px-4 py-1 text-xs font-semibold text-[#6b7280]">services / {active.slug}</span>
                        </p>
                    </div>
                    <div className="grid items-stretch gap-6 p-6 sm:p-8 md:grid-cols-2">
                        <div>
                            <p className="text-xs font-extrabold tracking-[0.16em] text-brand uppercase">{active.featured ? 'Most popular' : 'Service'}</p>
                            <h3 className="mt-3 text-3xl text-[#111111] lg:text-4xl">{active.title}</h3>
                            {active.price ? <p className="mt-3 text-lg font-extrabold text-brand-dark">{active.price}</p> : null}
                            <p className="mt-3 text-[15px] leading-7 text-[#4A5560]">{active.description}</p>
                            <p className="mt-2 text-sm text-[#111111]"><span className="font-bold">Best for:</span> {active.best_for}</p>
                            <ul className="mt-5 flex flex-wrap gap-2">
                                {(active.options || []).slice(0, 3).map((option) => (
                                    <li key={option.label}><A href={option.href} className="inline-flex min-h-9 items-center rounded-full border border-[#E5E7EB] bg-[#F7F8FA] px-3 text-sm font-semibold text-[#111111] hover:border-brand hover:text-brand">{option.label}</A></li>
                                ))}
                            </ul>
                            <A href={active.cta_href || `/services/${active.slug}`} className="btn-primary mt-6">{active.button}</A>
                        </div>
                        <figure key={active.slug} className="group relative min-h-64 overflow-hidden rounded-2xl bg-[#111111] shadow-[0_18px_40px_-18px_rgba(17,17,17,0.45)] motion-safe:animate-[photo-in_450ms_ease-out] md:min-h-80">
                            <img src={photo?.[0]} alt={photo?.[1] || active.title} className="absolute inset-0 h-full w-full object-cover object-[72%_center] transition-transform duration-700 group-hover:scale-105 motion-reduce:group-hover:scale-100" loading="lazy" />
                            <div className="pointer-events-none absolute inset-0 bg-gradient-to-t from-[#111111]/80 via-[#111111]/10 to-transparent" aria-hidden="true" />
                            <div className="pointer-events-none absolute inset-0 rounded-2xl ring-1 ring-white/15 ring-inset" aria-hidden="true" />
                            <figcaption className="absolute inset-x-4 bottom-4 flex items-center justify-between gap-3">
                                <span className="inline-flex items-center gap-2 rounded-full bg-white/90 px-3 py-1.5 text-[12px] font-bold text-[#111111] backdrop-blur">
                                    <span className="h-2 w-2 rounded-full bg-brand" aria-hidden="true" />
                                    {active.title}
                                </span>
                                {active.price ? <span className="rounded-full bg-brand px-3 py-1.5 text-[12px] font-bold text-white">{active.price}</span> : null}
                            </figcaption>
                        </figure>
                    </div>
                </div>
            </div>
        </section>
    );
}

const reasons = [
    ['shield', 'Safe, Relevant Placements', 'Your links appear on websites that match your niche and already attract real readers. We never use link farms or private blog networks.', 'Explore Our Services', '/services', 'Checked websites'],
    ['search', 'A Marketplace You Can Inspect', 'See DR, DA, PA, Trust Flow, monthly traffic, spam score and price for every website, then filter by niche to build your shortlist.', 'See the publisher list', '/publishers', 'Marketplace'],
    ['chart', 'Track Every Order', 'Watch each order move from submitted to published to verified, and receive the live URL and anchor details the moment it goes up.', null, null, 'Order updates'],
    ['layers', 'From One Link to Hundreds', 'Buy a single placement or prepaid credit packages. Credits are only reserved on submission and deducted once your link is verified.', 'See Packages', '/packages', 'Credits and packages'],
    ['file', 'Client-Ready Reports', 'Download white-label reports showing live URLs, anchors and metrics, ready to share with your own clients.', null, null, 'White-label reports'],
    ['users', 'Real SEO Team Support', 'Our specialists check content relevance, review every published page and help you choose the right link type for each target URL.', 'Contact Our Team', '/contact', 'SEO team'],
];

export function HomePage({ page }) {
    const data = page.data || {};
    const publishers = data.publisherCount == null ? 'Checked' : `${Number(data.publisherCount).toLocaleString()}+`;
    const startHref = page.shell?.auth ? '/marketplace' : '/register';
    const dashboardHref = '/customer/dashboard';
    const cards = data.serviceCards || [];
    const samples = data.samplePublishers || [];
    const niches = data.nicheTiles || [];

    return (
        <div>
            <section className={`${sectionFrame} relative isolate overflow-hidden bg-[#F7F8FA]`}>
                {/* Mesh gradient base */}
                <div className="pointer-events-none absolute inset-0 -z-10 bg-[radial-gradient(60%_55%_at_12%_18%,#FFE6DA_0%,transparent_60%),radial-gradient(50%_50%_at_88%_12%,#E4E9F7_0%,transparent_65%),radial-gradient(55%_60%_at_80%_92%,#FFEFE7_0%,transparent_60%),radial-gradient(45%_45%_at_30%_95%,#E7EEF6_0%,transparent_65%)]" aria-hidden="true" />
                {/* Slow drifting glows */}
                <div className="pointer-events-none absolute -top-40 -left-32 -z-10 h-[30rem] w-[30rem] rounded-full bg-brand/15 blur-[110px] motion-safe:animate-[hero-drift_18s_ease-in-out_infinite]" aria-hidden="true" />
                <div className="pointer-events-none absolute top-1/3 -right-40 -z-10 h-[34rem] w-[34rem] rounded-full bg-[#3B5BA9]/15 blur-[120px] motion-safe:animate-[hero-drift_22s_ease-in-out_-6s_infinite_reverse]" aria-hidden="true" />
                {/* Dot grid, faded toward the edges */}
                <div className="pointer-events-none absolute inset-0 -z-10 bg-[radial-gradient(rgba(17,17,17,0.13)_1px,transparent_1.2px)] bg-[size:22px_22px] [mask-image:radial-gradient(ellipse_70%_60%_at_50%_45%,#000_20%,transparent_80%)]" aria-hidden="true" />
                {/* Link-path line and rings */}
                <svg className="pointer-events-none absolute inset-0 -z-10 h-full w-full" viewBox="0 0 1440 800" preserveAspectRatio="xMidYMid slice" fill="none" aria-hidden="true">
                    <defs>
                        <linearGradient id="hero-path" x1="0" y1="0" x2="1" y2="0">
                            <stop offset="0" stopColor="#FF4917" stopOpacity="0" />
                            <stop offset="0.45" stopColor="#FF4917" stopOpacity="0.45" />
                            <stop offset="1" stopColor="#111111" stopOpacity="0.15" />
                        </linearGradient>
                    </defs>
                    <path d="M-40 640C220 560 360 700 620 610S1020 330 1480 360" stroke="url(#hero-path)" strokeWidth="2" strokeDasharray="6 10" className="motion-safe:animate-[hero-dash_30s_linear_infinite]" />
                    <path d="M-40 700C260 640 420 760 700 680S1080 450 1480 470" stroke="#111111" strokeOpacity="0.06" strokeWidth="1.5" />
                    <circle cx="1180" cy="170" r="120" stroke="#111111" strokeOpacity="0.07" strokeWidth="1.5" />
                    <circle cx="1180" cy="170" r="190" stroke="#111111" strokeOpacity="0.045" strokeWidth="1.5" />
                    <circle cx="140" cy="140" r="70" stroke="#FF4917" strokeOpacity="0.12" strokeWidth="1.5" />
                    <circle cx="620" cy="610" r="5" fill="#FF4917" fillOpacity="0.6" />
                    <circle cx="1060" cy="420" r="4" fill="#111111" fillOpacity="0.35" />
                </svg>
                {/* Top sheen and soft fade into the next section */}
                <div className="pointer-events-none absolute inset-x-0 top-0 -z-10 h-px bg-gradient-to-r from-transparent via-white to-transparent" aria-hidden="true" />
                <div className="pointer-events-none absolute inset-x-0 bottom-0 -z-10 h-32 bg-gradient-to-b from-transparent to-[#F7F8FA]" aria-hidden="true" />

                <div className="relative z-10 mx-auto grid w-full max-w-7xl items-center gap-12 lg:grid-cols-[minmax(0,1.05fr)_minmax(0,0.95fr)] lg:gap-10">
                    <div className="text-center lg:text-left">
                        <p className="eyebrow inline-flex items-center gap-2 rounded-full border border-[#FFD5C8] bg-white px-4 py-2 text-brand-dark shadow-sm"><span className="h-2 w-2 rounded-full bg-brand" aria-hidden="true" />Link Building Agency · White-Hat Only</p>
                        <h1 className="mt-6 font-display text-[40px] font-extrabold tracking-[-0.03em] text-balance leading-[1.1] text-[#111111] sm:text-[52px] xl:text-[60px]">Earn Higher Rankings with Backlinks from <span className="text-brand">Real, Traffic-Driven Websites</span></h1>
                        <p className="mx-auto mt-6 max-w-xl text-[17px] leading-8 text-[#4A5560] lg:mx-0">Pick from {publishers} checked publisher websites and grow your search visibility, visitors and sales with text links, contextual links, guest posts and niche edits. Every one is verified before you get your report.</p>
                        <div className="mt-8 flex flex-wrap justify-center gap-3 lg:justify-start">
                            <A href={dashboardHref} className="btn-primary">Start Building Links</A>
                            <A href="/publishers" className="btn-outline">See the publisher list</A>
                        </div>
                    </div>

                    <div className="relative mx-auto w-full max-w-[560px]">
                        <div className="absolute inset-6 rounded-[40px] bg-gradient-to-br from-brand/20 via-white to-[#111111]/10 blur-2xl" aria-hidden="true" />
                        <img
                            src="/images/home-hero-links.png"
                            alt="Orange and navy chain links joining a globe to a website ranked number one, with traffic charts rising"
                            className="relative aspect-square w-full rounded-[36px] border border-white object-cover shadow-[0_40px_80px_-30px_rgba(17,17,17,0.35)]"
                            fetchPriority="high"
                        />
                        <div className="absolute top-8 -left-3 flex items-center gap-3 rounded-2xl border border-[#E3E5E8] bg-white/95 px-4 py-3 shadow-[0_16px_36px_-12px_rgba(17,17,17,0.3)] backdrop-blur sm:-left-8 motion-safe:animate-[hero-float_6s_ease-in-out_infinite]">
                            <span className="grid h-10 w-10 place-items-center rounded-xl bg-[#111111] text-white" aria-hidden="true">✓</span>
                            <span className="text-left"><span className="block text-[18px] leading-tight font-extrabold text-[#111111]">{publishers}</span><span className="block text-[12px] font-semibold text-[#4A5560]">Checked Publishers</span></span>
                        </div>
                        <div className="absolute -right-3 bottom-10 flex items-center gap-3 rounded-2xl border border-[#E3E5E8] bg-white/95 px-4 py-3 shadow-[0_16px_36px_-12px_rgba(17,17,17,0.3)] backdrop-blur sm:-right-8 motion-safe:animate-[hero-float_6s_ease-in-out_3s_infinite]">
                            <span className="grid h-10 w-10 place-items-center rounded-xl bg-brand text-white" aria-hidden="true">↗</span>
                            <span className="text-left"><span className="block text-[18px] leading-tight font-extrabold text-[#111111]">3–14 Days</span><span className="block text-[12px] font-semibold text-[#4A5560]">Delivered</span></span>
                        </div>
                    </div>
                </div>
            </section>

            <section className={`${sectionFrame} why-pro`} aria-labelledby="why-heading">
                <div className="mx-auto w-full max-w-7xl">
                    <div className="grid items-start gap-6 lg:grid-cols-[minmax(0,1.15fr)_minmax(16rem,0.7fr)] lg:gap-16">
                        <div>
                            <p className="eyebrow text-[#8B939C]">[[ Why BacklinkPro ]]</p>
                            <h2 id="why-heading" className="mt-4 max-w-xl text-4xl text-[#111111] lg:text-[44px]">One Partner for Text Links, Contextual Links, Guest Posts & Niche Edits</h2>
                        </div>
                        <p className="max-w-sm text-[15px] leading-7 text-[#4A5560] lg:pt-12">Why brands and agencies rely on BacklinkPro for safe, lasting link building.</p>
                    </div>
                    <dl className="mt-10 grid grid-cols-2 gap-x-6 gap-y-4 sm:grid-cols-4">
                        {[[publishers, 'Checked Publishers'], ['[N]+', 'Campaigns Completed'], ['3–14 Days', 'Delivery Window'], ['[YEAR]', 'Serving Clients Since']].map(([figure, label]) => (
                            <div key={label}>
                                <dt className="text-2xl font-extrabold text-[#111111]">{figure}</dt>
                                <dd className="mt-1 text-sm font-semibold text-[#4A5560]">{label}</dd>
                            </div>
                        ))}
                    </dl>
                    <div className="mt-8 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                        {reasons.slice(0, 4).map(([icon, title, text], index) => (
                            <article key={title} className="flex h-full flex-col rounded-xl border border-[#E6E8EB] bg-white p-5 shadow-[0_10px_28px_rgba(17,17,17,0.04)]">
                                <div className="flex items-start justify-between gap-3">
                                    <span className="grid h-11 w-11 place-items-center rounded-full bg-[#111111] text-white">
                                        <ReasonMark name={icon} />
                                    </span>
                                    <span className="text-sm font-semibold tracking-wide text-[#C5CBD1]">{String(index + 1).padStart(2, '0')}</span>
                                </div>
                                <h3 className="mt-6 text-[17px] text-[#111111]">{title}</h3>
                                <p className="mt-2 text-sm leading-6 text-[#4A5560]">{text}</p>
                            </article>
                        ))}
                    </div>
                    <div className="why-dots mt-6 flex justify-center gap-1.5" aria-hidden="true">
                        <span className="h-1.5 w-1.5 rounded-full" />
                        <span className="h-1.5 w-1.5 rounded-full" />
                    </div>
                </div>
            </section>

            <ServicesShowcase cards={cards} servicesPublished={Boolean(data.servicesPublished)} />

            <section className={`${sectionFrame} relative overflow-hidden bg-[#FBF8F4] text-center`}>
                <svg className="pointer-events-none absolute -top-10 -left-16 h-72 w-72 text-[#FFE3D6]" viewBox="0 0 200 200" aria-hidden="true"><path fill="currentColor" d="M44.6-58.4C57.4-49.7 66.8-35.3 71-19.2 75.2-3.1 74.2 14.7 66.4 28.6 58.6 42.5 44 52.5 28 59.7 12 66.9-5.4 71.3-21.7 67.4-38 63.5-53.2 51.3-62.5 35.7-71.8 20.1-75.2 1.1-70.4-15.2-65.6-31.5-52.6-45.1-38.1-53.6-23.6-62.1-7.6-65.5 7.1-64.1 21.8-62.7 31.8-67.1 44.6-58.4Z" transform="translate(100 100)" /></svg>
                <svg className="pointer-events-none absolute -right-20 -bottom-16 h-80 w-80 text-[#DCEBFF]" viewBox="0 0 200 200" aria-hidden="true"><path fill="currentColor" d="M39.5-48.3C51.2-37.6 60.6-24.7 64.3-9.6 68-.5 66 20.1 56.4 33.4 46.8 46.7 29.6 56.7 11 61.8-7.6 66.9-27.6 67.1-42.4 58.1-57.2 49.1-66.8 30.9-69.4 12.2-72 -6.5-67.6-25.7-56.4-37.1-45.2-48.5-27.2-52.1-10.9-56.6 5.4-61.1 27.8-59 39.5-48.3Z" transform="translate(100 100)" /></svg>
                <svg className="pointer-events-none absolute top-24 right-[8%] hidden h-24 w-24 text-[#C9C3F7] lg:block" viewBox="0 0 100 100" aria-hidden="true">{Array.from({ length: 25 }, (_, i) => <circle key={i} cx={10 + (i % 5) * 20} cy={10 + Math.floor(i / 5) * 20} r="3" fill="currentColor" />)}</svg>

                <div className="relative mx-auto w-full max-w-7xl">
                    <p className="inline-flex items-center gap-2 rounded-full bg-[#111111] px-4 py-1.5 text-sm font-bold tracking-widest text-white uppercase"><span className="h-2 w-2 rounded-full bg-brand" aria-hidden="true" />Do it yourself</p>
                    <h2 className="mt-4 text-3xl font-extrabold text-[#111111] lg:text-5xl">Prefer to Choose <span className="relative inline-block text-brand">Every Website<svg className="absolute -bottom-2 left-0 h-3 w-full text-[#FFC93C]" viewBox="0 0 200 12" preserveAspectRatio="none" aria-hidden="true"><path d="M2 9C50 2 150 2 198 8" fill="none" stroke="currentColor" strokeWidth="5" strokeLinecap="round" /></svg></span> Yourself?</h2>
                    <p className="mx-auto mt-5 max-w-3xl text-lg font-bold text-[#4A5560]">Shop contextual placements straight from our publisher marketplace. Filter by metrics, niche and price, see everything up front, and order in minutes.</p>
                    <div className="mt-12 grid auto-rows-fr gap-6 text-left md:grid-cols-2 lg:grid-cols-3">
                        {[
                            [`${publishers} Checked Publishers`, 'Each website is reviewed by our team for real traffic and genuine content before it\'s listed.', null, 'publishers', ['#FF6B3D', '#FFB347'], '#FFF1EA'],
                            ['Filter by Niche & Metrics', 'Narrow the list by DR, DA, PA, traffic, spam score, niche and price to match your campaign.', data.nicheCount, 'filter', ['#5B5BF0', '#8E7CFF'], '#EFEEFF'],
                            ['Clear SEO Metrics', 'Authority, traffic and spam data are shown on every listing and on each website\'s details page.', null, 'metrics', ['#14B88A', '#5EE0B5'], '#E6F8F1'],
                            ['No Hidden Networks', 'Every publisher is a real, named website. Check the full details before you buy.', null, 'network', ['#1E88E5', '#5CC8FF'], '#E8F4FF'],
                            ['You Stay in Control', 'Set your target URL and anchor text. Our team writes and publishes the placement.', null, 'control', ['#E5487A', '#FF8FB1'], '#FFEDF3'],
                            ['Delivery in 3–14 Days', 'Most placements are live within two weeks, with a verified report when done.', null, 'delivery', ['#F2A900', '#FFD45C'], '#FFF7E0'],
                        ].map(([title, text, count, art, colors, wash], index) => (
                            <article key={title} style={{ '--glow': `${colors[0]}55`, '--glow-strong': `${colors[0]}99` }} className="group relative flex h-full flex-col overflow-hidden rounded-[26px] bg-white/75 shadow-[0_18px_40px_-18px_rgba(17,17,17,0.25),inset_0_1px_0_rgba(255,255,255,0.9)] backdrop-blur-md transition duration-300 hover:-translate-y-1.5 hover:shadow-[0_0_0_4px_var(--glow),0_24px_50px_-14px_var(--glow-strong),inset_0_1px_0_rgba(255,255,255,0.9)] focus-within:shadow-[0_0_0_4px_var(--glow),0_24px_50px_-14px_var(--glow-strong)] motion-reduce:hover:translate-y-0">
                                <span
                                    className="pointer-events-none absolute inset-0 rounded-[26px] p-[2px] opacity-50 transition-opacity duration-300 group-hover:opacity-100 group-focus-within:opacity-100"
                                    style={{
                                        background: `linear-gradient(135deg, ${colors[0]}, rgba(255,255,255,0.95) 40%, rgba(255,255,255,0.4) 60%, ${colors[1]})`,
                                        WebkitMask: 'linear-gradient(#000 0 0) content-box, linear-gradient(#000 0 0)',
                                        WebkitMaskComposite: 'xor',
                                        mask: 'linear-gradient(#000 0 0) content-box exclude, linear-gradient(#000 0 0)',
                                    }}
                                    aria-hidden="true"
                                />
                                <span className="pointer-events-none absolute -top-1/2 -left-1/2 h-[200%] w-1/3 rotate-12 bg-gradient-to-r from-transparent via-white/60 to-transparent opacity-0 transition-all duration-700 group-hover:left-[120%] group-hover:opacity-100 motion-reduce:hidden" aria-hidden="true" />
                                <div className="relative flex flex-1 flex-col p-6">
                                    <span className="grid h-10 w-10 place-items-center rounded-xl text-[13px] font-extrabold text-[#111111] tabular-nums" style={{ backgroundColor: wash }} aria-hidden="true">{String(index + 1).padStart(2, '0')}</span>
                                    <h3 className="mt-4 text-[21px] leading-tight font-extrabold text-[#111111]">{title}</h3>
                                    <p className="mt-2 text-[15px] leading-6 text-[#4A5560]">{text}</p>
                                    <div className="mt-auto flex items-center justify-between gap-3 pt-5">
                                        <span className="h-1.5 w-12 rounded-full" style={{ background: `linear-gradient(90deg, ${colors[0]}, ${colors[1]})` }} aria-hidden="true" />
                                        {count != null ? <span className="rounded-full px-3 py-1 text-[12px] font-bold text-white" style={{ background: `linear-gradient(90deg, ${colors[0]}, ${colors[1]})` }}>{Number(count).toLocaleString()} active {Number(count) === 1 ? 'niche' : 'niches'}</span> : null}
                                    </div>
                                </div>
                            </article>
                        ))}
                    </div>
                    <div className="mt-10 overflow-hidden rounded-2xl border border-slate-200/90 bg-[#F3F5F8] text-left shadow-[0_18px_44px_-18px_rgba(15,23,42,0.16)]" aria-hidden="true">
                        <div className="flex flex-wrap items-center gap-2 border-b border-slate-200/80 bg-white px-4 py-2.5 text-xs font-semibold text-slate-600">
                            <span className="h-2.5 w-2.5 rounded-full bg-[#FF5F57]" /><span className="h-2.5 w-2.5 rounded-full bg-[#FEBC2E]" /><span className="h-2.5 w-2.5 rounded-full bg-[#28C840]" />
                            <span className="mx-1 h-4 w-px bg-slate-200" />
                            {['All', 'DR', 'Traffic', 'Niche', 'Price'].map((chip, idx) => (
                                <span key={chip} className={`rounded-full px-3 py-1 text-[11.5px] font-semibold ${idx === 0 ? 'bg-[#FF4917] text-white' : 'border border-slate-200/80 bg-slate-50 text-slate-600'}`}>{chip}</span>
                            ))}
                            <span className="ml-auto rounded-full bg-[#FFF1EC] px-2.5 py-0.5 text-[10px] font-bold tracking-[0.08em] text-[#D63A10] ring-1 ring-[#FF4917]/20 uppercase">Sample</span>
                        </div>
                        <div className="overflow-x-auto p-2 sm:p-3">
                            <table className="w-full min-w-[1240px] border-separate border-spacing-y-2 text-left text-[13px]">
                                <thead>
                                    <tr>
                                        <th className="pt-1.5 pr-3 pb-2 pl-4 text-left text-[10.5px] font-bold tracking-[0.09em] whitespace-nowrap text-slate-500 uppercase">Website URL</th>
                                        <th className="px-2 pt-1.5 pb-2 text-center text-[10.5px] font-bold tracking-[0.09em] whitespace-nowrap text-slate-500 uppercase">AS</th>
                                        <th className="px-2 pt-1.5 pb-2 text-center text-[10.5px] font-bold tracking-[0.09em] whitespace-nowrap text-slate-500 uppercase">DA</th>
                                        <th className="px-2 pt-1.5 pb-2 text-center text-[10.5px] font-bold tracking-[0.09em] whitespace-nowrap text-slate-500 uppercase">DR</th>
                                        <th className="px-3 pt-1.5 pb-2 text-left text-[10.5px] font-bold tracking-[0.09em] whitespace-nowrap text-slate-500 uppercase">Niche</th>
                                        <th className="px-3 pt-1.5 pb-2 text-left text-[10.5px] font-bold tracking-[0.09em] whitespace-nowrap text-slate-500 uppercase">Language</th>
                                        <th className="px-2.5 pt-1.5 pb-2 text-center text-[10.5px] font-bold tracking-[0.09em] whitespace-nowrap text-slate-500 uppercase">Ahrefs traffic</th>
                                        <th className="px-2.5 pt-1.5 pb-2 text-center text-[10.5px] font-bold tracking-[0.09em] whitespace-nowrap text-slate-500 uppercase">Ahrefs keywords</th>
                                        <th className="px-3 pt-1.5 pb-2 text-left text-[10.5px] font-bold tracking-[0.09em] whitespace-nowrap text-slate-500 uppercase">Countries</th>
                                        <th className="px-2.5 pt-1.5 pb-2 text-center text-[10.5px] font-bold tracking-[0.09em] whitespace-nowrap text-slate-500 uppercase">Semrush traffic</th>
                                        <th className="px-3 pt-1.5 pb-2 text-right text-[10.5px] font-bold tracking-[0.09em] whitespace-nowrap text-slate-500 uppercase">Price</th>
                                        <th className="pt-1.5 pr-4 pb-2 pl-3 text-right text-[10.5px] font-bold tracking-[0.09em] whitespace-nowrap text-slate-500 uppercase">Buy now</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    {samples.map((sample) => {
                                        const country = sample.top_countries?.[0];
                                        const code = String(country?.[0] || '');
                                        const initial = String(sample.domain || '?').trim().charAt(0).toUpperCase();
                                        const barInfo = (v) => {
                                            const n = Number(v || 0);
                                            const pct = Math.max(8, Math.min(100, n));

                                            return n >= 50
                                                ? { text: 'text-emerald-700', bar: 'bg-emerald-500', pct }
                                                : n >= 30
                                                    ? { text: 'text-sky-800', bar: 'bg-sky-500', pct }
                                                    : { text: 'text-slate-700', bar: 'bg-slate-400', pct };
                                        };
                                        const td = 'border-y border-slate-200/85 bg-white transition-colors duration-150 group-hover:border-[#FF4917]/35 group-hover:bg-[#FFFCFB]';

                                        return (
                                            <tr key={sample.domain} className="group rounded-xl shadow-[0_1px_3px_rgba(15,23,42,0.04)] transition-shadow duration-150 hover:shadow-[0_10px_24px_-12px_rgba(15,23,42,0.16)]">
                                                <td className={`${td} rounded-l-xl border-l py-2.5 pr-3 pl-4 align-middle`}>
                                                    <span className="inline-flex items-center gap-2.5">
                                                        <span className="grid size-7 shrink-0 place-items-center bg-[#FFF1EC] text-[11px] font-extrabold text-[#D63A10] transition-colors group-hover:bg-[#FF4917] group-hover:text-white" style={{ clipPath: 'polygon(50% 0%, 95% 25%, 95% 75%, 50% 100%, 5% 75%, 5% 25%)' }}>{initial}</span>
                                                        <span className="text-[13.5px] font-semibold whitespace-nowrap text-slate-900">{sample.domain}</span>
                                                    </span>
                                                </td>
                                                {[sample.as, sample.da, sample.dr].map((val, i) => {
                                                    const info = barInfo(val);

                                                    return (
                                                        <td key={i} className={`${td} px-2 py-2.5 text-center align-middle`}>
                                                            <div className="inline-flex flex-col items-center gap-1">
                                                                <span className={`text-[13px] leading-none font-bold tabular-nums ${info.text}`}>{val}</span>
                                                                <span className="block h-[3px] w-7 overflow-hidden rounded-full bg-slate-100"><span className={`block h-full rounded-full ${info.bar}`} style={{ width: `${info.pct}%` }} /></span>
                                                            </div>
                                                        </td>
                                                    );
                                                })}
                                                <td className={`${td} px-3 py-2.5 align-middle`}><span className="inline-flex items-center rounded-full border border-slate-200/80 bg-slate-50 px-2.5 py-0.5 text-[11.5px] font-medium whitespace-nowrap text-slate-700">{sample.niches?.[0] || 'Technology'}</span></td>
                                                <td className={`${td} px-3 py-2.5 align-middle text-[12.5px] font-medium whitespace-nowrap text-slate-600`}>{sample.language}</td>
                                                <td className={`${td} px-2.5 py-2.5 align-middle`}><div className="flex justify-center"><div className="min-w-[114px] rounded-xl bg-rose-50/60 px-3 py-2 ring-1 ring-rose-100/90 transition-colors group-hover:bg-rose-50/90"><Sparkline seed={`${sample.domain}-ahrefs`} color="#E05252" value={sample.traffic} compact /></div></div></td>
                                                <td className={`${td} px-2.5 py-2.5 text-center align-middle text-[13px] font-bold tabular-nums whitespace-nowrap text-slate-800`}>{compact(sample.keywords)}</td>
                                                <td className={`${td} px-3 py-2.5 align-middle`}>{country ? <span className="inline-flex items-center gap-1.5 text-[12px] font-medium tabular-nums whitespace-nowrap text-slate-700"><Flag code={code.toUpperCase() === 'UK' ? 'gb' : code} className="h-[12px] w-[18px] shrink-0 rounded-[2px] ring-1 ring-slate-900/10" />{Number(country[1] || 0).toFixed(1)}%</span> : null}</td>
                                                <td className={`${td} px-2.5 py-2.5 align-middle`}><div className="flex justify-center"><div className="min-w-[114px] rounded-xl bg-emerald-50/60 px-3 py-2 ring-1 ring-emerald-100/90 transition-colors group-hover:bg-emerald-50/90"><Sparkline seed={`${sample.domain}-semrush`} color="#16A36A" value={sample.semrush_traffic} compact /></div></div></td>
                                                <td className={`${td} px-3 py-2.5 text-right align-middle text-[14px] font-bold tabular-nums whitespace-nowrap text-slate-950`}>{money(sample.price)}</td>
                                                <td className={`${td} rounded-r-xl border-r py-2.5 pr-4 pl-3 text-right align-middle`}>
                                                    <div className="inline-flex items-center justify-end gap-1.5">
                                                        <A href={`/publish/${sample.domain}`} className="inline-flex h-8 items-center justify-center rounded-full border border-slate-300/90 bg-white px-3 text-[11px] font-bold tracking-[0.05em] whitespace-nowrap text-slate-700 uppercase transition-all hover:border-slate-900 hover:bg-slate-900 hover:text-white">Publish</A>
                                                        <A href={`/publish/${sample.domain}`} className="inline-flex h-8 items-center justify-center gap-1 rounded-full bg-[#FF4917] px-3.5 text-[11px] font-bold tracking-[0.05em] whitespace-nowrap text-white uppercase shadow-[0_2px_8px_-2px_rgba(255,73,23,0.45)] transition-all hover:bg-[#D63A10]">Buy now <span aria-hidden="true">→</span></A>
                                                    </div>
                                                </td>
                                            </tr>
                                        );
                                    })}
                                </tbody>
                            </table>
                        </div>
                    </div>
                    <div className="mt-6"><A href="/publishers#all-publishers" className="btn-primary">See the publisher list</A></div>
                </div>
            </section>

            <section className={`${sectionFrame} bg-[#111111]`} aria-labelledby="home-niches-heading">
                <div className="mx-auto w-full max-w-7xl overflow-hidden rounded-3xl border border-[#E3E5E8] bg-white">
                    <div className="grid items-end gap-4 border-b border-[#E6E8EB] px-6 py-8 lg:grid-cols-[minmax(0,1fr)_minmax(16rem,0.55fr)] lg:px-10">
                        <div>
                            <p className="eyebrow text-brand-dark">Niches</p>
                            <h2 id="home-niches-heading" className="mt-3 max-w-xl text-4xl text-[#111111] lg:text-[44px]">Browse Publisher Websites by Niche</h2>
                        </div>
                        <p className="max-w-sm text-[15px] leading-7 text-[#4A5560] lg:justify-self-end">Open a niche to see the publisher websites that accept guest posts, contextual links, niche edits and text links.</p>
                    </div>
                    <div className="-mr-px -mb-px grid bg-white sm:grid-cols-2 lg:grid-cols-4">
                        {niches.map((niche, index) => (
                            <A key={niche.slug} href={`/niches/${niche.slug}`} className="group flex min-h-16 items-center gap-3 border-r border-b border-[#E6E8EB] bg-white px-6 py-4 transition hover:bg-[#FFF7F4] focus-visible:outline-2 focus-visible:outline-offset-[-2px] focus-visible:outline-brand">
                                <span className="w-6 shrink-0 font-sans text-[13px] font-bold text-[#8B939C] tabular-nums group-hover:text-brand">{String(index + 1).padStart(2, '0')}</span>
                                <span className="min-w-0 truncate font-sans text-[15px] font-bold text-[#111111]">{niche.name}</span>
                                <span aria-hidden="true" className="ml-auto text-[#C5CBD1] transition group-hover:translate-x-0.5 group-hover:text-brand">→</span>
                            </A>
                        ))}
                    </div>
                </div>
            </section>

            <section className={`${sectionFrame} bg-[#F2F2F2]`}>
                <div className="order-card mx-auto grid w-full max-w-7xl overflow-hidden rounded-[28px] border-t-[6px] border-brand shadow-lg lg:grid-cols-[1.25fr_0.75fr]">
                    <div className="order-card-copy flex flex-col justify-center px-6 py-12 text-center lg:px-10">
                        <p className="text-xs font-extrabold tracking-widest text-brand-dark uppercase">Get started</p>
                        <h2 className="mt-3 text-3xl font-extrabold lg:text-4xl">Ready to Order Your First Backlink?</h2>
                        <p className="mx-auto mt-4 max-w-xl text-[17px] leading-7 text-[#4A5560]">Choose a checked publisher website, set your target URL and anchor, and we send the live URL once the link is verified.</p>
                        <div className="mt-7 flex flex-wrap justify-center gap-3">
                            <A href={startHref} className="btn-primary">Start Your Order</A>
                            <A href="/publishers" className="btn-outline">See the publisher list</A>
                        </div>
                    </div>
                    <div className="order-card-side flex flex-col justify-center px-6 py-12 text-center text-white">
                        <h3 className="text-lg font-extrabold">How an order starts</h3>
                        <ol className="mt-6 space-y-5">
                            {[['Choose a website', 'Open the publisher list and compare the metrics stored on each listing.'], ['Set the placement', 'Add your target URL, anchor, and topic. Our team publishes the placement.'], ['Get the live URL', 'We send the verified page address once the link is published.']].map(([title, text], index) => (
                                <li key={title}><span className="mx-auto grid h-11 w-11 place-items-center rounded-full bg-brand-dark text-lg font-extrabold">{index + 1}</span><p className="mt-2 font-extrabold">{title}</p><p className="mt-1 text-sm text-[#D5DCE3]">{text}</p></li>
                            ))}
                        </ol>
                    </div>
                </div>
            </section>
        </div>
    );
}
