import { useEffect, useRef, useState } from 'react';
import { A, Flash, money } from './chrome';
import { PublisherBoard } from './listings';
import { FaqSection } from './faq-section';

const marks = {
    check: ['M20 6 9 17l-5-5'],
    shield: ['M12 3 5 6v6c0 4.2 2.8 7.2 7 8.5 4.2-1.3 7-4.3 7-8.5V6Z', 'm9 12 2 2 4-4'],
    chart: ['M4 19V5', 'M4 19h16', 'm8 15 3.5-4 2.5 2.5L19 8'],
    layers: ['m12 3 9 5-9 5L3 8Z', 'm3 13 9 5 9-5'],
    users: ['M16 20v-1.5a3.5 3.5 0 0 0-3.5-3.5h-5A3.5 3.5 0 0 0 4 18.5V20', 'M20 20v-1.5a3.2 3.2 0 0 0-2.4-3.1', 'M16.5 5.2a3 3 0 0 1 0 5.6'],
    globe: ['M2 12h20', 'M12 4c2.2 2.4 3.3 5.1 3.3 8S14.2 17.6 12 20c-2.2-2.4-3.3-5.1-3.3-8S9.8 6.4 12 4Z'],
    link: ['M10 13a5 5 0 0 0 7.1.1l1.4-1.4a5 5 0 0 0-7.1-7.1L10.2 5.8', 'M14 11a5 5 0 0 0-7.1-.1L5.5 12.3a5 5 0 0 0 7.1 7.1l1.2-1.2'],
    type: ['M5 6h14', 'M12 6v12', 'M8 18h8'],
    article: ['M6 4h9l3 3v13H6Z', 'M15 4v3h3', 'M9 11h6M9 15h4'],
    pen: ['M4 20h4l10-10-4-4L4 16Z', 'm13 7 4 4'],
    edit: ['M4 6h10', 'M4 12h7', 'M4 18h6', 'm14 15 6-6-2-2-6 6v2h2Z'],
};

const heroBackgrounds = {
    'guest-post': ['/images/services/hero-guest-post.jpg', 'Two editors reviewing an article under a desk lamp at night'],
    'contextual-link': ['/images/services/hero-contextual.jpg', 'Three colleagues reading a laptop screen in a dark office'],
    'text-link': ['/images/services/hero-text-link.jpg', 'Two people with laptops facing each other at night'],
    'niche-edit': ['/images/services/hero-niche-edit.jpg', 'Two editors marking a sentence into an existing article at night'],
};

const areaTones = {
    Technology: ['border-[#C9DCF2] bg-[#E7F0FA]', 'bg-[#1D4E89] text-white'],
    Finance: ['border-[#C3E6CC] bg-[#E7F6EA]', 'bg-[#1B7A38] text-white'],
    Health: ['border-[#F6D0D8] bg-[#FDECEF]', 'bg-[#BE123C] text-white'],
    Business: ['border-[#D9D2F2] bg-[#F1ECFA]', 'bg-[#6D28D9] text-white'],
    'Travel & Lifestyle': ['border-[#C5E6F5] bg-[#E6F4FB]', 'bg-[#0369A1] text-white'],
    Education: ['border-[#F3DFB4] bg-[#FFF4DE]', 'bg-[#B45309] text-white'],
};

const pointTones = [
    'bg-[#FFF1EC] text-[#D63A10]',
    'bg-[#E7F0FA] text-[#1D4E89]',
    'bg-[#E7F6EA] text-[#1B7A38]',
    'bg-[#FFF4DE] text-[#B45309]',
];

const nicheChipTones = {
    Technology: 'border-[#C9DCF2] bg-[#E7F0FA] text-[#1D4E89]',
    'Software & IT': 'border-[#D9D2F2] bg-[#F1ECFA] text-[#6D28D9]',
    'Software and IT': 'border-[#D9D2F2] bg-[#F1ECFA] text-[#6D28D9]',
    Business: 'border-[#D5DCE3] bg-[#EEF1F4] text-[#111111]',
    Finance: 'border-[#C3E6CC] bg-[#E7F6EA] text-[#1B7A38]',
    Health: 'border-[#F6D0D8] bg-[#FDECEF] text-[#BE123C]',
    Education: 'border-[#F3DFB4] bg-[#FFF4DE] text-[#B45309]',
    Travel: 'border-[#C5E6F5] bg-[#E6F4FB] text-[#0369A1]',
    'Fashion & Beauty': 'border-[#F6D0D8] bg-[#FDECEF] text-[#BE123C]',
    'Fashion and Beauty': 'border-[#F6D0D8] bg-[#FDECEF] text-[#BE123C]',
    Lifestyle: 'border-[#F3DFB4] bg-[#FFF4DE] text-[#B45309]',
    'Real Estate': 'border-[#C9E8E3] bg-[#E5F6F2] text-[#0F766E]',
    'E-commerce': 'border-[#D9D2F2] bg-[#F1ECFA] text-[#6D28D9]',
    Automotive: 'border-[#D5DCE3] bg-[#F1F3F5] text-[#3E4C59]',
    Sports: 'border-[#C3E6CC] bg-[#E7F6EA] text-[#1B7A38]',
    Food: 'border-[#FFD9CC] bg-[#FFF1EC] text-[#D63A10]',
    'Agriculture & Farming': 'border-[#C3E6CC] bg-[#E7F6EA] text-[#1B7A38]',
    'Agriculture and Farming': 'border-[#C3E6CC] bg-[#E7F6EA] text-[#1B7A38]',
    Legal: 'border-[#D5DCE3] bg-[#EEF1F4] text-[#111111]',
};

const tierLevels = {
    'text-link': { Starter: 'starter', Growth: 'pro', Professional: 'professional', Premium: 'enterprise' },
    'contextual-link': { Starter: 'starter', Growth: 'pro', Professional: 'professional', Premium: 'enterprise' },
    'guest-post': { 'DR 50+': 'starter', 'DR 60+': 'pro', 'DR 70+': 'professional' },
};

function Mark({ name, className = 'h-6 w-6' }) {
    const lines = marks[name] || marks.link;

    return (
        <svg className={className} viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.75" strokeLinecap="round" strokeLinejoin="round" aria-hidden="true">
            {name === 'users' ? <circle cx="10" cy="8" r="3" /> : null}
            {name === 'globe' ? <circle cx="12" cy="12" r="8" /> : null}
            {lines.map((line) => <path key={line} d={line} />)}
        </svg>
    );
}

