import { useEffect, useState } from 'react';
import { A } from './chrome';

const css = `
.fq-item{transition:border-color .3s,box-shadow .3s,background .3s}
.fq-item[data-open=true]{border-color:transparent;background:#171B20;box-shadow:0 30px 60px -30px rgba(23,27,32,.75),0 0 0 1px rgba(255,81,10,.35)}
.fq-item[data-open=true] .fq-q{color:#fff}
.fq-item[data-open=true] .fq-a{color:rgba(255,255,255,.72)}
.fq-item[data-open=true] .fq-rel{color:#fff}
.fq-item[data-open=true] .fq-chip{border-color:rgba(255,255,255,.18);color:#fff}
.fq-item[data-open=true] .fq-num{background:var(--color-brand);color:#fff;border-color:transparent;box-shadow:0 8px 20px -8px rgba(255,81,10,.9)}
.fq-item[data-open=true]::after{opacity:1}
.fq-item::after{content:"";position:absolute;right:-60px;top:-60px;width:180px;height:180px;border-radius:50%;background:radial-gradient(rgba(255,81,10,.28),transparent 70%);opacity:0;transition:opacity .4s;pointer-events:none}
.fq-item:hover{transform:translateY(-2px)}
.fq-num{transition:all .3s}
.fq-item:hover{border-color:rgba(255,73,23,.5)}
.fq-item{transition:border-color .3s,box-shadow .3s,background .35s,transform .3s}
.fq-body{display:grid;grid-template-rows:0fr;transition:grid-template-rows .4s cubic-bezier(.2,.7,.2,1)}
.fq-item[data-open=true] .fq-body{grid-template-rows:1fr}
.fq-icon{transition:transform .35s,background .3s,color .3s}
.fq-item[data-open=true] .fq-icon{transform:rotate(45deg);background:#fff;color:var(--color-brand)}
.fq-item{position:relative;overflow:hidden}
.fq-item::before{content:"";position:absolute;left:0;top:0;bottom:0;width:4px;background:linear-gradient(var(--color-brand),#FF8A5C);transform:scaleY(0);transform-origin:top;transition:transform .45s cubic-bezier(.2,.7,.2,1)}
.fq-item[data-open=true]::before{transform:scaleY(1)}
@keyframes fq-float{0%,100%{transform:translateY(0)}50%{transform:translateY(-8px)}}
.fq-float{animation:fq-float 5s ease-in-out infinite}
.fq-float-2{animation:fq-float 6s ease-in-out 1s infinite}
@keyframes fq-dash{to{stroke-dashoffset:-20}}
.fq-dash{stroke-dasharray:4 5;animation:fq-dash 1.6s linear infinite}
@media (prefers-reduced-motion:reduce){.fq-item:hover{transform:none}.fq-num,.fq-item,.fq-body,.fq-icon,.fq-item::before{transition:none}.fq-float,.fq-float-2,.fq-dash{animation:none}}
`;

/**
 * FAQ list. Every answer stays in the DOM (collapsed with CSS, never unmounted),
 * so the rendered HTML always contains the full text for crawlers.
 * asPage: the /faq page uses an <h1> title and <h2> questions; the home section uses <h2>/<h3>.
 */
