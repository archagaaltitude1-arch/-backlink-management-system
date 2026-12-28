import { useEffect, useState } from 'react';
import { A } from './chrome';

const KEY = 'linksbee-cookie-choice';

const css = `
@keyframes ck-in{from{opacity:0;transform:translate(-24px,24px) scale(.94)}to{opacity:1;transform:none}}
@keyframes ck-out{to{opacity:0;transform:translate(-24px,24px) scale(.94)}}
@keyframes ck-wobble{0%,100%{transform:rotate(0)}20%{transform:rotate(-12deg)}40%{transform:rotate(9deg)}60%{transform:rotate(-5deg)}80%{transform:rotate(3deg)}}
@keyframes ck-crumb{0%{opacity:0;transform:translate(0,0) scale(.4)}30%{opacity:1}100%{opacity:0;transform:translate(var(--x),var(--y)) scale(1)}}
@keyframes ck-ring{0%{transform:scale(1);opacity:.7}100%{transform:scale(1.45);opacity:0}}
@keyframes ck-border{to{--ck-a:360deg}}
@keyframes ck-shine{from{background-position:200% 0}to{background-position:-200% 0}}
@property --ck-a{syntax:'<angle>';inherits:false;initial-value:0deg}
.ck-card{animation:ck-in .6s cubic-bezier(.22,1,.36,1) .8s both}
.ck-card.ck-leave{animation:ck-out .35s ease-in forwards}
.ck-card::before{content:"";position:absolute;inset:0;border-radius:inherit;padding:1px;background:conic-gradient(from var(--ck-a),rgba(255,81,10,.95),rgba(255,255,255,.08) 30%,rgba(255,255,255,.08) 60%,rgba(255,138,92,.85) 80%,rgba(255,81,10,.95));-webkit-mask:linear-gradient(#000 0 0) content-box,linear-gradient(#000 0 0);-webkit-mask-composite:xor;mask-composite:exclude;animation:ck-border 6s linear infinite;pointer-events:none}
.ck-cookie{animation:ck-wobble 2.4s ease-in-out 1.6s infinite;transform-origin:50% 60%}
.ck-crumb{animation:ck-crumb 2.4s ease-out 1.6s infinite}
.ck-ring{animation:ck-ring 2.4s ease-out 1.6s infinite}
.ck-title{background:linear-gradient(90deg,#fff 0%,#fff 40%,#FF8A5C 50%,#fff 60%,#fff 100%);background-size:200% 100%;-webkit-background-clip:text;background-clip:text;color:transparent;animation:ck-shine 4s linear 1.4s infinite}
@media (prefers-reduced-motion:reduce){.ck-card,.ck-card.ck-leave,.ck-cookie,.ck-crumb,.ck-ring,.ck-title,.ck-card::before{animation:none}.ck-title{color:#fff}}
`;