function benefitSpan(count, index) {
    const remainder = count % 3;
    const onLastRow = remainder !== 0 && index >= count - remainder;
    const wide = onLastRow ? (remainder === 1 ? 'xl:col-span-6' : 'xl:col-span-3') : 'xl:col-span-2';
    const fillsRow = count % 2 === 1 && index === count - 1 ? 'md:col-span-2' : '';

    return `${wide} ${fillsRow}`.trim();
}

function benefitIsWide(count, index) {
    const remainder = count % 3;

    return remainder !== 0 && index >= count - remainder;
}

function slugify(value) {
    return String(value || '').toLowerCase().replace(/&/g, ' ').replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, '');
}

function highlighted(title, highlight) {
    const text = String(title || '');
    const mark = String(highlight || '');
    const start = mark === '' ? -1 : text.indexOf(mark);

    if (start < 0) {
        return text;
    }

    return <>{text.slice(0, start)}<span className="text-brand">{mark}</span>{text.slice(start + mark.length)}</>;
}

const columnTones = {
    'guest-post': {
        head: 'bg-[#FF4917] text-white',
        cell: 'bg-[#FFF4EF] text-[#3A2A24]',
        price: 'bg-[#FFD9C8] text-[#9A2E0C]',
    },
    'niche-edit': {
        head: 'bg-[#152029] text-white',
        cell: 'bg-[#F2F5F8] text-[#243038]',
        price: 'bg-[#D9E3EC] text-[#152029]',
    },
    'contextual-link': {
        head: 'bg-[#0E7490] text-white',
        cell: 'bg-[#F1F8FA] text-[#1C3338]',
        price: 'bg-[#D3EEF3] text-[#0C4F61]',
    },
    'text-link': {
        head: 'bg-[#B45309] text-white',
        cell: 'bg-[#FBF6EE] text-[#3A2E1C]',
        price: 'bg-[#F6E4C4] text-[#8A3E08]',
    },
};

const fallbackTone = {
    head: 'bg-[#F6F7F9] text-navy',
    cell: 'bg-white text-[#4A5560]',
    price: 'bg-[#F6F7F9] text-navy',
};

function columnTone(slug) {
    return columnTones[slug] || fallbackTone;
}

function packageHref(service, tier) {
    const level = tierLevels[service]?.[tier];

    return level ? `/packages/${level}-${service}` : `/publishers?service=${encodeURIComponent(service)}&tier=${encodeURIComponent(tier)}`;
}

export function ServicesOverview({ page }) {
    const overview = page.data.overview || {};
    const cards = page.data.cards || [];
    const rows = page.data.compareRows || [];

    return (
        <>
            <section className="relative overflow-hidden border-b border-white/10 bg-[#111111] px-6 py-16 text-white lg:px-14 lg:py-24">
                <img src="/images/services/services-overview-bg.jpg" alt="" className="pointer-events-none absolute inset-0 h-full w-full object-cover" />
                <div className="pointer-events-none absolute inset-0 bg-[#111111]/55" />
                <div className="relative mx-auto max-w-3xl text-center">
                    <p className="text-xs font-extrabold tracking-[0.1em] text-brand uppercase">Services</p>
                    <h1 className="mt-3 text-4xl leading-tight font-extrabold tracking-tight text-white lg:text-5xl">{overview.h1 || 'Link Building Services for Every Goal and Budget'}</h1>
                    <p className="mx-auto mt-4 max-w-[46ch] text-[17px] leading-7 text-white/80">{overview.intro}</p>
                </div>
            </section>

            <section className="bg-[#F6F7F9] px-6 py-10 lg:px-14 lg:py-16" aria-label="Service list">
                <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                    {cards.map((card) => (
                        <article key={card.slug} className="flex flex-col rounded-[20px] border border-white/80 bg-[#F7F8FA] p-6 shadow-[6px_6px_16px_rgba(21,32,41,0.08),-6px_-6px_16px_rgba(255,255,255,0.95),inset_0_1px_0_rgba(255,255,255,0.9)] transition duration-200 hover:-translate-y-0.5 hover:shadow-[8px_10px_20px_rgba(21,32,41,0.1),-6px_-6px_16px_#fff] motion-reduce:transition-none motion-reduce:hover:translate-y-0">
                            <div className="flex items-start justify-between gap-3">
                                <span className="grid h-12 w-12 place-items-center rounded-[14px] bg-[#FFF1EC] text-brand shadow-[inset_2px_2px_5px_rgba(214,58,16,0.12),inset_-2px_-2px_5px_rgba(255,255,255,0.85)]"><Mark name={card.icon} /></span>
                                <p className="text-[15px] font-extrabold text-brand-dark">{card.price}</p>
                            </div>
                            <h2 className="mt-5 text-[22px] font-extrabold">{card.name}</h2>
                            <p className="mt-2 text-[15px] leading-6 text-[#4A5560]">{card.menu}</p>
                            <p className="mt-4 flex items-center gap-2 text-[13px] font-bold before:h-1.5 before:w-1.5 before:rounded-full before:bg-brand before:content-['']">{card.turnaround}</p>
                            <A href={`/services/${card.slug}`} className="mt-6 inline-flex min-h-11 items-center self-start rounded-full border border-[#D5D8DC] bg-[#F7F8FA] px-4 text-sm font-extrabold text-navy shadow-[3px_3px_8px_rgba(21,32,41,0.08),-2px_-2px_6px_#fff] transition hover:border-navy hover:bg-navy hover:text-white hover:shadow-none">View {card.name}</A>
                        </article>
                    ))}
                </div>
            </section>

            <section className="bg-white px-6 py-14 lg:px-14 lg:py-16" aria-labelledby="compare-heading">
                <h2 id="compare-heading" className="text-3xl font-extrabold tracking-tight lg:text-4xl">Compare all services</h2>
                <p className="mt-2.5 max-w-[42ch] text-base leading-7 text-[#4A5560]">Content, placement, turnaround and starting price for each link type.</p>
                <p className="mt-4 text-[13px] font-bold text-[#4A5560] lg:hidden">Scroll sideways to compare every column.</p>
                <div className="mt-5 overflow-x-auto rounded-[20px] border border-[#E3E5E8] bg-white shadow-[0_10px_28px_rgba(17,17,17,0.05)]">
                    <table className="w-full min-w-[760px] border-collapse text-left">
                        <thead>
                            <tr>
                                <th className="bg-[#F6F7F9] px-4 py-4" />
                                {cards.map((card) => <th key={card.slug} className={`${columnTone(card.slug).head} px-4 py-4 text-[15px] font-extrabold`}>{card.name}</th>)}
                            </tr>
                        </thead>
                        <tbody>
                            {rows.map((row) => {
                                const price = row.label === 'Price from';

                                return (
                                    <tr key={row.label}>
                                        <th className={`sticky left-0 px-4 py-4 text-sm font-extrabold text-navy ${price ? 'bg-[#F6F7F9]' : 'bg-white'}`}>{row.label}</th>
                                        {(row.cells || []).map((cell, index) => {
                                            const tone = columnTone(cards[index]?.slug);

                                            return <td key={`${row.label}-${index}`} className={`border-t border-white px-4 py-4 text-[15px] leading-6 ${price ? `${tone.price} text-lg font-extrabold` : tone.cell}`}>{cell}</td>;
                                        })}
                                    </tr>
                                );
                            })}
                        </tbody>
                    </table>
                </div>
            </section>
        </>
    );
}

