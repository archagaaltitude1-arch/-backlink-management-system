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

export function WhySection({ reasons, renderIcon, stats, sectionClass }) {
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
                <div className="grid items-end gap-6 lg:grid-cols-[minmax(0,1.2fr)_minmax(16rem,0.7fr)] lg:gap-16">
                    <div {...reveal(0)}>
                        <p className="eyebrow inline-flex items-center gap-2 rounded-full border border-[#E3E5E8] bg-white px-4 py-2 text-[#4A5560] shadow-sm">
                            <span className="h-2 w-2 rounded-full bg-brand" aria-hidden="true" />[[ Why BacklinkPro ]]
                        </p>
                        <h2 id="why-heading" className="mt-5 max-w-2xl text-4xl leading-[1.1] tracking-[-0.02em] text-[#111111] lg:text-[48px]">One Partner for Text Links, Contextual Links, Guest Posts & Niche Edits</h2>
                    </div>
                    <div {...reveal(1)}>
                        <p className="max-w-sm border-l-2 border-brand pl-4 text-[15px] leading-7 text-[#4A5560]">Why brands and agencies rely on BacklinkPro for safe, lasting link building.</p>
                    </div>
                </div>

                {stats}

                <div className="mt-6 grid auto-rows-fr gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    {reasons.slice(0, 4).map(([icon, title, text], i) => {
                        const featured = i === 0;
                        const r = reveal(i + 2);
                        return (
                            <article
                                key={title}
                                className={`${spans[i] || ''} ${r.className} group relative flex flex-col overflow-hidden rounded-3xl border p-6 sm:p-7 ${featured
                                    ? 'border-[#111111] bg-[#111111] text-white'
                                    : 'border-[#E3E5E8] bg-white text-[#111111] shadow-[0_10px_30px_-20px_rgba(17,17,17,.35)] hover:-translate-y-1 hover:border-brand/40 hover:shadow-[0_26px_50px_-24px_rgba(17,17,17,.45)]'}`}
                                style={r.style}
                            >
                                {/* hover glow */}
                                <span className={`pointer-events-none absolute -right-16 -top-16 h-44 w-44 rounded-full blur-2xl transition-all duration-700 group-hover:scale-150 ${featured ? 'bg-brand/40' : 'bg-brand/0 group-hover:bg-brand/10'}`} aria-hidden="true" />
                                {featured && (
                                    <svg className="pointer-events-none absolute -bottom-10 -right-10 h-64 w-64 text-white/[0.06]" viewBox="0 0 200 200" fill="none" stroke="currentColor" strokeWidth="1.5" aria-hidden="true">
                                        <circle cx="100" cy="100" r="40" /><circle cx="100" cy="100" r="70" /><circle cx="100" cy="100" r="98" />
                                    </svg>
                                )}

                                <div className="relative flex items-start justify-between gap-3">
                                    <span className={`grid place-items-center rounded-2xl transition-all duration-300 group-hover:rotate-[-6deg] group-hover:scale-110 ${featured ? 'h-14 w-14 bg-brand text-white' : 'h-12 w-12 bg-[#111111] text-white group-hover:bg-brand'}`}>
                                        {renderIcon(icon)}
                                    </span>
                                    <span className="flex items-center gap-3">
                                        <span className={`font-display text-sm font-bold ${featured ? 'text-white/40' : 'text-[#C5CBD1]'}`}>{String(i + 1).padStart(2, '0')}</span>
                                    </span>
                                </div>

                                <h3 className={`relative mt-auto pt-8 font-display font-extrabold tracking-tight ${featured ? 'text-[28px] leading-tight sm:text-[34px]' : 'text-[19px]'}`}>{title}</h3>
                                <p className={`relative mt-3 leading-7 ${featured ? 'max-w-md text-[16px] text-white/70' : 'text-sm text-[#4A5560]'}`}>{text}</p>
                            </article>
                        );
                    })}
                </div>
            </div>
        </section>
    );
}
