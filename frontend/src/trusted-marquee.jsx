import { A } from './chrome';

/* Looping "Trusted by" strip shown under the hero. Uses the site's real niche list, not invented client logos. */

const css = `
.tm-track { animation: tm-scroll var(--tm-speed, 40s) linear infinite; }
.tm:hover .tm-track { animation-play-state: paused; }
@keyframes tm-scroll { from { transform: translateX(0) } to { transform: translateX(-50%) } }
@media (prefers-reduced-motion: reduce) { .tm-track { animation: none; } }
`;

function Spark() {
    return (
        <svg viewBox="0 0 24 24" className="h-3.5 w-3.5 shrink-0 text-brand" fill="currentColor" aria-hidden="true">
            <path d="M12 0c1 7 5 11 12 12-7 1-11 5-12 12-1-7-5-11-12-12 7-1 11-5 12-12Z" />
        </svg>
    );
}

export function TrustedMarquee({ niches }) {
    const items = (niches || []).filter((n) => n?.name);
    if (items.length === 0) return null;

    // Repeat so one half always fills the widest screens, then double for a seamless loop.
    const base = [];
    while (base.length < 12) base.push(...items);
    const loop = [...base, ...base];

    return (
        <section className="tm relative overflow-hidden border-y border-white/10 bg-[#111111] py-5 text-white" aria-label="Trusted across niches">
            <style>{css}</style>
            <div className="mx-auto flex w-full max-w-[1440px] flex-col items-center gap-4 px-6 md:flex-row md:gap-8 lg:px-12">
                <p className="eyebrow flex shrink-0 items-center gap-2 whitespace-nowrap text-white/60">
                    <span className="relative flex h-2 w-2" aria-hidden="true">
                        <span className="absolute inline-flex h-full w-full animate-ping rounded-full bg-brand opacity-75 motion-reduce:animate-none" />
                        <span className="relative inline-flex h-2 w-2 rounded-full bg-brand" />
                    </span>
                    Trusted by brands across
                </p>

                <div className="relative w-full min-w-0 overflow-hidden [mask-image:linear-gradient(90deg,transparent,#000_8%,#000_92%,transparent)]">
                    <ul className="tm-track flex w-max items-center gap-3" style={{ '--tm-speed': `${Math.max(30, base.length * 3.5)}s` }}>
                        {loop.map((n, i) => (
                            <li key={`${n.slug}-${i}`} aria-hidden={i >= items.length ? 'true' : undefined}>
                                <A
                                    href={`/niches/${n.slug}`}
                                    tabIndex={i >= items.length ? -1 : undefined}
                                    className="group flex items-center gap-2.5 whitespace-nowrap rounded-full border border-white/10 bg-white/[0.04] px-5 py-2.5 font-display text-[15px] font-bold text-white/80 transition-colors duration-300 hover:border-brand/60 hover:bg-brand hover:text-white"
                                >
                                    <Spark />
                                    {n.name}
                                </A>
                            </li>
                        ))}
                    </ul>
                </div>
            </div>
        </section>
    );
}
