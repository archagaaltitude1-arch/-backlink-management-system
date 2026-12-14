import { useEffect, useRef, useState } from 'react';
import { A } from './chrome';

const steps = [
    ['Choose a website', 'Open the publisher list and compare the metrics stored on each listing.'],
    ['Set the placement', 'Add your target URL, anchor, and topic. Our team publishes the placement.'],
    ['Get the live URL', 'We send the verified page address once the link is published.'],
];

const icons = [
    <><circle cx="12" cy="12" r="9" /><path d="M3 12h18M12 3a14 14 0 010 18M12 3a14 14 0 000 18" /></>,
    <><path d="M10 14a4 4 0 005.7 0l3-3a4 4 0 00-5.7-5.7l-1 1" /><path d="M14 10a4 4 0 00-5.7 0l-3 3a4 4 0 005.7 5.7l1-1" /></>,
    <><path d="M12 3l8 3v6c0 5-3.5 8-8 9-4.5-1-8-4-8-9V6z" /><path d="M9 12l2 2 4-4" /></>,
];

const css = `
.gs-rv{opacity:0;transform:translateY(24px);transition:opacity .7s ease,transform .7s cubic-bezier(.2,.7,.2,1)}
.gs-on .gs-rv{opacity:1;transform:none}
@keyframes gs-draw{from{transform:scaleY(0)}to{transform:scaleY(1)}}
.gs-on .gs-line{animation:gs-draw 1.4s .4s cubic-bezier(.2,.7,.2,1) both}
.gs-line{transform-origin:top;transform:scaleY(0)}
@keyframes gs-spin{to{transform:rotate(360deg)}}
.gs-spin{animation:gs-spin 24s linear infinite}
@keyframes gs-float{0%,100%{transform:translateY(0)}50%{transform:translateY(-8px)}}
.gs-float{animation:gs-float 5s ease-in-out infinite}
.gs-step{transition:background .3s,border-color .3s,transform .3s}
.gs-step:hover{background:rgba(255,255,255,.06);border-color:rgba(255,73,23,.5);transform:translateX(4px)}
.gs-step:hover .gs-ico{background:var(--color-brand);color:#fff}
@media (prefers-reduced-motion:reduce){.gs-rv{opacity:1;transform:none;transition:none}.gs-line{transform:none;animation:none}.gs-spin,.gs-float{animation:none}}
`;

