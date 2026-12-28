import { useEffect, useState } from 'react';
import { A } from './chrome';

const servicePhotos = {
    'contextual-link': ['/images/services/hero-contextual.jpg', 'Three colleagues reviewing an article on a laptop in a dark office'],
    'text-link': ['/images/services/hero-text-link.jpg', 'Two people working on laptops facing each other at night'],
    'guest-post': ['/images/services/hero-guest-post.jpg', 'Two editors reviewing an article under a desk lamp at night'],
    'niche-edit': ['/images/services/hero-niche-edit.jpg', 'Two editors marking a sentence into an existing article at night'],
};

const DURATION = 7000;

const css = `
@keyframes sv-progress{from{transform:scaleX(0)}to{transform:scaleX(1)}}
.sv-bar{transform-origin:left;animation:sv-progress ${DURATION}ms linear forwards}
.sv-paused .sv-bar{animation-play-state:paused}
@keyframes sv-in{from{opacity:0;transform:translateY(16px)}to{opacity:1;transform:none}}
.sv-in{animation:sv-in .6s cubic-bezier(.2,.7,.2,1) both}
@keyframes sv-zoom{from{transform:scale(1.12)}to{transform:scale(1)}}
.sv-zoom{animation:sv-zoom 1.4s cubic-bezier(.2,.7,.2,1) both}
@keyframes sv-spin{to{transform:rotate(360deg)}}
.sv-spin{animation:sv-spin 26s linear infinite}
@media (prefers-reduced-motion:reduce){.sv-bar,.sv-in,.sv-zoom,.sv-spin{animation:none}.sv-bar{transform:scaleX(1)}}
`;

const pad = (n) => String(n).padStart(2, '0');

