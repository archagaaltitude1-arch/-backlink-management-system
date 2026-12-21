import { useEffect, useRef, useState } from 'react';

/* "Why BacklinkPro" bento grid. Shows the original four reasons (title and text) unchanged. */

function useInView(ref) {
    const [seen, setSeen] = useState(false);
    useEffect(() => {
        const el = ref.current;
        if (!el) return undefined;
        const io = new IntersectionObserver(([e]) => { if (e.isIntersecting) { setSeen(true); io.disconnect(); } }, { threshold: 0.15 });
        io.observe(el);
        return () => io.disconnect();
    }, [ref]);
    return seen;
}

// Bento placement for six cards on large screens.
const spans = [
    'lg:col-span-2 lg:row-span-2',
    'lg:col-span-2',
    '',
    '',
];

// Real photo behind each reason card, by the reason's original position.
const photos = [
    '/images/hero/hero-typing-laptop.jpg',
    '/images/hero/real-analytics-cro.jpg',
    '/images/hero/real-analytics-mobile.jpg',
    '/images/hero/hero-desk-calculator.jpg',
];

export function WhySection({ reasons, renderIcon, stats, sectionClass }) {
    const [active, setActive] = useState(0);
    const cards = reasons.slice(0, 4);
    // The chosen card takes the large first slot; the others keep their order.
    const order = [active, ...cards.map((_, i) => i).filter((i) => i !== active)];
    const ref = useRef(null);
    const seen = useInView(ref);
    const reveal = (i) => ({
        className: `transition-all duration-700 ease-out motion-reduce:transition-none ${seen ? 'translate-y-0 opacity-100' : 'translate-y-8 opacity-0'} motion-reduce:translate-y-0 motion-reduce:opacity-100`,
        style: { transitionDelay: seen ? `${i * 90}ms` : '0ms' },
    });

    return (
        <section ref={ref} className={`${sectionClass} why-pro relative overflow-hidden`} aria-labelledby="why-heading">
            <div className="pointer-events-none absolute -right-32 top-20 h-96 w-96 rounded-full bg-brand/10 blur-[110px]" aria-hidden="true" />
            <div className="relative mx-auto w-full max-w-7xl">
                <div className="grid items-center gap-6 lg:grid-cols-[minmax(0,1.3fr)_minmax(16rem,0.7fr)] lg:gap-12">
                    <div {...reveal(0)}>
                        <h2 id="why-heading" className="max-w-2xl text-3xl leading-[1.15] tracking-[-0.02em] text-[#111111] lg:text-[40px]">One Partner for Text Links, Contextual Links, Guest Posts & Niche Edits</h2>
                    </div>
                    <div {...reveal(1)}>
                        <div className="relative max-w-sm overflow-hidden rounded-2xl lg:ml-auto bg-[#171B20] p-5 pl-6 shadow-[0_20px_44px_-22px_rgba(23,27,32,.8)] ring-1 ring-white/10">
                            <span className="absolute inset-y-0 left-0 w-1.5 bg-gradient-to-b from-brand to-[#FF8A5C]" aria-hidden="true" />
                            <span className="pointer-events-none absolute -top-10 -right-10 h-28 w-28 rounded-full bg-brand/25 blur-2xl" aria-hidden="true" />
                            <svg className="pointer-events-none absolute right-3 bottom-1 h-14 w-14 text-white/[0.06]" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M9.6 5.5C6 6.9 3.5 9.9 3.5 14v4.5h6.3v-6.3H6.7c.2-2.3 1.6-4 3.9-4.9Zm10.4 0c-3.6 1.4-6.1 4.4-6.1 8.5v4.5h6.3v-6.3h-3.1c.2-2.3 1.6-4 3.9-4.9Z" /></svg>
                            <h3 className="relative text-[18px] leading-[1.8] font-extrabold text-white">
                                Why brands and agencies rely on <span className="text-brand">LinksBee</span> for <span className="relative inline-block pb-2.5">safe, lasting<svg className="absolute bottom-0 left-0 h-1.5 w-full text-brand" viewBox="0 0 200 8" preserveAspectRatio="none" fill="none" aria-hidden="true"><path d="M2 6C60 1 140 1 198 5" stroke="currentColor" strokeWidth="3" strokeLinecap="round" /></svg></span> link building.
                            </h3>
                        </div>
                    </div>
                </div>

                {stats}

                <style>{`@keyframes why-swap{from{opacity:0;transform:scale(.96)}to{opacity:1;transform:none}}.why-swap{animation:why-swap .45s cubic-bezier(.22,1,.36,1)}@keyframes why-zoom{from{transform:scale(1.12)}to{transform:scale(1)}}.why-zoom{animation:why-zoom 1.2s cubic-bezier(.22,1,.36,1)}@media (prefers-reduced-motion:reduce){.why-swap,.why-zoom{animation:none}}`}</style>
                <div className="mt-10 grid gap-4 sm:grid-cols-2 lg:grid-cols-4 lg:grid-rows-[repeat(2,minmax(170px,auto))]">
                    {order.map((idx, slot) => {
                        const [icon, title, text] = cards[idx];
                        const featured = slot === 0;
                        const r = reveal(slot + 2);
                        return (
                            <article
                                key={`${title}-${slot === 0 ? active : 'x'}`}
                                role={featured ? undefined : 'button'}
                                tabIndex={featured ? undefined : 0}
                                aria-label={featured ? undefined : `Show ${title}`}
                                onClick={featured ? undefined : () => setActive(idx)}
                                onKeyDown={featured ? undefined : (e) => { if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); setActive(idx); } }}
                                className={`${spans[slot] || ''} ${r.className} why-swap group relative isolate flex min-h-[170px] flex-col overflow-hidden rounded-2xl border p-5 ${featured
                                    ? 'border-brand/50 text-white shadow-[0_30px_60px_-28px_rgba(255,81,10,.55)]'
                                    : 'cursor-pointer border-[#E3E5E8] bg-white text-[#111111] shadow-[0_10px_30px_-20px_rgba(17,17,17,.35)] hover:-translate-y-1 hover:border-brand/50 hover:shadow-[0_26px_50px_-24px_rgba(17,17,17,.45)] focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-brand'}`}
                                style={r.style}
                            >
                                {/* real photo background with charcoal-to-orange overlay */}
                                {featured ? <img src={photos[idx]} alt="" loading="lazy" className={`absolute inset-0 -z-20 h-full w-full object-cover transition-transform duration-700 group-hover:scale-110 why-zoom`} aria-hidden="true" /> : null}
                                <span className={`absolute inset-0 -z-10 ${featured ? 'bg-[linear-gradient(160deg,rgba(17,17,17,.55)_0%,rgba(17,17,17,.82)_55%,rgba(255,81,10,.55)_130%)]' : 'hidden'}`} aria-hidden="true" />
                                <span className={`pointer-events-none absolute -right-16 -top-16 h-44 w-44 rounded-full blur-2xl transition-all duration-700 group-hover:scale-150 ${featured ? 'bg-brand/40' : 'bg-brand/0 group-hover:bg-brand/10'}`} aria-hidden="true" />

                                <div className="relative flex items-start justify-between gap-3">
                                    <span className={`grid place-items-center rounded-2xl transition-all duration-300 group-hover:rotate-[-6deg] group-hover:scale-110 ${featured ? 'h-12 w-12 bg-brand text-white' : 'h-10 w-10 bg-[#111111] text-white group-hover:bg-brand'}`}>
                                        {renderIcon(icon)}
                                    </span>
                                    <span className={`font-display text-sm font-bold ${featured ? 'text-white/60' : 'text-[#C5CBD1]'}`}>{String(idx + 1).padStart(2, '0')}</span>
                                </div>

                                <h3 className={`relative font-display ${featured ? 'mt-auto pt-6' : 'mt-3'} font-extrabold tracking-tight ${featured ? 'text-[24px] leading-tight sm:text-[28px]' : 'text-[17px] leading-snug'}`}>{title}</h3>
                                <p className={`relative mt-2 ${featured ? 'max-w-md text-[15px] leading-7 text-white/80' : 'text-[13px] leading-6 text-[#4A5560]'}`}>{text}</p>
                                {featured ? null : <span className="relative mt-auto inline-flex items-center gap-1.5 pt-3 text-[13px] font-bold text-brand">View <span aria-hidden="true" className="transition group-hover:translate-x-1">→</span></span>}
                            </article>
                        );
                    })}
                </div>
            </div>
        </section>
    );
}
