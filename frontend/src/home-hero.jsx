import { useEffect, useRef, useState } from 'react';
import { A } from './chrome';

// Hero palette (from the hero brief)
const O = '#FF510A'; // signature orange
const C = '#171B20'; // charcoal
const I = '#FFF7F1'; // warm ivory

const css = `
@import url('https://fonts.googleapis.com/css2?family=Caveat:wght@600;700&display=swap');
.hx-hand{font-family:'Caveat',cursive;font-weight:700;display:inline-block}
.hx{background:${C}}
.hx-grain{background-image:radial-gradient(rgba(255,255,255,.06) 1px,transparent 1px);background-size:18px 18px}
.hx-in{opacity:0;transform:translateY(22px);transition:opacity .8s ease var(--d,0s),transform .8s cubic-bezier(.2,.7,.2,1) var(--d,0s)}
.is-in .hx-in{opacity:1;transform:none}
.hx-pop{opacity:0;transform:translateY(30px) scale(.92) rotate(var(--r,0deg));transition:opacity .8s ease var(--d,0s),transform 1s cubic-bezier(.2,.8,.2,1.1) var(--d,0s)}
.is-in .hx-pop{opacity:1;transform:rotate(var(--r,0deg))}
.hx-par{transform:translate3d(var(--px,0),var(--py,0),0);transition:transform .6s cubic-bezier(.2,.7,.2,1)}
@keyframes hx-float{0%,100%{translate:0 0}50%{translate:0 -10px}}
.hx-float{animation:hx-float 6s ease-in-out infinite}
.hx-float-2{animation:hx-float 7.5s ease-in-out 1s infinite}
.hx-hover{transition:transform .5s cubic-bezier(.2,.7,.2,1)}
.hx-hover:hover{transform:rotate(0deg) scale(1.04)}
@keyframes hx-draw{to{stroke-dashoffset:0}}
.hx-line{stroke-dasharray:900;stroke-dashoffset:900}
.is-in .hx-line{animation:hx-draw 1.6s cubic-bezier(.6,.1,.2,1) .9s forwards}
@keyframes hx-dash{to{stroke-dashoffset:-24}}
.hx-dots{stroke-dasharray:2 6;animation:hx-dash 1.6s linear infinite}
@keyframes hx-badge{0%{opacity:0;transform:scale(.3) rotate(-90deg)}70%{transform:scale(1.1) rotate(8deg)}100%{opacity:1;transform:scale(1) rotate(0)}}
.hx-badge{opacity:0}
.is-in .hx-badge{animation:hx-badge .9s cubic-bezier(.2,.8,.2,1) 1.2s forwards}
.hx-btn{display:inline-flex;align-items:center;gap:.75rem;min-height:3.5rem;padding:0 1.6rem;font-weight:800;font-size:16px;transition:transform .25s,box-shadow .25s,background .25s,color .25s}
.hx-btn-main{background:${O};color:#fff;box-shadow:6px 6px 0 -2px ${C},6px 6px 0 0 #fff}
.hx-btn-main:hover{transform:translate(-2px,-2px);box-shadow:9px 9px 0 -2px ${C},9px 9px 0 0 #fff}
.hx-btn-line{border:2px solid #fff;color:#fff;border-radius:4px}
.hx-btn-line:hover{background:#fff;color:${C}}
.hx-btn svg{transition:transform .25s}.hx-btn:hover svg{transform:translateX(4px)}
@media (prefers-reduced-motion:reduce){.hx-in,.hx-pop{opacity:1;transform:rotate(var(--r,0deg));transition:none}.hx-float,.hx-float-2,.hx-dots{animation:none}.hx-line{stroke-dashoffset:0;animation:none!important}.hx-badge{opacity:1;animation:none!important}.hx-par{transition:none}}
`;

const Arrow = () => (
    <svg viewBox="0 0 24 24" className="h-5 w-5" fill="none" stroke="currentColor" strokeWidth="2.4" strokeLinecap="round" strokeLinejoin="round" aria-hidden="true"><path d="M4 12h16M14 6l6 6-6 6" /></svg>
);

function Layer({ depth, className, children }) {
    return <div data-depth={depth} className={`hx-par absolute ${className}`}>{children}</div>;
}

function Scribble({ className, d }) {
    return (
        <svg viewBox="0 0 100 60" className={className} fill="none" aria-hidden="true">
            <path d={d} stroke="#fff" strokeWidth="2.6" strokeLinecap="round" strokeLinejoin="round" />
        </svg>
    );
}