export function ServicesShowcase({ cards, servicesPublished, sectionClass }) {
    const ordered = [...cards.filter((c) => c.featured), ...cards.filter((c) => !c.featured)];
    const [index, setIndex] = useState(0);
    const [paused, setPaused] = useState(false);
    const active = ordered[index] || ordered[0];

    useEffect(() => {
        if (paused || ordered.length < 2) return undefined;
        const t = setTimeout(() => setIndex((i) => (i + 1) % ordered.length), DURATION);
        return () => clearTimeout(t);
    }, [index, paused, ordered.length]);

    if (!active) return null;
    const photo = servicePhotos[active.slug];

    return (
        <section className={`${sectionClass} relative overflow-hidden bg-[#0c0c0e]`} aria-labelledby="services-heading">
            <style>{css}</style>
            <div className="pointer-events-none absolute -top-40 -left-40 h-[28rem] w-[28rem] rounded-full bg-brand/15 blur-[120px]" />
            <div className="pointer-events-none absolute inset-0 opacity-[.07]" style={{ backgroundImage: 'linear-gradient(#fff 1px, transparent 1px), linear-gradient(90deg, #fff 1px, transparent 1px)', backgroundSize: '64px 64px', maskImage: 'radial-gradient(ellipse at center, #000 30%, transparent 75%)' }} />

            <div className={`relative mx-auto grid w-full max-w-7xl items-center gap-12 lg:grid-cols-[0.95fr_1.05fr] lg:gap-16 ${paused ? 'sv-paused' : ''}`}
                onMouseEnter={() => setPaused(true)} onMouseLeave={() => setPaused(false)}>
                <div className="min-w-0">
                    <p className="eyebrow inline-flex items-center gap-2 text-brand">Our services</p>
                    <h2 id="services-heading" className="mt-6 max-w-xl text-3xl text-white sm:text-4xl lg:text-5xl">Link building services built around real results</h2>
                    <p className="mt-5 max-w-md text-[17px] leading-7 text-[#A7ADB4]">Order text links, contextual links, guest posts and niche edits on checked publisher websites—with clear metrics, fast delivery, and reports made for agencies and in-house teams.</p>
                    {servicesPublished ? null : <p className="mt-4 max-w-md text-sm leading-6 text-[#A7ADB4]" role="status">Service prices are not published yet. A starting price appears once that service is active.</p>}

                    <div className="mt-8 divide-y divide-white/10 border-y border-white/10" role="tablist" aria-label="Services">
                        {ordered.map((card, i) => {
                            const selected = i === index;
                            return (
                                <button key={card.slug} type="button" role="tab" aria-selected={selected} onClick={() => setIndex(i)}
                                    className="group relative flex w-full items-center gap-3 py-4 text-left focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand sm:gap-5 sm:py-6">
                                    <span className={`font-sans text-sm font-bold tabular-nums transition-colors ${selected ? 'text-brand' : 'text-white/30 group-hover:text-white/60'}`}>{pad(i + 1)}</span>
                                    <span className={`flex-1 font-sans text-lg font-bold transition-all duration-300 sm:text-xl lg:text-2xl ${selected ? 'translate-x-1 text-white' : 'text-white/45 group-hover:text-white/80'}`}>{card.title}</span>
                                    {card.price ? <span className={`hidden text-sm font-bold sm:block ${selected ? 'text-white' : 'text-white/30'}`}>{card.price}</span> : null}
                                    <span className={`grid h-9 w-9 place-items-center rounded-full border transition-all duration-300 ${selected ? '-rotate-45 border-brand bg-brand text-white' : 'border-white/15 text-white/40 group-hover:border-white/40'}`} aria-hidden="true">→</span>
                                    <span className="absolute bottom-[-1px] left-0 h-[2px] w-full overflow-hidden">
                                        {selected && <span key={`${card.slug}-${index}`} className="sv-bar block h-full w-full bg-brand" />}
                                    </span>
                                </button>
                            );
                        })}
                    </div>
                </div>

                <div className="relative min-w-0" role="tabpanel">
                    <svg className="sv-spin pointer-events-none absolute -top-10 -right-10 h-40 w-40 text-brand/40" viewBox="0 0 100 100" fill="none" aria-hidden="true">
                        <circle cx="50" cy="50" r="46" stroke="currentColor" strokeDasharray="3 6" />
                        <circle cx="50" cy="50" r="34" stroke="currentColor" strokeOpacity=".5" />
                    </svg>
                    <div className="relative overflow-hidden rounded-[28px] border border-white/10 bg-[#111111] shadow-[0_40px_80px_-30px_rgba(255,73,23,0.35)]">
                        <div className="relative h-72 overflow-hidden sm:h-80">
                            <img key={active.slug} src={photo?.[0]} alt={photo?.[1] || active.title} className="sv-zoom absolute inset-0 h-full w-full object-cover object-[72%_center]" loading="lazy" />
                            <div className="absolute inset-0 bg-gradient-to-t from-[#111111] via-[#111111]/30 to-transparent" />
                            <div className="absolute top-4 left-4 flex items-center gap-2 rounded-full bg-black/50 px-3 py-1.5 text-[11px] font-bold tracking-widest text-white uppercase backdrop-blur">
                                {active.featured ? 'Most popular' : 'Service'}
                            </div>
                            <div className="absolute top-4 right-4 font-sans text-sm font-bold text-white/80 tabular-nums">{pad(index + 1)} <span className="text-white/40">/ {pad(ordered.length)}</span></div>
                            {active.price ? <span className="absolute right-5 bottom-5 rounded-full bg-brand px-4 py-2 text-sm font-extrabold text-white shadow-lg">{active.price}</span> : null}
                        </div>
                        <div key={active.slug} className="sv-in relative -mt-14 px-5 pb-6 sm:px-8 sm:pb-7">
                            <h3 className="text-2xl text-white sm:text-3xl lg:text-4xl">{active.title}</h3>
                            <p className="mt-3 text-[15px] leading-7 text-[#A7ADB4]">{active.description}</p>
                            <p className="mt-3 rounded-xl border border-white/10 bg-white/5 px-4 py-3 text-sm text-white/80"><span className="font-bold text-brand">Best for:</span> {active.best_for}</p>
                            <div className="mt-6 grid grid-cols-1 gap-3.5 sm:grid-cols-2">
                                {(active.options || []).slice(0, 4).map((option) => (
                                    <A key={option.label} href={option.href} className="inline-flex min-h-10 w-full items-center justify-center rounded-full border border-white/15 bg-white/[0.03] px-3 text-center text-sm font-semibold text-white/80 transition hover:border-brand hover:text-brand">{option.label}</A>
                                ))}
                            </div>
                            <A href={active.cta_href || `/services/${active.slug}`} className="group relative mt-7 inline-flex min-h-12 w-full items-center justify-between gap-3 overflow-hidden rounded-full bg-gradient-to-r from-brand to-[#FF8A5C] py-1.5 pr-1.5 pl-5 text-sm font-extrabold text-white shadow-[0_0_0_4px_rgba(255,81,10,0.25),0_14px_34px_-10px_rgba(255,81,10,0.9)] ring-1 ring-white/30 transition hover:-translate-y-0.5 hover:shadow-[0_0_0_6px_rgba(255,81,10,0.3),0_20px_40px_-10px_rgba(255,81,10,1)] focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-white motion-reduce:hover:translate-y-0 sm:w-auto sm:justify-start sm:pl-6 sm:text-[15px]">
                                <span className="pointer-events-none absolute inset-0 rounded-full ring-2 ring-brand/60 animate-ping motion-reduce:hidden" aria-hidden="true" />
                                <span className="pointer-events-none absolute -top-1/2 -left-1/3 h-[200%] w-1/4 rotate-12 bg-white/40 blur-md transition-all duration-700 group-hover:left-[120%]" aria-hidden="true" />
                                <span className="relative">{active.button}</span>
                                <span className="relative grid h-9 w-9 place-items-center rounded-full bg-white text-brand transition group-hover:translate-x-0.5" aria-hidden="true">→</span>
                            </A>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    );
}