export function FaqSection({ faqs = [], sectionClass = '', asPage = false, label = 'FAQ', title = 'Frequently Asked Questions', intro = null, footer = null, centered = false }) {
    const [open, setOpen] = useState(faqs[0]?.id ?? null);
    const Title = asPage ? 'h1' : 'h2';
    const Question = asPage ? 'h2' : 'h3';

    if (!faqs.length) return null;

    return (
        <section id="faq" className={`${sectionClass} relative overflow-hidden bg-[#F7F8FA]`} aria-labelledby="faq-heading">
            <style>{css}</style>
            <div className="pointer-events-none absolute -top-24 -left-24 h-72 w-72 rounded-full bg-brand/10 blur-3xl" aria-hidden="true" />
            <div className="pointer-events-none absolute -right-32 bottom-0 h-96 w-96 rounded-full bg-brand/10 blur-3xl" aria-hidden="true" />
            {/* honeycomb texture, fading toward the centre */}
            <div className="pointer-events-none absolute inset-0 [mask-image:radial-gradient(ellipse_at_top_right,#000_0%,transparent_55%)]" style={{ backgroundImage: "url(\"data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='28' height='48' viewBox='0 0 28 48'%3E%3Cpath d='M14 0l14 8v16l-14 8L0 24V8z M14 32l14 8v16 M14 32L0 40v16' fill='none' stroke='%23FF510A' stroke-opacity='.18' stroke-width='1'/%3E%3C/svg%3E\")", backgroundSize: '28px 48px' }} aria-hidden="true" />
            {centered ? (
                <div className="relative mx-auto mb-12 max-w-3xl text-center">
                    <p className="inline-flex items-center gap-2 rounded-full border border-[#E3E5E8] bg-white px-4 py-1.5 text-xs font-bold tracking-widest text-brand-dark uppercase shadow-sm">
                        <span className="h-2 w-2 rounded-full bg-brand" />{label}
                    </p>
                    <Title id="faq-heading" className="mt-4 text-4xl font-extrabold text-[#111111] lg:text-[44px] lg:leading-tight">{title}</Title>
                    {intro ? <p className="mx-auto mt-4 max-w-xl text-[16px] leading-7 text-[#4A5560]">{intro}</p> : null}
                </div>
            ) : null}
            <div className="relative mx-auto grid w-full max-w-7xl gap-10 lg:grid-cols-[0.8fr_1.2fr] lg:gap-16">
                <header className="lg:sticky lg:top-28 lg:self-start">
                    {/* Chat-bubble illustration */}
                    <div className="fq-art relative mb-10 h-[340px] w-full max-w-md" aria-hidden="true">
                        {/* real photo, tilted frame with orange offset */}
                        <div className="absolute inset-x-6 top-10 bottom-0 rotate-[-4deg] rounded-[30px] border border-white/40 bg-gradient-to-br from-brand/45 via-[#FF8A5C]/25 to-white/10 shadow-[0_20px_50px_-20px_rgba(255,81,10,.55),inset_0_1px_0_rgba(255,255,255,.5)] backdrop-blur-xl" />
                        <div className="absolute inset-x-6 top-10 bottom-0 overflow-hidden rounded-[28px] p-[5px] bg-gradient-to-br from-white/70 via-brand/40 to-[#FF8A5C]/60 shadow-[0_30px_60px_-30px_rgba(255,81,10,.65),inset_0_1px_0_rgba(255,255,255,.6)] backdrop-blur-md ring-1 ring-brand/30">
                            <img src="/images/hero/hero-businesswoman.jpg" alt="" className="h-full w-full rounded-[23px] object-cover" loading="lazy" />
                            <div className="absolute inset-[5px] rounded-[23px] bg-gradient-to-t from-[#FF510A]/45 via-[#171B20]/10 to-transparent" />
                            <span className="absolute bottom-4 left-4 inline-flex items-center gap-2 rounded-full border border-white/40 bg-white/25 px-3 py-1.5 text-xs font-bold text-white shadow backdrop-blur-md"><span className="h-2 w-2 rounded-full bg-[#22A85A]" />Support team online</span>
                        </div>
                        <div className="fq-float absolute top-0 left-0 z-10 flex items-center gap-3 rounded-2xl rounded-bl-sm bg-white px-4 py-3 shadow-[0_18px_40px_-22px_rgba(17,17,17,.5)] ring-1 ring-[#E3E5E8]">
                            <span className="grid h-9 w-9 place-items-center rounded-full bg-[#111111] font-display text-lg font-extrabold text-white">?</span>
                            <span className="space-y-1.5"><span className="block h-2 w-28 rounded-full bg-[#E3E5E8]" /><span className="block h-2 w-20 rounded-full bg-[#E3E5E8]" /></span>
                        </div>
                        <div className="fq-float-2 absolute right-0 bottom-16 z-10 flex items-center gap-3 rounded-2xl rounded-br-sm bg-brand px-4 py-3 text-white shadow-[0_18px_40px_-18px_rgba(255,81,10,.8)]">
                            <span className="space-y-1.5"><span className="block h-2 w-32 rounded-full bg-white/70" /><span className="block h-2 w-24 rounded-full bg-white/50" /></span>
                            <span className="grid h-9 w-9 place-items-center rounded-full bg-white text-brand"><svg viewBox="0 0 24 24" className="h-5 w-5" fill="none" stroke="currentColor" strokeWidth="2.6" strokeLinecap="round" strokeLinejoin="round"><path d="M5 12l5 5 9-10" /></svg></span>
                        </div>
                        <span className="absolute -top-6 right-2 font-display text-[110px] leading-none font-black text-brand/15 select-none">?</span>
                        <svg className="absolute top-[64px] left-[46%] z-10 h-10 w-16 text-white drop-shadow" viewBox="0 0 64 40" fill="none"><path className="fq-dash" d="M4 4c18 2 30 12 34 30m0 0-7-6m7 6 5-8" stroke="currentColor" strokeWidth="2.5" strokeLinecap="round" strokeLinejoin="round" /></svg>
                    </div>
                    {centered ? null : (<>
                    <p className="inline-flex items-center gap-2 rounded-full border border-[#E3E5E8] bg-white px-4 py-1.5 text-xs font-bold tracking-widest text-brand-dark uppercase shadow-sm">
                        <span className="h-2 w-2 rounded-full bg-brand" />{label}
                    </p>
                    <Title id="faq-heading" className="mt-4 text-4xl font-extrabold text-[#111111] lg:text-[44px] lg:leading-tight">{title}</Title>
                    {intro ? <p className="mt-4 max-w-md text-[16px] leading-7 text-[#4A5560]">{intro}</p> : null}
                    </>)}
                    {footer}
                </header>

                <div className="relative space-y-4 rounded-[28px] border border-white bg-white/50 p-3 shadow-[0_40px_80px_-50px_rgba(17,17,17,.35)] backdrop-blur-sm sm:p-4">
                    {faqs.map((faq, i) => {
                        const isOpen = open === faq.id;
                        return (
                            <article key={faq.id} id={faq.id} className="fq-item rounded-2xl border border-[#E3E5E8] bg-white shadow-[0_10px_30px_-24px_rgba(17,17,17,.35)]" data-open={isOpen}>
                                <Question className="m-0">
                                    <button type="button" aria-expanded={isOpen} aria-controls={`${faq.id}-answer`} onClick={() => setOpen(isOpen ? null : faq.id)}
                                        className="flex w-full items-center gap-4 px-5 py-5 text-left focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand sm:px-6">
                                        <span className="fq-num grid h-10 w-10 shrink-0 place-items-center rounded-xl border border-[#E3E5E8] bg-[#F7F8FA] text-sm font-extrabold text-[#4A5560] tabular-nums">{String(i + 1).padStart(2, '0')}</span>
                                        <span className="fq-q flex-1 text-[17px] font-extrabold text-[#111111] transition-colors">{faq.question}</span>
                                        <span className="fq-icon grid h-8 w-8 shrink-0 place-items-center rounded-full bg-[#F2F3F5] text-lg text-[#111111]" aria-hidden="true">+</span>
                                    </button>
                                </Question>
                                <div id={`${faq.id}-answer`} className="fq-body" role="region" aria-label={faq.question}>
                                    <div className="overflow-hidden">
                                        <div className="px-5 pb-6 pl-[4.75rem] sm:px-6 sm:pl-[5.25rem]">
                                            <p className="fq-a text-[15px] leading-7 text-[#4A5560]">{faq.answer}</p>
                                            {faq.links?.length ? (
                                                <p className="mt-3 flex flex-wrap items-center gap-2 text-sm">
                                                    <span className="fq-rel font-semibold text-[#111111]">Related services:</span>
                                                    {faq.links.map((link) => (
                                                        <A key={link.href} href={link.href} className="fq-chip rounded-full border border-[#E3E5E8] px-3 py-1 font-semibold text-brand-dark transition hover:border-brand hover:bg-brand hover:text-white">{link.label}</A>
                                                    ))}
                                                </p>
                                            ) : null}
                                        </div>
                                    </div>
                                </div>
                            </article>
                        );
                    })}
                </div>
            </div>
        </section>
    );
}

/** /faq page: sets its own title and description for the browser tab and in-app navigation. */
export function FaqPage({ page }) {
    const faqs = page?.data?.faqs || [];

    useEffect(() => {
        const prevTitle = document.title;
        document.title = 'LinksBee FAQ: Backlinks, Guest Posts & Link Building';
        let meta = document.querySelector('meta[name="description"]');
        const created = !meta;
        if (!meta) {
            meta = document.createElement('meta');
            meta.name = 'description';
            document.head.appendChild(meta);
        }
        const prevDesc = meta.content;
        meta.content = 'Answers about LinksBee, how backlinks support SEO, the difference between guest posts and contextual links, and how to order backlink placements.';
        return () => {
            document.title = prevTitle;
            if (created) meta.remove(); else meta.content = prevDesc;
        };
    }, []);

    return <FaqSection faqs={faqs} asPage sectionClass="w-full px-6 py-16 lg:px-12 lg:py-24" />;
}