export function HomeHero({ publishers, dashboardHref }) {
    const ref = useRef(null);
    const [shown, setShown] = useState(false);

    useEffect(() => {
        const hero = ref.current;
        const id = requestAnimationFrame(() => setShown(true));
        const reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        const desktop = window.matchMedia('(min-width: 1024px)');
        if (!hero || reduce) return () => cancelAnimationFrame(id);
        const layers = hero.querySelectorAll('[data-depth]');
        let frame = null, mx = 0, my = 0;
        const apply = () => {
            frame = null;
            layers.forEach((l) => {
                const d = Number(l.dataset.depth);
                l.style.setProperty('--px', `${(mx * d).toFixed(1)}px`);
                l.style.setProperty('--py', `${(my * d).toFixed(1)}px`);
            });
        };
        const move = (e) => {
            if (!desktop.matches || e.pointerType !== 'mouse') return;
            const r = hero.getBoundingClientRect();
            mx = (e.clientX - r.left) / r.width - 0.5;
            my = (e.clientY - r.top) / r.height - 0.5;
            frame ??= requestAnimationFrame(apply);
        };
        const leave = () => { mx = 0; my = 0; frame ??= requestAnimationFrame(apply); };
        hero.addEventListener('pointermove', move);
        hero.addEventListener('pointerleave', leave);
        return () => {
            cancelAnimationFrame(id);
            if (frame) cancelAnimationFrame(frame);
            hero.removeEventListener('pointermove', move);
            hero.removeEventListener('pointerleave', leave);
        };
    }, []);

    return (
        <section ref={ref} className={`hx relative isolate overflow-hidden ${shown ? 'is-in' : ''}`} aria-labelledby="home-heading">
            <style>{css}</style>
            <div className="hx-grain pointer-events-none absolute inset-0 -z-10 [mask-image:radial-gradient(ellipse_at_30%_40%,#000,transparent_75%)]" aria-hidden="true" />
            <div className="pointer-events-none absolute -right-48 top-10 -z-10 h-[36rem] w-[36rem] rounded-full blur-[140px]" style={{ background: `${O}22` }} aria-hidden="true" />
            {/* Orange swooshes */}
            <svg className="pointer-events-none absolute inset-0 -z-10 h-full w-full" viewBox="0 0 1600 900" preserveAspectRatio="none" aria-hidden="true">
                <defs>
                    <linearGradient id="hx-sw" x1="0" x2="1" y1="0" y2="1"><stop offset="0" stopColor={O} /><stop offset="1" stopColor="#B83200" /></linearGradient>
                    <radialGradient id="hx-glow" cx="1" cy="0" r="1"><stop offset="0" stopColor={O} stopOpacity=".55" /><stop offset=".5" stopColor={O} stopOpacity=".08" /><stop offset="1" stopColor={O} stopOpacity="0" /></radialGradient>
                </defs>
                <path d="M1600 0 L1600 130 C 1520 60, 1460 30, 1380 0Z" fill="url(#hx-sw)" />
                <path d="M0 790 C 180 760, 360 800, 520 900 L0 900Z" fill="url(#hx-sw)" />
                <path d="M1600 720 C 1570 820, 1480 880, 1340 900 L1600 900Z" fill="url(#hx-sw)" opacity=".9" />
                <path d="M0 840 C 240 800, 420 850, 640 900" stroke={O} strokeOpacity=".5" strokeWidth="2" fill="none" />
            </svg>
            <div className="pointer-events-none absolute top-[24%] right-[3%] -z-10 hidden h-20 w-20 lg:block" style={{ backgroundImage: 'radial-gradient(#ffffff55 1.5px, transparent 1.5px)', backgroundSize: '14px 14px' }} />
            <div className="pointer-events-none absolute bottom-[22%] right-[2%] -z-10 hidden h-24 w-24 lg:block" style={{ backgroundImage: 'radial-gradient(#ffffff40 1.5px, transparent 1.5px)', backgroundSize: '14px 14px' }} />

            <div className="mx-auto grid w-full max-w-7xl items-center gap-10 px-4 pt-12 pb-10 sm:px-6 sm:pt-20 lg:min-h-[calc(100dvh-12rem)] lg:grid-cols-[minmax(0,1fr)_minmax(0,1.08fr)] lg:gap-8 lg:px-12 lg:pt-28 lg:pb-16">
                {/* Copy */}
                <div className="relative z-10">

                    <h1 id="home-heading" className="relative mt-3 font-display text-[34px] font-extrabold leading-[1] tracking-[-0.02em] [word-spacing:.12em] text-white sm:mt-7 sm:text-[58px] xl:text-[72px]">
                        <span className="hx-in block" style={{ '--d': '.12s' }}>Earn Higher</span>
                        <span className="hx-in block" style={{ '--d': '.2s' }}>Rankings with</span>
                        <span className="hx-in block" style={{ '--d': '.28s' }}>Backlinks from</span>
                                                <span className="hx-in relative inline-block" style={{ '--d': '.36s' }}>
                            <span style={{ color: O }}>Trusted Websites</span>
                            <svg className="pointer-events-none absolute -bottom-3 left-[38%] h-4 w-[62%]" viewBox="0 0 300 16" preserveAspectRatio="none" fill="none" aria-hidden="true">
                                <path className="hx-line" d="M4 10C80 3 200 2 296 8" stroke={O} strokeWidth="4" strokeLinecap="round" />
                            </svg>
                        </span>
                        <span aria-hidden="true" className="absolute -top-4 left-[64%] hidden sm:block">
                            <svg viewBox="0 0 60 60" className="h-14 w-14" fill="none"><path d="M14 8 8 26M30 22l20-14M30 40h22" stroke={O} strokeWidth="5" strokeLinecap="round" /></svg>
                        </span>
                    </h1>

                    <p className="hx-in mt-8 max-w-xl text-[17px] leading-8 text-white/70" style={{ '--d': '.55s' }}>Pick from {publishers} checked publisher websites and grow your search visibility, visitors and sales with text links, contextual links, guest posts and niche edits. Every one is verified before you get your report.</p>

                    <div className="hx-in mt-7 flex flex-col gap-3.5 sm:mt-9 sm:flex-row sm:flex-wrap sm:gap-5" style={{ '--d': '.68s' }}>
                        <A href={dashboardHref} className="hx-btn hx-btn-main w-full justify-center sm:w-auto">Start Building Links <Arrow /></A>
                        <A href="/publishers" className="hx-btn hx-btn-line w-full justify-center sm:w-auto">See the publisher list <Arrow /></A>
                    </div>
                </div>

                {/* Collage */}
                <div className="relative mx-auto aspect-[1/0.9] w-full max-w-[720px] lg:-mr-6" aria-hidden="true">
                    {/* Orange swoosh behind the main photo */}
                    <svg className="pointer-events-none absolute inset-0 h-full w-full" viewBox="0 0 100 90" fill="none">
                        <path className="hx-line" d="M20 30 C 6 46, 8 70, 30 80 C 48 88, 70 86, 84 74" stroke={O} strokeWidth="1.4" strokeLinecap="round" />
                        <path className="hx-dots" d="M48 6 C 58 2, 66 8, 68 18" stroke={O} strokeWidth=".6" strokeLinecap="round" />
                    </svg>

                    {/* Main photo: tilted rounded frame */}
                    <Layer depth={8} className="z-20 left-[14%] top-[16%] w-[66%]">
                        <div className="hx-pop" style={{ '--r': '-5deg', '--d': '.25s' }}>
                            <div className="overflow-hidden rounded-[28px] border-[7px] border-white shadow-[0_40px_70px_-25px_rgba(0,0,0,.9)]">
                                <div className="relative">
                                    <img src="/images/hero/hero-typing-laptop.jpg" alt="" className="aspect-[1/0.9] w-full object-cover object-[45%_55%] [filter:contrast(1.06)_saturate(1.08)]" fetchPriority="high" />
                                    <div className="pointer-events-none absolute inset-0 bg-[linear-gradient(160deg,rgba(255,81,10,0.18)_0%,transparent_40%,transparent_65%,rgba(23,27,32,0.55)_100%)]" aria-hidden="true" />
                                </div>
                            </div>
                        </div>
                    </Layer>

                    {/* Browser card: Trusted Websites */}
                    <Layer depth={22} className="z-30 left-[2%] top-[0%] w-[38%]">
                        <div className="hx-pop" style={{ '--r': '-8deg', '--d': '.45s' }}>
                            <div className="hx-float hx-hover relative rounded-xl bg-white p-1.5 pb-5 shadow-[0_24px_40px_-18px_rgba(0,0,0,.9)]">
                                <div className="flex items-center gap-1 px-1.5 py-1.5">
                                    <span className="h-2 w-2 rounded-full bg-[#FF5F57]" /><span className="h-2 w-2 rounded-full bg-[#FEBC2E]" /><span className="h-2 w-2 rounded-full bg-[#28C840]" />
                                    <span className="ml-1.5 flex h-3.5 flex-1 items-center gap-1 rounded-full bg-[#EEF0F2] px-1.5">
                                        <svg viewBox="0 0 24 24" className="h-2 w-2 shrink-0 text-[#22A85A]" fill="currentColor" aria-hidden="true"><path d="M7 10V7a5 5 0 0 1 10 0v3h1v11H6V10zm2 0h6V7a3 3 0 0 0-6 0z" /></svg>
                                        <span className="h-1 w-1/2 rounded-full bg-[#C9CED4]" />
                                    </span>
                                </div>
                                <span className="block overflow-hidden rounded-md ring-1 ring-[#EEF0F2]"><img src="/images/hero/hero-linksbee-publishers.jpg" alt="LinksBee publisher list of checked posting websites" className="aspect-[16/10] w-full origin-top-left scale-[1.55] object-cover object-left-top" /></span>
                                <span className="absolute -bottom-4 -left-1 flex items-center gap-2 whitespace-nowrap rounded-xl bg-white px-2.5 py-1.5 text-[11px] font-extrabold text-[#171B20] shadow-lg sm:-left-3 sm:px-3 sm:py-2 sm:text-[16px]">
                                    Trusted Websites
                                    <span className="grid h-5 w-5 place-items-center rounded-full bg-[#22A85A] text-[11px] text-white">✓</span>
                                </span>
                            </div>
                        </div>
                    </Layer>

                    {/* Sparkle */}
                    <Layer depth={30} className="z-30 right-[12%] top-[30%] w-[5%]">
                        <svg viewBox="0 0 24 24" className="hx-float-2 w-full"><path d="M12 0c1 7 5 11 12 12-7 1-11 5-12 12-1-7-5-11-12-12 7-1 11-5 12-12z" fill={O} /></svg>
                    </Layer>

                    {/* Right card: Real Traffic */}
                    <Layer depth={26} className="z-[25] right-0 top-[36%] w-[34%] sm:-right-[3%]">
                        <div className="hx-pop" style={{ '--r': '9deg', '--d': '.6s' }}>
                            <div className="hx-float hx-hover relative rounded-2xl bg-white p-2 shadow-[0_24px_40px_-18px_rgba(0,0,0,.9)]">
                                <span className="block overflow-hidden rounded-xl"><img src="/images/hero/hero-real-traffic.jpg?v=2" alt="Analytics chart showing rising website traffic" className="aspect-[1/1.05] w-full origin-[62%_34%] scale-[1.7] object-cover object-[60%_30%] contrast-[1.35] saturate-[1.4] brightness-[0.97]" /></span>
                                <span className="absolute -top-3 -right-1 flex items-center gap-1.5 whitespace-nowrap rounded-xl bg-white px-2.5 py-1 text-[11px] font-extrabold text-[#171B20] shadow-lg sm:-right-3 sm:px-3 sm:py-1.5 sm:text-[16px]">
                                    <svg viewBox="0 0 24 24" className="h-4 w-4" fill={O}><rect x="3" y="13" width="4" height="8" rx="1" /><rect x="10" y="8" width="4" height="13" rx="1" /><rect x="17" y="3" width="4" height="18" rx="1" /></svg>
                                    Real Traffic
                                </span>
                            </div>
                        </div>
                    </Layer>

                    {/* Checked publishers badge */}
                    <Layer depth={18} className="z-40 right-[4%] bottom-[2%] w-[58%] sm:w-[44%]">
                        <div className="hx-badge flex items-center">
                            <span className="relative z-10 grid aspect-square w-[34%] shrink-0 place-items-center rounded-full border-4 border-[#171B20] shadow-[0_12px_30px_-8px_rgba(255,81,10,.7)]" style={{ background: O }}>
                                <svg viewBox="0 0 24 24" className="h-1/2 w-1/2" fill="none" stroke="#fff" strokeWidth="2.2" strokeLinecap="round" strokeLinejoin="round"><path d="M12 3l8 3v6c0 5-3.5 8-8 9-4.5-1-8-4-8-9V6z" /><path d="M9 12l2 2 4-4" /></svg>
                            </span>
                            <span className="-ml-5 -rotate-6 rounded-xl bg-white py-2 pr-4 pl-7 text-[12px] leading-tight font-extrabold text-[#171B20] shadow-lg sm:text-[17px]">{publishers} Checked<br />Publishers</span>
                        </div>
                        <span className="mt-2 block text-right text-[11px] font-bold text-white/60 sm:text-[12px]">3–14 Days · Delivered</span>
                    </Layer>
                </div>
            </div>

        </section>
    );
}