/** Cookie notice: bottom-left card. Accept or Cancel is remembered in localStorage. */
export function CookieBanner() {
    const [show, setShow] = useState(false);
    const [leaving, setLeaving] = useState(false);

    useEffect(() => {
        try {
            if (!window.localStorage.getItem(KEY)) setShow(true);
        } catch {
            setShow(true);
        }
    }, []);

    function choose(value) {
        try {
            window.localStorage.setItem(KEY, value);
        } catch {
            /* storage blocked: just hide for this visit */
        }
        setLeaving(true);
        window.setTimeout(() => setShow(false), 350);
    }

    if (!show) return null;

    return (
        <div role="dialog" aria-live="polite" aria-labelledby="ck-title" aria-describedby="ck-text" className={`ck-card fixed right-3 bottom-[max(0.75rem,env(safe-area-inset-bottom))] left-3 z-[60] w-auto max-w-[370px] overflow-hidden rounded-3xl bg-[#171B20]/95 p-4 text-white shadow-[0_30px_70px_-20px_rgba(0,0,0,.8),0_0_40px_-12px_rgba(255,81,10,.55)] backdrop-blur-xl sm:right-auto sm:bottom-6 sm:left-6 sm:w-[calc(100vw-3rem)] sm:p-5 ${leaving ? 'ck-leave' : ''}`}>
            <style>{css}</style>
            <div className="pointer-events-none absolute -top-16 -right-16 h-40 w-40 rounded-full bg-brand/25 blur-3xl" aria-hidden="true" />
            <div className="pointer-events-none absolute -bottom-20 -left-10 h-40 w-40 rounded-full bg-brand/10 blur-3xl" aria-hidden="true" />
            <div className="pointer-events-none absolute inset-0 [mask-image:radial-gradient(ellipse_at_top_right,#000_0%,transparent_60%)]" style={{ backgroundImage: "url(\"data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='28' height='48' viewBox='0 0 28 48'%3E%3Cpath d='M14 0l14 8v16l-14 8L0 24V8z M14 32l14 8v16 M14 32L0 40v16' fill='none' stroke='%23FF510A' stroke-opacity='.25' stroke-width='1'/%3E%3C/svg%3E\")", backgroundSize: '28px 48px' }} aria-hidden="true" />
            <div className="pointer-events-none absolute inset-x-6 top-0 h-px bg-gradient-to-r from-transparent via-brand to-transparent" aria-hidden="true" />

            <button type="button" onClick={() => choose('dismissed')} aria-label="Cancel and close cookie notice" className="absolute top-3 right-3 z-10 grid h-8 w-8 place-items-center rounded-full border border-white/15 bg-white/5 text-white/70 transition hover:rotate-90 hover:border-brand hover:bg-brand hover:text-white focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand motion-reduce:hover:rotate-0">
                <svg viewBox="0 0 24 24" className="h-4 w-4" fill="none" stroke="currentColor" strokeWidth="2.2" strokeLinecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6 6 18" /></svg>
            </button>

            <div className="relative flex items-start gap-4">
                <span className="relative grid h-14 w-14 shrink-0 place-items-center" aria-hidden="true">
                    <span className="ck-ring absolute inset-0 rounded-2xl border-2 border-brand" />
                    <span className="relative grid h-14 w-14 place-items-center rounded-2xl bg-gradient-to-br from-brand to-[#FF8A5C] shadow-[0_12px_28px_-10px_rgba(255,81,10,.9)] ring-1 ring-white/25">
                        <svg viewBox="0 0 48 48" className="ck-cookie h-9 w-9">
                            <path d="M24 5a19 19 0 1 0 19 19 7 7 0 0 1-8-7 7 7 0 0 1-7-8 6 6 0 0 1-4-4Z" fill="#FFE2C7" />
                            <path d="M24 5a19 19 0 1 0 19 19 7 7 0 0 1-8-7 7 7 0 0 1-7-8 6 6 0 0 1-4-4Z" fill="none" stroke="#7A3510" strokeWidth="2" />
                            <circle cx="16" cy="20" r="2.6" fill="#7A3510" /><circle cx="22" cy="32" r="2.2" fill="#7A3510" /><circle cx="31" cy="27" r="2.4" fill="#7A3510" /><circle cx="14" cy="30" r="1.6" fill="#7A3510" /><circle cx="26" cy="15" r="1.4" fill="#7A3510" />
                        </svg>
                    </span>
                    <span className="ck-crumb absolute top-1 right-1 h-1.5 w-1.5 rounded-full bg-[#FFE2C7]" style={{ '--x': '10px', '--y': '-12px' }} />
                    <span className="ck-crumb absolute top-2 right-0 h-1 w-1 rounded-full bg-[#FFE2C7]" style={{ '--x': '14px', '--y': '-4px', animationDelay: '1.75s' }} />
                </span>
                <div className="min-w-0 pr-6">
                    <p id="ck-title" className="text-[17px] font-extrabold"><span className="ck-title">We use cookies</span> <span aria-hidden="true">🍪</span></p>
                    <p id="ck-text" className="mt-1.5 text-[13.5px] leading-6 text-white/65">
                        LinksBee uses cookies to keep you signed in, remember your cart and improve your experience. Read our <A href="/privacy-policy" className="font-semibold text-brand underline-offset-2 hover:underline">Privacy Policy</A>.
                    </p>
                </div>
            </div>

            <div className="relative mt-5 grid grid-cols-2 gap-2.5">
                <button type="button" onClick={() => choose('dismissed')} className="inline-flex min-h-11 items-center justify-center rounded-full border border-white/20 bg-white/[0.03] text-[14px] font-bold text-white transition hover:border-brand hover:text-brand focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand">
                    Cancel
                </button>
                <button type="button" onClick={() => choose('accepted')} className="group relative inline-flex min-h-11 items-center justify-center gap-2 overflow-hidden rounded-full bg-gradient-to-r from-brand to-[#FF8A5C] text-[14px] font-extrabold text-white shadow-[0_10px_26px_-10px_rgba(255,81,10,.95)] transition hover:-translate-y-0.5 hover:shadow-[0_14px_32px_-10px_rgba(255,81,10,1)] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-white motion-reduce:hover:translate-y-0">
                    <span className="pointer-events-none absolute -top-1/2 -left-1/3 h-[200%] w-1/4 rotate-12 bg-white/40 blur-md transition-all duration-700 group-hover:left-[120%]" aria-hidden="true" />
                    <span className="relative">Accept all</span>
                    <span className="relative transition group-hover:translate-x-0.5" aria-hidden="true">→</span>
                </button>
            </div>
        </div>
    );
}