export function ServicePage({ page, send }) {
    const details = page.data.page || {};
    const buttons = details.buttons || {};
    const tabs = details.package_tabs || [];
    const tiers = details.tiers || [];
    const publishers = page.data.publishers;
    const nicheEdit = details.slug === 'niche-edit';
    const offerHref = nicheEdit ? '#publishers' : '#packages';
    const hero = heroBackgrounds[details.slug];

    return (
        <>
            <Flash flash={page.flash} errors={page.errors} />
            <section className={hero ? 'relative flex min-h-[calc(100dvh-4.5rem)] items-center overflow-hidden border-b border-white/10 bg-[#0c1218] px-6 py-14 text-white lg:px-14' : 'border-b border-[#E3E5E8] bg-white px-6 py-10 lg:px-14 lg:py-16'} aria-labelledby="service-heading">
                {hero ? (
                    <>
                        <img src={hero[0]} alt="" className="pointer-events-none absolute inset-0 h-full w-full object-cover object-[72%_center]" />
                        <div className="pointer-events-none absolute inset-0 bg-gradient-to-r from-[#0c1218] via-[#0c1218]/78 to-[#0c1218]/20" />
                    </>
                ) : null}
                <div className="relative max-w-3xl">
                        <p className="flex flex-wrap gap-2">
                            <span className="inline-flex min-h-9 items-center rounded-full bg-[#FFF1EC] px-3.5 text-[13px] font-extrabold text-brand-dark">{details.pill}</span>
                            <span className={`inline-flex min-h-9 items-center rounded-full border px-3.5 text-[13px] font-extrabold ${hero ? 'border-white/25 bg-white/10 text-white' : 'border-[#E3E5E8] bg-[#F6F7F9]'}`}>{details.turnaround}</span>
                        </p>
                        <h1 id="service-heading" className={`mt-4 text-4xl leading-tight font-extrabold tracking-tight lg:text-5xl ${hero ? 'text-white' : ''}`}>{highlighted(details.h1, details.h1_highlight)}</h1>
                        <p className={`mt-4 max-w-[46ch] text-[17px] leading-7 ${hero ? 'text-white/80' : 'text-[#4A5560]'}`}>{details.intro}</p>
                        <p className="mt-3.5 text-base font-extrabold">{details.tagline}</p>
                        <div className="mt-5 flex flex-wrap gap-2.5">
                            <A href={`/marketplace?service=${details.slug}`} className="inline-flex min-h-[46px] items-center rounded-full bg-brand-dark px-4 text-[15px] font-extrabold text-white hover:bg-brand">{buttons.primary || 'Publisher Websites & Pricing'}</A>
                            <a href={offerHref} className={`inline-flex min-h-[46px] items-center rounded-full border px-4 text-[15px] font-extrabold ${hero ? 'border-white text-white hover:bg-white hover:text-navy' : 'border-navy hover:bg-navy hover:text-white'}`}>{buttons.secondary || 'View Packages'}</a>
                        </div>
                </div>
            </section>

            <section className="bg-[#F6F7F9] px-6 py-14 lg:px-14 lg:py-20" aria-labelledby="why-service-heading">
                <div className="grid items-start gap-6 lg:grid-cols-[minmax(0,0.92fr)_minmax(0,1.08fr)] lg:gap-16">
                    <div>
                        <p className="text-xs font-extrabold tracking-[0.1em] text-brand-dark uppercase">Benefits</p>
                        <h2 id="why-service-heading" className="mt-3 text-3xl font-extrabold tracking-tight lg:text-4xl">{details.why_title}</h2>
                    </div>
                    {details.why_intro ? <p className="border-l-2 border-brand pl-5 text-base leading-7 text-[#4A5560] [&_strong]:font-semibold [&_strong]:text-navy" dangerouslySetInnerHTML={{ __html: details.why_intro }} /> : null}
                </div>
                <div className="mt-10 grid items-stretch gap-4 md:grid-cols-2 xl:grid-cols-6">
                    {(details.why || []).map((reason, index, reasons) => {

                        return (
                            <article key={reason[0]} className={`group relative flex h-full flex-col overflow-hidden rounded-[20px] border border-[#E3E5E8] bg-white p-6 shadow-[0_10px_28px_rgba(17,17,17,0.05)] transition duration-150 motion-safe:hover:-translate-y-0.5 hover:border-[#FFD5C8] hover:shadow-[0_16px_36px_rgba(17,17,17,0.08)] ${benefitSpan(reasons.length, index)}`}>
                                <span className="absolute inset-x-0 top-0 h-1 origin-left scale-x-0 bg-brand transition duration-150 motion-safe:group-hover:scale-x-100" aria-hidden="true" />
                                <span className="grid h-11 w-11 shrink-0 place-items-center rounded-full bg-[#FFF1EC] text-[15px] font-semibold text-brand-dark">{index + 1}</span>
                                <div>
                                    <h3 className="mt-4 text-lg font-semibold">{reason[0]}</h3>
                                    <p className="mt-2 text-[15px] leading-6 text-[#4A5560]">{reason[1]}</p>
                                </div>
                            </article>
                        );
                    })}
                </div>
            </section>

            <section className="relative overflow-hidden bg-white px-6 py-14 lg:px-14 lg:py-20" aria-labelledby="areas-heading">
                <div className="pointer-events-none absolute -top-32 -right-32 h-96 w-96 rounded-full bg-brand/10 blur-[110px]" aria-hidden="true" />
                <div className="pointer-events-none absolute inset-0 opacity-60 [background-image:radial-gradient(#E3E5E8_1px,transparent_1px)] [background-size:22px_22px] [mask-image:radial-gradient(ellipse_at_top_right,#000_0%,transparent_60%)]" aria-hidden="true" />

                <div className="relative mx-auto max-w-3xl text-center">
                    <p className="text-xs font-extrabold tracking-[0.1em] text-brand-dark uppercase">Our key areas</p>
                    <h2 id="areas-heading" className="mt-3 text-3xl font-extrabold tracking-tight lg:text-4xl">{details.areas_title}</h2>
                    {details.areas_intro ? <p className="mx-auto mt-4 max-w-[46ch] text-[17px] leading-7 text-[#4A5560]">{details.areas_intro}</p> : null}
                </div>

                {(details.areas_points || []).length > 0 ? (
                    <ul className="relative mx-auto mt-7 flex max-w-7xl flex-wrap justify-center gap-x-8 gap-y-4 xl:flex-nowrap">
                        {details.areas_points.map((point) => (
                            <li key={point} className="group inline-flex items-center gap-2 text-base font-bold tracking-tight text-navy xl:whitespace-nowrap">
                                <Mark name="check" className="h-5 w-5 shrink-0 text-brand transition duration-300 motion-safe:group-hover:scale-125" />
                                <span className="bg-gradient-to-r from-brand to-[#FF8A5C] bg-[length:0%_2px] bg-left-bottom bg-no-repeat pb-1 transition-[background-size] duration-500 group-hover:bg-[length:100%_2px]">{point}</span>
                            </li>
                        ))}
                    </ul>
                ) : null}

                <div className="relative mt-9 grid gap-5 md:grid-cols-2 xl:grid-cols-3">
                    {(details.areas || []).map((area, index) => {
                        const tone = areaTones[area.title] || areaTones.Technology;

                        return (
                            <article key={area.title} className="group relative flex flex-col overflow-hidden rounded-[24px] border border-[#E3E5E8] bg-white shadow-[0_12px_30px_-18px_rgba(17,17,17,0.25)] transition duration-300 motion-safe:hover:-translate-y-1.5 hover:border-brand/40 hover:shadow-[0_28px_50px_-24px_rgba(255,81,10,0.45)]">
                                <div className={`relative h-28 overflow-hidden border-b ${tone[0]}`}>
                                    <span className="pointer-events-none absolute -top-10 -left-8 h-32 w-32 rounded-full border-[14px] border-white/50 transition duration-500 motion-safe:group-hover:scale-125" aria-hidden="true" />
                                    <span className="pointer-events-none absolute -right-6 -bottom-12 h-36 w-36 rounded-full bg-white/45 blur-md transition duration-500 motion-safe:group-hover:scale-110" aria-hidden="true" />
                                    <span className="pointer-events-none absolute inset-0 opacity-50 [background-image:radial-gradient(rgba(255,255,255,.9)_1.2px,transparent_1.2px)] [background-size:14px_14px] [mask-image:linear-gradient(90deg,transparent,#000)]" aria-hidden="true" />
                                    <span className="absolute top-4 right-5 font-display text-4xl leading-none font-black text-navy/15 select-none" aria-hidden="true">{String(index + 1).padStart(2, '0')}</span>
                                </div>
                                <span className={`relative -mt-8 ml-6 grid h-16 w-16 place-items-center rounded-[18px] ring-4 ring-white shadow-[0_14px_28px_-12px_rgba(17,17,17,.55)] transition duration-300 motion-safe:group-hover:-rotate-6 motion-safe:group-hover:scale-110 ${tone[1]}`}><Mark name={area.icon} /></span>
                                <div className="flex flex-1 flex-col px-6 pt-4 pb-6">
                                    <h3 className="text-xl font-extrabold">{area.title}</h3>
                                    <p className="mt-2 text-[15px] leading-6 text-[#4A5560]">{area.text}</p>
                                    <span className="mt-auto pt-5" aria-hidden="true"><span className="block h-1 w-10 rounded-full bg-gradient-to-r from-brand to-[#FF8A5C] transition-all duration-300 group-hover:w-24" /></span>
                                </div>
                            </article>
                        );
                    })}
                </div>

                {(details.niches || []).length > 0 ? (
                    <div className="relative mt-9">
                        <style>{`@keyframes nm-run{to{transform:translateX(-50%)}}.nm-track{animation:nm-run var(--nm-speed,40s) linear infinite}.nm-strip:hover .nm-track,.nm-strip:focus-within .nm-track{animation-play-state:paused}@media (prefers-reduced-motion:reduce){.nm-track{animation:none;width:auto}.nm-copy{display:none}.nm-set{flex-wrap:wrap}}`}</style>
                        <p className="text-xs font-extrabold tracking-[0.1em] text-navy/50 uppercase">Browse by niche</p>
                        <div className="nm-strip mt-3 overflow-hidden [mask-image:linear-gradient(90deg,transparent,#000_6%,#000_94%,transparent)]">
                            <div className="nm-track flex w-max py-1.5" style={{ '--nm-speed': `${Math.max(25, details.niches.length * 4)}s` }}>
                                {[0, 1].map((copy) => (
                                    <div key={copy} className={`nm-set flex shrink-0 gap-2.5 pr-2.5 ${copy ? 'nm-copy' : ''}`} aria-hidden={copy ? 'true' : undefined}>
                                        {details.niches.map((niche) => (
                                            <A key={`${copy}-${niche.name}`} tabIndex={copy ? -1 : undefined} href={`/niches/${slugify(niche.name)}`} className={`inline-flex min-h-10 shrink-0 items-center gap-2 whitespace-nowrap rounded-full border px-4 text-sm font-bold transition hover:-translate-y-0.5 hover:border-navy ${nicheChipTones[niche.name] || 'border-[#E3E5E8] bg-white text-navy'}`}>
                                                {niche.name}
                                                {niche.count != null ? <span className="rounded-full bg-white/80 px-2 py-0.5 text-xs">{niche.count}</span> : null}
                                            </A>
                                        ))}
                                    </div>
                                ))}
                            </div>
                        </div>
                    </div>
                ) : null}
            </section>

            <StepsSection title={details.steps_title} steps={details.steps || []} href={details.start_href || (nicheEdit ? '#publishers' : '#packages')} label={buttons.start || 'Start Your Order'} />

            {nicheEdit ? (
                <PublisherBoard
                    rows={publishers?.rows || []}
                    shell={page.shell}
                    send={send}
                    title="Buy Niche Edits Backlinks"
                    lead="Websites that allow link insertions. Choose a relevant publisher and we place your link in an existing article on that site."
                    demo={publishers?.demo}
                    categories={publishers?.categories || {}}
                    sampleNote={(publishers?.rows || []).some((row) => row.sample_metrics)}
                    embedded
                    sectionId="publishers"
                    priceHeading="Link insertion price"
                />
            ) : (
                <section id="packages" className="scroll-mt-24 bg-white px-6 py-14 lg:px-14 lg:py-20" aria-labelledby="packages-heading">
                    <p className="text-center text-xs font-extrabold tracking-[0.1em] text-brand-dark uppercase">Packages</p>
                    <h2 id="packages-heading" className="mt-3 text-center text-4xl font-extrabold! tracking-tight text-navy lg:text-5xl">{details.packages_title}</h2>
                    <p className="mx-auto mt-4 max-w-[46ch] text-center text-lg font-semibold leading-7 text-navy">{details.packages_intro || 'Choose a package that fits your requirements.'}</p>
                    {tabs.length > 0 ? <div className="mt-7"><PackageTabs tabs={tabs} send={send} /></div> : (
                        <div className="mt-7 grid gap-4 md:grid-cols-2 xl:grid-cols-4">
                            {tiers.map((tier) => (
                                <article key={tier.name} id={`tier-${slugify(tier.name)}`} className={`group flex flex-col rounded-[20px] border p-5 shadow-[0_10px_28px_rgba(17,17,17,0.05)] transition-all duration-300 ease-out hover:-translate-y-1.5 hover:border-brand/50 hover:shadow-[0_22px_40px_-18px_rgba(255,73,23,0.35)] motion-reduce:transition-none motion-reduce:hover:translate-y-0 ${tier.popular ? 'border-brand bg-[#FFF8F6]' : 'border-[#E3E5E8] bg-white'}`}>
                                    {tier.popular ? <p className="mb-2 text-xs font-extrabold tracking-[0.08em] text-brand-dark uppercase">Popular</p> : null}
                                    <span className="grid h-11 w-11 place-items-center rounded-[14px] bg-[#FFF1EC] text-brand transition-all duration-300 group-hover:scale-110 group-hover:bg-brand group-hover:text-white"><Mark name={tier.icon || 'layers'} /></span>
                                    <h3 className="mt-3.5 text-lg font-extrabold">{tier.name}</h3>
                                    <p className="mt-2 text-4xl font-extrabold">{tier.price}</p>
                                    <p className="mt-2 text-sm text-[#4A5560]">{tier.summary || (tier.links === 'Custom' ? 'Custom links' : `${tier.links} links`)}</p>
                                    <ul className="mt-4 space-y-2.5">
                                        {(tier.features || []).map((feature) => (
                                            <li key={feature} className="flex gap-2 text-sm">
                                                <span className="mt-0.5 grid h-[22px] w-[22px] shrink-0 place-items-center rounded-full bg-[#FFF1EC] text-brand"><Mark name="check" className="h-3.5 w-3.5" /></span>
                                                <span>{feature}</span>
                                            </li>
                                        ))}
                                    </ul>
                                    <A href={packageHref(details.slug, tier.name)} className="mt-5 inline-flex min-h-[46px] items-center justify-center rounded-full bg-brand-dark px-4 text-[15px] font-extrabold text-white hover:bg-brand">Buy now</A>
                                </article>
                            ))}
                        </div>
                    )}
                    <div className="mt-6 grid gap-3 md:grid-cols-2">
                        <A href="/publishers" className="flex items-center justify-between gap-4 rounded-2xl border border-[#E3E5E8] bg-[#F6F7F9] px-5 py-4 transition-all duration-300 hover:-translate-y-0.5 hover:border-brand/50 hover:bg-white hover:shadow-[0_14px_28px_-16px_rgba(21,32,41,0.35)] motion-reduce:transition-none">
                            <span>
                                <span className="block text-base font-extrabold text-navy">Publisher websites</span>
                                <span className="mt-1 block text-sm leading-6 text-[#4A5560]">Review available sites and individual link pricing.</span>
                            </span>
                            <span className="shrink-0 text-sm font-extrabold text-brand-dark">View list</span>
                        </A>
                        <A href="/contact" className="flex items-center justify-between gap-4 rounded-2xl border border-[#E3E5E8] bg-[#F6F7F9] px-5 py-4 transition-all duration-300 hover:-translate-y-0.5 hover:border-brand/50 hover:bg-white hover:shadow-[0_14px_28px_-16px_rgba(21,32,41,0.35)] motion-reduce:transition-none">
                            <span>
                                <span className="block text-base font-extrabold text-navy">Custom and volume orders</span>
                                <span className="mt-1 block text-sm leading-6 text-[#4A5560]">Share your requirements and we will prepare a quote.</span>
                            </span>
                            <span className="shrink-0 text-sm font-extrabold text-brand-dark">Contact us</span>
                        </A>
                    </div>
                </section>
            )}

            <FaqSection
                sectionClass="px-6 py-14 lg:px-12 lg:py-16"
                label="FAQs"
                centered
                title={`Questions about ${details.name}`}
                intro="What is included, how long it takes, and how we confirm the link is live."
                faqs={(details.faqs || []).map((faq, i) => ({ id: `service-faq-${i}`, question: faq[0], answer: faq[1] }))}
                footer={(
                    <div className="mt-6 max-w-md rounded-2xl border border-[#E3E5E8] bg-white p-5 shadow-sm">
                        <h3 className="text-xl font-extrabold">Still have a question?</h3>
                        <p className="mt-2 text-[#4A5560]">Tell us the niche, website, or package you want and we will help you choose.</p>
                        <A href="/contact" className="mt-4 inline-flex min-h-[46px] items-center rounded-full bg-[#111111] px-5 text-[15px] font-extrabold text-white transition hover:bg-brand">Contact</A>
                    </div>
                )}
            />

            <section className="border-t-[3px] border-brand bg-navy px-6 py-14 text-white lg:px-14 lg:py-16" aria-labelledby="cta-heading">
                <p className="text-xs font-extrabold tracking-[0.1em] text-[#FF8A55] uppercase">{details.name}</p>
                <h2 id="cta-heading" className="mt-3 max-w-[22ch] text-3xl leading-tight font-extrabold lg:text-4xl">{details.cta_title}</h2>
                <p className="mt-3 max-w-[46ch] text-base leading-7 text-[#D5DCE3]">{details.cta_text}</p>
                <div className="mt-5 flex flex-wrap gap-2.5">
                    <A href={details.start_href || (nicheEdit ? '#publishers' : '#packages')} className="inline-flex min-h-[46px] items-center rounded-full bg-brand-dark px-4 text-[15px] font-extrabold text-white hover:bg-brand">{buttons.start || 'Start Your Order'}</A>
                    <a href={offerHref} className="inline-flex min-h-[46px] items-center rounded-full border border-white px-4 text-[15px] font-extrabold hover:bg-white hover:text-navy">{buttons.secondary || 'View Packages'}</a>
                    <A href="/contact" className="inline-flex min-h-[46px] items-center rounded-full border border-white px-4 text-[15px] font-extrabold hover:bg-white hover:text-navy">{buttons.contact || 'Talk to Our Team'}</A>
                </div>
            </section>
        </>
    );
}