export function GetStarted({ sectionClass, startHref }) {
    const ref = useRef(null);
    const [on, setOn] = useState(false);
    const [step, setStep] = useState(0);
    const [hold, setHold] = useState(false);
    useEffect(() => {
        if (!on || hold) return undefined;
        const t = setTimeout(() => setStep((s) => (s + 1) % steps.length), 3200);
        return () => clearTimeout(t);
    }, [on, hold, step]);
    useEffect(() => {
        const io = new IntersectionObserver(([e]) => { if (e.isIntersecting) { setOn(true); io.disconnect(); } }, { threshold: 0.2 });
        if (ref.current) io.observe(ref.current);
        return () => io.disconnect();
    }, []);

    return (
        <section ref={ref} className={`${sectionClass} bg-[#111111] ${on ? 'gs-on' : ''}`}>
            <style>{css}</style>
            <div className="relative mx-auto grid w-full max-w-7xl overflow-hidden rounded-[32px] bg-white shadow-[0_40px_80px_-40px_rgba(17,17,17,0.35)] lg:grid-cols-[1.2fr_0.8fr]">
                {/* Copy side */}
                <div className="relative flex flex-col justify-center overflow-hidden px-6 py-14 sm:px-10 lg:px-14 lg:py-20">
                    <div className="pointer-events-none absolute inset-0 opacity-60" style={{ backgroundImage: 'radial-gradient(#11111114 1px, transparent 1px)', backgroundSize: '20px 20px', maskImage: 'radial-gradient(ellipse at top left, #000, transparent 70%)' }} />
                    <div className="pointer-events-none absolute -bottom-32 -left-20 h-80 w-80 rounded-full bg-brand/15 blur-3xl" />
                    <svg className="gs-spin pointer-events-none absolute -right-16 -top-16 h-56 w-56 text-brand/25" viewBox="0 0 100 100" fill="none" aria-hidden="true">
                        <circle cx="50" cy="50" r="46" stroke="currentColor" strokeDasharray="2 5" />
                        <circle cx="50" cy="50" r="32" stroke="currentColor" />
                    </svg>

                    <div className="relative">
                        <p className="gs-rv inline-flex items-center gap-2 rounded-full border border-brand/30 bg-brand/10 px-4 py-1.5 text-xs font-extrabold tracking-widest text-brand-dark uppercase">
                            <span className="relative flex h-2 w-2"><span className="absolute inset-0 rounded-full bg-brand motion-safe:animate-ping" /><span className="relative h-2 w-2 rounded-full bg-brand" /></span>
                            Get started
                        </p>
                        <h2 className="gs-rv mt-5 max-w-xl text-4xl font-extrabold leading-[1.08] text-[#111111] lg:text-[52px]" style={{ transitionDelay: '.1s' }}>
                            Ready to Order Your First{' '}
                            <span className="relative inline-block text-brand">
                                Backlink?
                                <svg className="absolute -bottom-2 left-0 w-full" viewBox="0 0 200 12" fill="none" preserveAspectRatio="none" aria-hidden="true"><path d="M2 9 C 50 2, 150 2, 198 8" stroke="currentColor" strokeWidth="3" strokeLinecap="round" /></svg>
                            </span>
                        </h2>
                        <p className="gs-rv mt-6 max-w-xl text-[17px] leading-7 text-[#4A5560]" style={{ transitionDelay: '.2s' }}>Choose a checked publisher website, set your target URL and anchor, and we send the live URL once the link is verified.</p>
                        <div className="gs-rv mt-9 flex flex-wrap items-center gap-3" style={{ transitionDelay: '.3s' }}>
                            <A href={startHref} className="group inline-flex items-center gap-3 rounded-full bg-[#111111] py-2 pr-2 pl-7 font-bold text-white shadow-[0_14px_30px_-12px_rgba(255,73,23,0.7)] transition hover:bg-brand">
                                Start Your Order
                                <span className="grid h-10 w-10 place-items-center rounded-full bg-brand text-white transition-transform duration-300 group-hover:-rotate-45 group-hover:bg-white group-hover:text-brand">→</span>
                            </A>
                            <A href="/publishers" className="inline-flex min-h-14 items-center rounded-full border-2 border-[#111111] px-7 font-bold text-[#111111] transition hover:border-brand hover:text-brand">See the publisher list</A>
                        </div>
                    </div>

                </div>

                {/* Steps side */}
                <div className="relative overflow-hidden bg-[#111111] px-6 py-14 text-white sm:px-10 lg:py-16"
                    onMouseEnter={() => setHold(true)} onMouseLeave={() => setHold(false)}>
                    <div className="pointer-events-none absolute -top-24 -right-24 h-72 w-72 rounded-full bg-brand/30 blur-[100px]" />
                    <div className="pointer-events-none absolute inset-0 opacity-[.06]" style={{ backgroundImage: 'linear-gradient(#fff 1px, transparent 1px), linear-gradient(90deg, #fff 1px, transparent 1px)', backgroundSize: '40px 40px' }} />
                    <span aria-hidden="true" className="pointer-events-none absolute -right-4 -bottom-10 font-sans text-[200px] leading-none font-black text-white/[.04]">{String(step + 1).padStart(2, '0')}</span>

                    <div className="relative">
                        <div className="gs-rv flex items-center justify-between">
                            <h3 className="text-lg font-extrabold">How an order starts</h3>
                            <span className="font-sans text-xs font-bold text-white/50 tabular-nums">{step + 1} / {steps.length}</span>
                        </div>

                        <div className="gs-rv mt-5 flex gap-1.5" aria-hidden="true">
                            {steps.map((_, i) => (
                                <span key={i} className="h-1 flex-1 overflow-hidden rounded-full bg-white/10">
                                    <span className={`block h-full rounded-full bg-brand transition-all duration-700 ${i <= step ? 'w-full' : 'w-0'}`} />
                                </span>
                            ))}
                        </div>

                        <ol className="mt-8">
                            {steps.map(([title, text], i) => {
                                const activeStep = i === step;
                                const done = i < step;
                                return (
                                    <li key={title} className="gs-rv relative flex gap-5 pb-8 last:pb-0" style={{ transitionDelay: `${0.3 + i * 0.15}s` }}>
                                        {i < steps.length - 1 && (
                                            <span className="absolute top-14 bottom-1 left-[27px] w-0.5 overflow-hidden rounded-full bg-white/10" aria-hidden="true">
                                                <span className={`block w-full bg-brand transition-all duration-700 ${i < step ? 'h-full' : 'h-0'}`} />
                                            </span>
                                        )}
                                        <button type="button" onClick={() => setStep(i)} aria-label={`Step ${i + 1}: ${title}`}
                                            className={`relative grid h-14 w-14 shrink-0 place-items-center rounded-2xl border-2 transition-all duration-500 focus-visible:outline-2 focus-visible:outline-brand ${activeStep ? 'scale-105 border-brand bg-brand text-white shadow-[0_0_0_6px_rgba(255,73,23,0.18),0_14px_30px_-8px_rgba(255,73,23,0.7)]' : done ? 'border-brand/60 bg-brand/10 text-brand' : 'border-white/15 bg-white/[.03] text-white/50 hover:border-white/40'}`}>
                                            {done ? (
                                                <svg viewBox="0 0 24 24" className="h-6 w-6" fill="none" stroke="currentColor" strokeWidth="2.5" strokeLinecap="round" strokeLinejoin="round"><path d="M5 12l5 5 9-10" /></svg>
                                            ) : (
                                                <svg viewBox="0 0 24 24" className="h-6 w-6" fill="none" stroke="currentColor" strokeWidth="1.8" strokeLinecap="round" strokeLinejoin="round">{icons[i]}</svg>
                                            )}
                                            {activeStep && <span className="absolute inset-0 rounded-2xl border-2 border-brand motion-safe:animate-ping" aria-hidden="true" />}
                                        </button>
                                        <div className={`min-w-0 pt-1 transition-all duration-500 ${activeStep ? '' : 'opacity-60'}`}>
                                            <span className={`font-sans text-[11px] font-bold tracking-[.2em] uppercase ${activeStep ? 'text-brand' : 'text-white/40'}`}>Step {String(i + 1).padStart(2, '0')}</span>
                                            <p className="mt-1 text-lg font-extrabold">{title}</p>
                                            <div className={`grid transition-all duration-500 ${activeStep ? 'mt-2 grid-rows-[1fr] opacity-100' : 'grid-rows-[0fr] opacity-0'}`}>
                                                <p className="overflow-hidden text-sm leading-6 text-[#D5DCE3]">{text}</p>
                                            </div>
                                        </div>
                                    </li>
                                );
                            })}
                        </ol>
                    </div>
                </div>
            </div>
        </section>
    );
}