const packageLooks = {
    starter: 'bg-[#F1F3F5] text-[#3E4C59]',
    professional: 'bg-[#E7F0FA] text-[#1D4E89]',
    pro: 'bg-[#FFF1EC] text-[#D63A10]',
    enterprise: 'bg-[#E5F6F2] text-[#0F766E]',
};

export function PackageTabs({ tabs, send }) {
    const [active, setActive] = useState(tabs[0]?.key);
    const tab = tabs.find((item) => item.key === active) || tabs[0];
    const [quantity, setQuantity] = useState(tab?.min || 1);
    const selected = Math.min(tab.max, Math.max(tab.min, Number(quantity) || tab.min));
    const priced = tierDisplay(tab, selected);
    const [pending, setPending] = useState(false);
    const [errors, setErrors] = useState({});
    const span = tab.max - tab.min;
    const choices = span <= 14 ? Array.from({ length: span + 1 }, (_, index) => tab.min + index) : [];

    function choose(item) {
        setActive(item.key);
        setQuantity(item.min);
        setErrors({});
    }

    function move(next) {
        setQuantity(Math.min(tab.max, Math.max(tab.min, next)));
    }

    async function save(event) {
        event.preventDefault();
        setPending(true);
        setErrors({});
        const result = await send('/cart', 'POST', { package_slug: tab.slug, order_type: 'package', backlinks: selected });
        setPending(false);

        if (result?.errors) {
            setErrors(result.errors);
        }
    }

    return (
        <div className="flex flex-col gap-4">
            <div className="grid gap-4 rounded-[28px] bg-[#EEF1F4] p-4 shadow-[inset_5px_5px_12px_rgba(21,32,41,0.08),inset_-4px_-4px_10px_rgba(255,255,255,0.85)] sm:grid-cols-2 xl:grid-cols-4" role="tablist" aria-label="Package options">
                {tabs.map((item) => {
                    const on = item.key === tab.key;
                    const shown = on ? priced.final : tierDisplay(item, item.min).final;

                    return (
                        <button key={item.key} type="button" role="tab" aria-selected={on} className={`group relative flex flex-col gap-3 overflow-hidden rounded-2xl border p-5 text-left transition-all duration-300 ease-out motion-reduce:transition-none motion-reduce:hover:translate-y-0 ${on ? '-translate-y-1 border-brand bg-gradient-to-br from-[#FFF8F6] via-white to-[#FFE9E1] shadow-[0_18px_36px_-14px_rgba(255,73,23,0.45),-3px_-3px_8px_#fff] ring-2 ring-brand/15' : 'border-[#D5DCE3] bg-white shadow-[6px_6px_16px_rgba(21,32,41,0.14),-4px_-4px_10px_#fff] hover:-translate-y-1 hover:border-brand/50 hover:shadow-[0_18px_34px_-16px_rgba(21,32,41,0.35)]'}`} onClick={() => choose(item)}>
                            <span className={`absolute inset-x-0 top-0 h-1 origin-left bg-gradient-to-r from-brand to-[#FF8A5C] transition-transform duration-300 ${on ? 'scale-x-100' : 'scale-x-0 group-hover:scale-x-100'}`} aria-hidden="true" />
                            <span className="pointer-events-none absolute -top-10 -right-10 h-28 w-28 rounded-full bg-brand/10 opacity-0 blur-2xl transition-opacity duration-300 group-hover:opacity-100" aria-hidden="true" />
                            <span className="flex min-h-7 items-center justify-between gap-2">
                                <span className="font-sans text-lg font-extrabold! text-navy">{item.label}</span>
                                {item.key === 'pro' ? <span className="rounded-full bg-gradient-to-r from-brand to-[#FF7A45] px-2.5 py-1 font-sans text-[11px] font-extrabold! text-white shadow-[0_6px_14px_-4px_rgba(255,73,23,0.6)]">Best value</span> : null}
                            </span>
                            <span className="font-sans text-sm font-semibold text-[#4A5560]">{item.custom ? `${item.min}+ links` : `${item.min}–${item.max} links`}</span>
                            <span className={`inline-flex w-fit rounded-full px-2.5 py-1 font-sans text-[12px] font-extrabold! ${packageLooks[item.key] || packageLooks.starter}`}>{item.custom ? 'Custom quote' : `${item.discount}% off`}</span>
                            <span className="font-sans text-3xl leading-none font-extrabold! tracking-tight text-navy">{on ? money(shown) : `From ${money(shown)}`}</span>
                        </button>
                    );
                })}
            </div>
            <div className="order-card grid overflow-hidden rounded-[28px] border border-[#E6E8EB] shadow-[0_24px_50px_-28px_rgba(17,17,17,0.45)] lg:grid-cols-[minmax(0,1.15fr)_minmax(280px,0.85fr)]">
                <div className="order-card-copy relative flex flex-col gap-6 overflow-hidden bg-gradient-to-br from-white via-white to-[#FFF4EF] p-6 sm:p-8">
                    <span className="pointer-events-none absolute -bottom-16 -left-16 h-56 w-56 rounded-full bg-brand/15 blur-3xl" aria-hidden="true" />
                    <span className="pointer-events-none absolute -top-20 right-0 h-48 w-48 rounded-full bg-[#FFB199]/25 blur-3xl" aria-hidden="true" />
                    <div className="relative flex flex-col gap-2">
                        <p className="font-sans text-xs font-extrabold! tracking-[0.1em] text-brand-dark uppercase">Your selection</p>
                        <p key={tab.key} className="price-live font-sans text-3xl font-extrabold! tracking-tight text-navy">{tab.label} <span className="bg-gradient-to-r from-brand to-[#FF8A5C] bg-clip-text text-transparent">package</span></p>                        <p className="max-w-[48ch] font-sans text-base font-medium leading-6 text-[#4A5560]">{tab.summary}</p>
                    </div>
                    <div className="relative flex items-center justify-between gap-4 overflow-hidden rounded-2xl border border-[#F1E3DD] bg-white/90 py-3 pr-4 pl-5 shadow-[0_14px_30px_-18px_rgba(255,73,23,0.45)] backdrop-blur-sm transition-shadow duration-300 hover:shadow-[0_18px_36px_-16px_rgba(255,73,23,0.5)]">
                        <span className="absolute inset-y-0 left-0 w-1 bg-gradient-to-b from-brand to-[#FF8A5C]" aria-hidden="true" />
                        <p className="font-sans text-base font-extrabold! text-navy">Backlinks</p>
                        <div className="flex items-center gap-2">
                            <button type="button" className="grid h-11 w-11 place-items-center rounded-full border border-[#E6E8EB] bg-white font-sans text-xl text-navy transition-all duration-200 hover:scale-105 hover:border-brand hover:bg-brand hover:text-white active:scale-95 disabled:opacity-40 disabled:hover:scale-100 disabled:hover:border-[#E6E8EB] disabled:hover:bg-white disabled:hover:text-navy" aria-label="Fewer backlinks" disabled={selected <= tab.min} onClick={() => move(selected - 1)}>−</button>
                            <span key={selected} className="price-live min-w-12 text-center font-sans text-3xl font-extrabold tabular-nums text-navy">{selected}</span>
                            <button type="button" className="grid h-11 w-11 place-items-center rounded-full border border-[#E6E8EB] bg-white font-sans text-xl text-navy transition-all duration-200 hover:scale-105 hover:border-brand hover:bg-brand hover:text-white active:scale-95 disabled:opacity-40 disabled:hover:scale-100 disabled:hover:border-[#E6E8EB] disabled:hover:bg-white disabled:hover:text-navy" aria-label="More backlinks" disabled={selected >= tab.max} onClick={() => move(selected + 1)}>+</button>
                        </div>
                    </div>
                    {choices.length > 0 ? (
                        <div className="relative flex flex-wrap gap-2">
                            {choices.map((count) => (
                                <button key={count} type="button" className={`grid h-11 min-w-11 place-items-center rounded-full px-3 font-sans text-sm font-extrabold transition-all duration-200 active:scale-95 ${count === selected ? 'scale-105 bg-gradient-to-br from-brand to-[#FF7A45] text-white shadow-[0_8px_18px_-6px_rgba(255,73,23,0.6)]' : 'border border-[#E6E8EB] bg-white text-navy hover:-translate-y-0.5 hover:border-brand hover:text-brand-dark hover:shadow-[0_8px_16px_-10px_rgba(21,32,41,0.4)]'}`} aria-pressed={count === selected} onClick={() => move(count)}>{count}</button>
                            ))}
                        </div>
                    ) : (
                        <label className="relative block font-sans text-sm font-bold text-[#4A5560]">
                            <span className="sr-only">Backlink quantity</span>
                            <input className="w-full accent-brand" type="range" min={tab.min} max={tab.max} value={selected} onChange={(event) => move(Number(event.target.value))} />
                            <span className="mt-2 flex justify-between font-sans text-xs font-bold"><span>{tab.min}</span><span>{tab.max}</span></span>
                        </label>
                    )}
                </div>
                <form className="order-card-side flex h-full flex-col gap-5 p-6 text-white sm:p-8" onSubmit={save}>
                    <p className="font-sans text-xs font-extrabold! tracking-[0.1em] text-[#FF8A55] uppercase">Live price</p>
                    <div className="flex flex-col gap-3 font-sans text-base font-semibold text-white/80" aria-live="polite">
                        <p className="flex justify-between gap-3"><span>Quantity</span><strong className="font-extrabold! text-white">{priced.quantity}</strong></p>
                        {priced.custom ? <p className="flex justify-between gap-3"><span>Pricing</span><strong className="font-extrabold! text-white">Custom quotation</strong></p> : (
                            <>
                                <p className="flex justify-between gap-3"><span>Subtotal</span><strong className="font-extrabold! text-white">{money(priced.subtotal)}</strong></p>
                                <p className="flex justify-between gap-3 text-[#8DDBA8]"><span>Discount ({tab.discount}%)</span><strong className="font-extrabold!">-{money(priced.discount)}</strong></p>
                            </>
                        )}
                    </div>
                    <div className="mt-auto flex flex-col gap-4 border-t border-white/15 pt-5">
                        <div>
                            <p className="font-sans text-sm font-semibold text-white/70">{priced.custom ? 'Starting price' : 'Final price'}</p>
                            <p key={`${tab.key}-${priced.final}`} className="price-live mt-1 font-sans text-5xl leading-none font-extrabold!">{money(priced.final)}</p>
                        </div>
                        {Object.values(errors).flat().slice(0, 1).map((message) => <p key={message} className="font-sans text-sm font-bold text-[#FFB199]" role="alert">{message}</p>)}
                        <button className="btn-primary w-full font-extrabold!" type="submit" disabled={pending}>{pending ? 'Saving…' : 'Choose websites'}</button>
                    </div>
                </form>
            </div>
        </div>
    );
}

function tierDisplay(tab, quantity) {
    const quote = tab.quote || {};

    if (tab.custom) {
        return { custom: true, quantity, final: quote.final };
    }

    // Mirrors PublicPackages::quote(): whole dollars, starting at the package price
    // for the tab's first link count and capped at $15.
    const base = Number(quote.subtotal || 0);
    const rate = Number(tab.discount || quote.discount_percent || 0) / 100;
    const subtotal = Math.min(15, Math.round((base * quantity) / Math.max(1, Number(tab.min) || 1)));
    const discount = Math.round(subtotal * rate);

    return { custom: false, quantity, subtotal, discount, final: subtotal - discount };
}

const stepsCss = `@keyframes hw-glow{0%,100%{box-shadow:0 0 0 0 rgba(255,81,10,.55)}50%{box-shadow:0 0 0 10px rgba(255,81,10,0)}}.hw-glow{animation:hw-glow 1.8s ease-out infinite}@keyframes hw-shine{from{transform:translateX(-100%)}to{transform:translateX(250%)}}.hw-shine{animation:hw-shine 2.4s ease-in-out infinite}@keyframes hw-float{0%,100%{transform:translateY(0)}50%{transform:translateY(-12px)}}.hw-float{animation:hw-float 7s ease-in-out infinite}.hw-in{transition:opacity .7s cubic-bezier(.22,1,.36,1),transform .7s cubic-bezier(.22,1,.36,1)}@media (prefers-reduced-motion:reduce){.hw-glow,.hw-shine,.hw-float{animation:none}.hw-in{transition:none;opacity:1!important;transform:none!important}}`;

function StepsSection({ title, steps, href, label }) {
    const ref = useRef(null);
    const [seen, setSeen] = useState(false);
    const [active, setActive] = useState(0);
    const [paused, setPaused] = useState(false);
    const count = steps.length;

    useEffect(() => {
        const el = ref.current;
        if (!el) return undefined;
        const io = new IntersectionObserver(([entry]) => { if (entry.isIntersecting) { setSeen(true); io.disconnect(); } }, { threshold: 0.2 });
        io.observe(el);
        return () => io.disconnect();
    }, []);

    useEffect(() => {
        if (!seen || paused || count < 2 || window.matchMedia('(prefers-reduced-motion: reduce)').matches) return undefined;
        const id = window.setInterval(() => setActive((i) => (i + 1) % count), 2600);
        return () => window.clearInterval(id);
    }, [seen, paused, count]);

    const progress = count > 1 ? (active / (count - 1)) * 100 : 100;

    return (
        <section ref={ref} className="relative isolate overflow-hidden bg-navy px-6 py-16 text-white lg:px-14 lg:py-24" aria-labelledby="steps-heading">
            <style>{stepsCss}</style>
            <div className="hw-float pointer-events-none absolute -top-40 -left-32 -z-10 h-[30rem] w-[30rem] rounded-full bg-brand/20 blur-[130px]" aria-hidden="true" />
            <div className="hw-float pointer-events-none absolute -right-32 -bottom-40 -z-10 h-[26rem] w-[26rem] rounded-full bg-[#3D7BC4]/20 blur-[120px]" style={{ animationDelay: '-3.5s' }} aria-hidden="true" />
            <div className="pointer-events-none absolute inset-0 -z-10 opacity-[.07] [background-image:linear-gradient(#fff_1px,transparent_1px),linear-gradient(90deg,#fff_1px,transparent_1px)] [background-size:56px_56px] [mask-image:radial-gradient(ellipse_at_center,#000_25%,transparent_75%)]" aria-hidden="true" />

            <div className="flex flex-col items-center gap-5 text-center">
                <div className={`hw-in ${seen ? 'translate-y-0 opacity-100' : 'translate-y-6 opacity-0'}`}>
                    <p className="inline-flex items-center rounded-full border border-[#FF8A55]/30 bg-white/5 px-3.5 py-1.5 text-xs font-extrabold tracking-[0.1em] text-[#FF8A55] uppercase">How it works</p>
                    <h2 id="steps-heading" className="mx-auto mt-4 max-w-2xl text-3xl font-extrabold tracking-tight text-white lg:text-[44px] lg:leading-[1.1]">{title}</h2>
                </div>
                {count > 0 ? (
                    <p className={`hw-in font-display text-sm font-bold text-white/60 tabular-nums ${seen ? 'opacity-100' : 'opacity-0'}`} aria-hidden="true">
                        Step <span className="text-2xl text-white">{String(active + 1).padStart(2, '0')}</span> / {String(count).padStart(2, '0')}
                    </p>
                ) : null}
            </div>

            <div className="relative mt-12" onMouseEnter={() => setPaused(true)} onMouseLeave={() => setPaused(false)} onFocus={() => setPaused(true)} onBlur={() => setPaused(false)}>
                <div className="pointer-events-none absolute top-7 right-[10%] left-[10%] hidden h-[3px] overflow-hidden rounded-full bg-white/10 xl:block" aria-hidden="true">
                    <span className="block h-full rounded-full bg-gradient-to-r from-brand to-[#FF8A5C] shadow-[0_0_14px_rgba(255,81,10,.8)] transition-[width] duration-700 ease-out" style={{ width: `${seen ? progress : 0}%` }} />
                </div>

                <ol className="relative grid gap-5 md:grid-cols-2 xl:grid-cols-5">
                    {steps.map((step, index) => {
                        const on = index === active;
                        const done = index < active;

                        return (
                            <li key={step[0]} className={`hw-in group flex flex-col ${seen ? 'translate-y-0 opacity-100' : 'translate-y-10 opacity-0'}`} style={{ transitionDelay: seen ? `${150 + index * 120}ms` : '0ms' }} onMouseEnter={() => setActive(index)}>
                                <span className={`relative z-10 grid h-14 w-14 place-items-center rounded-full font-display text-lg font-black transition duration-500 xl:mx-auto ${on ? 'hw-glow scale-110 bg-gradient-to-br from-brand to-[#FF8A5C] text-white' : done ? 'bg-brand/90 text-white' : 'bg-[#1E2A36] text-white/60 ring-1 ring-white/15'}`}>
                                    {done ? <Mark name="check" className="h-6 w-6" /> : String(index + 1).padStart(2, '0')}
                                </span>
                                <div className={`relative mt-5 flex-1 overflow-hidden rounded-[22px] p-6 transition duration-500 ${on ? 'bg-white text-navy shadow-[0_30px_60px_-24px_rgba(255,81,10,.65)] motion-safe:-translate-y-1.5' : 'bg-white/[0.06] text-white ring-1 ring-white/10 backdrop-blur-sm hover:bg-white/10'}`}>
                                    {on ? <span className="hw-shine pointer-events-none absolute inset-y-0 left-0 w-1/3 -skew-x-12 bg-gradient-to-r from-transparent via-brand/10 to-transparent" aria-hidden="true" /> : null}
                                    <span className={`absolute inset-x-0 top-0 h-1 bg-gradient-to-r from-brand to-[#FF8A5C] transition duration-500 origin-left ${on ? 'scale-x-100' : 'scale-x-0'}`} aria-hidden="true" />
                                    <h3 className={`relative text-lg font-extrabold transition-colors duration-500 ${on ? 'text-navy' : 'text-white'}`}>{step[0]}</h3>
                                    <p className={`relative mt-2 text-[15px] leading-6 transition-colors duration-500 ${on ? 'text-[#4A5560]' : 'text-white/65'}`}>{step[1]}</p>
                                </div>
                            </li>
                        );
                    })}
                </ol>
            </div>

            <div className={`hw-in mt-10 flex flex-wrap items-center gap-4 ${seen ? 'translate-y-0 opacity-100' : 'translate-y-6 opacity-0'}`} style={{ transitionDelay: seen ? `${200 + count * 120}ms` : '0ms' }}>
                <A href={href} className="group relative inline-flex min-h-12 items-center gap-3 overflow-hidden rounded-full bg-gradient-to-r from-brand to-[#FF8A5C] py-1.5 pr-1.5 pl-6 text-[15px] font-extrabold text-white shadow-[0_0_0_4px_rgba(255,81,10,0.25),0_14px_34px_-10px_rgba(255,81,10,0.9)] transition hover:-translate-y-0.5 focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-white">
                    <span className="pointer-events-none absolute -top-1/2 -left-1/3 h-[200%] w-1/4 rotate-12 bg-white/40 blur-md transition-all duration-700 group-hover:left-[120%]" aria-hidden="true" />
                    <span className="relative">{label}</span>
                    <span className="relative grid h-9 w-9 place-items-center rounded-full bg-white text-brand transition group-hover:translate-x-0.5" aria-hidden="true">→</span>
                </A>
                <span className="text-sm text-white/55">{count} simple steps, from choosing to your live report.</span>
            </div>
        </section>
    );
}
