import { useState } from 'react';
import { A, money } from './chrome';
import { Flag, Sparkline, compact } from './marks';

function figure(value, places = 0) {
    const number = Number(value);

    if (!Number.isFinite(number)) {
        return '—';
    }

    return number.toLocaleString(undefined, { minimumFractionDigits: places, maximumFractionDigits: places });
}

export function PublishView({ page, send }) {
    const offer = page.data.offer || {};
    const groups = offer.order_types || {};
    const catalog = [...(groups.content_placement || []), ...(groups.link_insertion || [])];
    const types = ['write_and_publish', 'niche_edit', 'contextual_link', 'text_link']
        .map((key) => catalog.find((type) => type.key === key))
        .filter(Boolean);
    const highlightedTypes = ['Guest Post', 'Contextual Link', 'Text Link'];
    const topics = offer.content_topics || ['General'];
    const metrics = offer.metrics || {};
    const [choice, setChoice] = useState(types[0]?.key || 'write_and_publish');
    const [topic, setTopic] = useState(topics.includes('General') ? 'General' : (topics[0] || 'General'));
    const [quantity, setQuantity] = useState(1);
    const [panel, setPanel] = useState('description');
    const [pending, setPending] = useState(false);
    const [error, setError] = useState('');
    const selected = types.find((type) => type.key === choice) || types[0] || {};
    const titleService = selected.label || 'Guest Post';
    const highlightTitle = highlightedTypes.includes(titleService);
    const unit = Number.isFinite(Number(offer.price)) ? Number(offer.price) : null;
    const addonPrice = offer.writing_addon_price === null || offer.writing_addon_price === undefined || offer.writing_addon_price === '' || !Number.isFinite(Number(offer.writing_addon_price))
        ? null
        : Number(offer.writing_addon_price);
    const addon = Boolean(selected.addon);
    const extra = addon && addonPrice !== null ? addonPrice * quantity : 0;
    const line = unit === null ? null : unit * quantity;
    const subtotal = line === null ? null : line + extra;

    async function add(event) {
        event.preventDefault();
        setPending(true);
        setError('');
        const result = await send('/cart', 'POST', {
            domain: offer.domain,
            site: offer.key,
            website_id: offer.website_id,
            product_key: selected.product_key,
            order_type: selected.key,
            order_label: selected.label,
            content_topic: topic,
            project: 'Default',
            quantity,
        });
        setPending(false);
        const message = Object.values(result?.errors || {}).flat()[0];

        if (message) {
            setError(message);
        }
    }

    return (
        <section className="relative isolate overflow-hidden bg-gradient-to-b from-[#FFF6F1] via-[#F7F8FA] to-[#EEF4FB] px-4 py-8 text-navy sm:px-6">
            <span className="pointer-events-none absolute inset-0 -z-10 opacity-60 [mask-image:linear-gradient(180deg,#000_0%,transparent_45%)]" style={{ backgroundImage: "url(\"data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='28' height='48' viewBox='0 0 28 48'%3E%3Cpath d='M14 0l14 8v16l-14 8L0 24V8z M14 32l14 8v16 M14 32L0 40v16' fill='none' stroke='%23FF510A' stroke-opacity='.12' stroke-width='1'/%3E%3C/svg%3E\")", backgroundSize: '28px 48px' }} aria-hidden="true" />
            <span className="pointer-events-none absolute -top-40 -left-32 -z-10 h-[420px] w-[420px] rounded-full bg-brand/10 blur-3xl" aria-hidden="true" />
            <span className="pointer-events-none absolute top-1/3 -right-40 -z-10 h-[460px] w-[460px] rounded-full bg-[#3D7BC4]/10 blur-3xl" aria-hidden="true" />
            <span className="pointer-events-none absolute bottom-0 left-1/4 -z-10 h-[360px] w-[360px] rounded-full bg-[#16A36A]/[0.07] blur-3xl" aria-hidden="true" />
            <div className="mx-auto w-full">
                {offer.demo ? <p className="mt-3 inline-flex items-center gap-2 rounded-full border border-[#F1E3DD] bg-gradient-to-r from-[#FFF4EF] to-white px-3.5 py-1.5 text-xs font-extrabold tracking-wide text-brand-dark uppercase shadow-[0_6px_16px_-10px_rgba(255,73,23,0.5)]"><svg viewBox="0 0 24 24" className="h-3.5 w-3.5" fill="none" stroke="currentColor" strokeWidth="2.2" strokeLinecap="round" aria-hidden="true"><circle cx="12" cy="12" r="9" /><path d="M12 8h.01M11 12h1v4h1" /></svg>Sample data for preview</p> : null}

                <div className="mt-4 grid gap-4 lg:grid-cols-2">
                    <div className="space-y-4">
                        <Facts offer={offer} />
                        <Countries rows={offer.top_countries || []} others={offer.others_percent} />
                    </div>
                    <div className="space-y-4">
                        <header className="relative overflow-hidden rounded-3xl bg-gradient-to-br from-[#14181D] via-[#1B2129] to-[#2A1A14] p-6 text-white shadow-[0_30px_60px_-30px_rgba(17,17,17,0.7)] ring-1 ring-white/10 sm:p-7">
                            <span className="pointer-events-none absolute inset-0 opacity-60 [mask-image:radial-gradient(ellipse_at_top_right,#000_0%,transparent_60%)]" style={{ backgroundImage: "url(\"data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='28' height='48' viewBox='0 0 28 48'%3E%3Cpath d='M14 0l14 8v16l-14 8L0 24V8z M14 32l14 8v16 M14 32L0 40v16' fill='none' stroke='%23FF510A' stroke-opacity='.3' stroke-width='1'/%3E%3C/svg%3E\")", backgroundSize: '28px 48px' }} aria-hidden="true" />
                            <span className="pointer-events-none absolute -top-24 -right-20 h-64 w-64 rounded-full bg-brand/30 blur-3xl" aria-hidden="true" />
                            <span className="pointer-events-none absolute -bottom-24 -left-16 h-56 w-56 rounded-full bg-[#3D7BC4]/20 blur-3xl" aria-hidden="true" />
                            <span className="absolute inset-x-0 top-0 h-1 bg-gradient-to-r from-brand via-[#FF8A5C] to-brand" aria-hidden="true" />
                            <h1 className="relative text-3xl leading-tight font-extrabold tracking-tight text-white sm:text-[34px]">Publish a {highlightTitle ? <mark className="rounded-lg bg-gradient-to-r from-brand to-[#FF7A45] px-2 py-0.5 text-white shadow-[0_8px_20px_-8px_rgba(255,73,23,0.8)]">{titleService}</mark> : titleService} on <span className="bg-gradient-to-r from-white to-[#FFC2A8] bg-clip-text text-transparent">{offer.display_name}</span></h1>
                            <div className="relative mt-4 flex flex-wrap items-center gap-2">
                                {offer.premium ? <span className="inline-flex min-h-8 items-center rounded-full bg-gradient-to-r from-brand to-[#FF7A45] px-3 text-sm font-bold text-white shadow-[0_6px_14px_-6px_rgba(255,73,23,0.7)]">Premium publisher</span> : null}
                                <span className="inline-flex min-h-8 items-center rounded-full border border-white/15 bg-white/10 px-3 text-sm font-bold text-white/90 backdrop-blur-sm">Site ID: {offer.site_id}</span>
                            </div>
                            <p className="relative mt-5 border-t border-white/10 pt-5 font-sans text-[44px] leading-none font-extrabold tracking-tight text-white">{offer.price_label || '—'}</p>
                        </header>
                        <Metrics metrics={metrics} trends={offer.trends || {}} domain={offer.domain} />
                        <dl className="grid grid-cols-2 gap-2 sm:grid-cols-4">
                            {[['Links allowed', offer.backlinks_allowed], ['Link validity', offer.link_validity], ['Link type', offer.link_type], ['Article length', offer.article_length]].map(([label, value]) => (
                                <div key={label} className="group rounded-2xl border border-[#DCE8F5] bg-gradient-to-b from-white to-[#EEF5FC] px-3 py-3.5 text-center shadow-[0_8px_20px_-14px_rgba(61,123,196,0.5)] transition-all duration-300 hover:-translate-y-0.5 hover:border-[#3D7BC4]/50 hover:shadow-[0_14px_26px_-14px_rgba(61,123,196,0.6)] motion-reduce:transition-none"><dt className="text-xs font-bold tracking-wide text-[#4A5560] uppercase">{label}</dt><dd className="mt-1.5 font-extrabold text-navy">{value ?? '—'}</dd></div>
                            ))}
                        </dl>
                        <section className="relative overflow-hidden rounded-2xl border border-[#DCE8F5] bg-gradient-to-br from-[#F4F9FE] to-[#E7F0FA] p-5" aria-labelledby="rules-title">
                            <span className="absolute inset-y-0 left-0 w-1 bg-gradient-to-b from-[#3D7BC4] to-[#1D4E89]" aria-hidden="true" />
                            <h2 id="rules-title" className="text-lg font-extrabold">Publishing rules</h2>
                            <ul className="mt-3 space-y-2 text-sm">{(offer.rules || []).map((rule) => (
                                <li key={rule} className="flex gap-2.5">
                                    <span className="mt-0.5 grid h-5 w-5 shrink-0 place-items-center rounded-full bg-[#3D7BC4] text-white" aria-hidden="true">
                                        <svg viewBox="0 0 24 24" className="h-3 w-3" fill="none" stroke="currentColor" strokeWidth="3" strokeLinecap="round" strokeLinejoin="round"><path d="M5 12l5 5L20 7" /></svg>
                                    </span>
                                    <span className="leading-5">{rule}</span>
                                </li>
                            ))}</ul>
                        </section>
                        <form className="rounded-3xl border border-[#E3E5E8] bg-white p-5 shadow-[0_24px_50px_-30px_rgba(17,17,17,0.35)]" onSubmit={add}>
                            <fieldset>
                                <legend className="font-bold">Order type *</legend>
                                <div className="mt-2 space-y-2">
                                    {types.map((type) => {
                                        const on = choice === type.key;

                                        return (
                                            <label key={type.key} className={`flex cursor-pointer items-start gap-3 rounded-2xl border-2 p-4 transition-all duration-200 motion-reduce:transition-none ${on ? 'border-brand bg-gradient-to-br from-[#FFF4EF] to-[#FFE8DF] shadow-[0_12px_26px_-16px_rgba(255,73,23,0.6)]' : 'border-[#E6E8EB] bg-white hover:-translate-y-0.5 hover:border-brand/40 hover:shadow-[0_10px_22px_-16px_rgba(21,32,41,0.4)]'}`}>
                                                <input className="mt-1 size-4 accent-brand" type="radio" name="order_choice" checked={on} onChange={() => setChoice(type.key)} />
                                                <span>
                                                    <span className="block font-extrabold">{type.label}</span>
                                                    <span className="mt-0.5 block text-sm text-[#4A5560]">{type.help}</span>
                                                </span>
                                            </label>
                                        );
                                    })}
                                </div>
                            </fieldset>
                            <fieldset className="mt-4">
                                <legend className="font-bold">Your article topic *</legend>
                                <div className="mt-2 flex flex-wrap gap-2">
                                    {topics.slice(0, 6).map((item) => (
                                        <label key={item} className={`inline-flex min-h-11 cursor-pointer items-center rounded-full border px-4 text-sm font-bold transition-all duration-200 ${topic === item ? 'border-transparent bg-gradient-to-r from-brand to-[#FF7A45] text-white shadow-[0_8px_18px_-8px_rgba(255,73,23,0.65)]' : 'border-[#E3E5E8] hover:-translate-y-0.5 hover:border-brand hover:text-brand-dark'}`}>
                                            <input className="sr-only" type="radio" name="topic_choice" checked={topic === item} onChange={() => setTopic(item)} />{item}
                                        </label>
                                    ))}
                                </div>
                                {topics.length > 6 ? (
                                    <details className="mt-2">
                                        <summary className="cursor-pointer font-bold text-brand-dark">More topics</summary>
                                        <div className="mt-2 flex flex-wrap gap-2">
                                            {topics.slice(6).map((item) => (
                                                <label key={item} className={`inline-flex min-h-11 cursor-pointer items-center rounded-full border px-4 text-sm font-bold transition-all duration-200 ${topic === item ? 'border-transparent bg-gradient-to-r from-brand to-[#FF7A45] text-white shadow-[0_8px_18px_-8px_rgba(255,73,23,0.65)]' : 'border-[#E3E5E8] hover:-translate-y-0.5 hover:border-brand hover:text-brand-dark'}`}>
                                                    <input className="sr-only" type="radio" name="topic_choice" checked={topic === item} onChange={() => setTopic(item)} />{item}
                                                </label>
                                            ))}
                                        </div>
                                    </details>
                                ) : null}
                            </fieldset>
                            <div className="mt-4 flex items-center justify-between gap-3">
                                <span id="qty-label" className="font-bold">Quantity</span>
                                <div className="flex items-center gap-1">
                                    <button type="button" className="grid h-11 w-11 place-items-center rounded-xl border border-[#E3E5E8] text-lg transition-all duration-200 hover:border-brand hover:bg-brand hover:text-white active:scale-95" aria-label="Decrease quantity" onClick={() => setQuantity((value) => Math.max(1, value - 1))}>−</button>
                                    <input className="h-11 w-16 rounded-xl border border-[#E3E5E8] text-center font-extrabold focus:border-brand focus:shadow-[0_0_0_4px_rgba(255,73,23,0.12)] focus:outline-none" type="number" min="1" max="10" aria-labelledby="qty-label" value={quantity} onChange={(event) => setQuantity(Math.min(10, Math.max(1, Number(event.target.value) || 1)))} />
                                    <button type="button" className="grid h-11 w-11 place-items-center rounded-xl border border-[#E3E5E8] text-lg transition-all duration-200 hover:border-brand hover:bg-brand hover:text-white active:scale-95" aria-label="Increase quantity" onClick={() => setQuantity((value) => Math.min(10, value + 1))}>+</button>
                                </div>
                            </div>
                            <div className="mt-4 space-y-2 rounded-2xl border border-[#F1E3DD] bg-gradient-to-br from-[#FFFAF8] to-[#FFF1EC] p-4 text-sm">
                                <p className="flex justify-between gap-3"><span>{quantity}× Publish on {offer.display_name} – {offer.link_type} link</span><span>{line === null ? '—' : money(line)}</span></p>
                                <p className="flex justify-between gap-3"><span>Order type – {selected.label}</span><span>{addon && addonPrice !== null ? `+ ${money(extra)}` : '—'}</span></p>
                                <p className="flex justify-between gap-3"><span>Article topic – {topic}</span><span>—</span></p>
                                <p className="flex items-center justify-between border-t border-[#F1E3DD] pt-3 text-base font-bold"><span>Subtotal</span><strong key={subtotal} className="price-live text-2xl text-brand-dark">{subtotal === null ? '—' : money(subtotal)}</strong></p>
                            </div>
                            <p className="mt-3 rounded-xl bg-[#F2F2F2] p-3 text-sm text-[#4A5560]">After checkout you'll add the topic, anchor text, and target URL on the requirements page. Our team writes and publishes the placement.</p>
                            {error ? <p className="mt-3 text-sm font-bold text-brand-dark" role="alert">{error}</p> : null}
                            <button className="btn-primary mt-3 w-full transition-all duration-200 hover:-translate-y-0.5 hover:shadow-[0_14px_28px_-12px_rgba(255,73,23,0.7)] active:translate-y-0" type="submit" disabled={pending}>{pending ? 'Adding…' : 'Add to cart'}</button>
                            <ul className="mt-5 grid gap-2.5 text-sm">
                                <li className="rounded-xl border-l-[3px] border-brand bg-[#F7F8FA] px-3.5 py-2.5"><strong className="block">Estimated delivery</strong>{offer.tat_days ?? '—'} days to publication</li>
                                <li className="rounded-xl border-l-[3px] border-[#16A36A] bg-[#F7F8FA] px-3.5 py-2.5"><strong className="block">Pay only for verified links</strong>Reserved credits are released if a placement fails.</li>
                                <li className="rounded-xl border-l-[3px] border-[#3D7BC4] bg-[#F7F8FA] px-3.5 py-2.5"><strong className="block">Questions?</strong><A href="/contact" className="font-bold text-brand-dark hover:underline">Contact us</A></li>
                            </ul>
                        </form>
                    </div>
                </div>

                <div className="mt-8 rounded-[20px] border border-white/10 bg-[#111111] p-5 text-white">
                    <div className="flex gap-1 border-b border-white/10" role="tablist">
                        <button type="button" role="tab" className={`min-h-12 px-4 font-extrabold ${panel === 'description' ? 'border-b-[3px] border-brand text-white' : 'text-white/60'}`} aria-selected={panel === 'description'} onClick={() => setPanel('description')}>Description</button>
                        <button type="button" role="tab" className={`min-h-12 px-4 font-extrabold ${panel === 'reviews' ? 'border-b-[3px] border-brand text-white' : 'text-white/60'}`} aria-selected={panel === 'reviews'} onClick={() => setPanel('reviews')}>Reviews ({offer.reviews?.count || 0})</button>
                    </div>
                    {panel === 'description' ? <Description offer={offer} /> : <Reviews reviews={offer.reviews || {}} />}
                </div>

                {(offer.similar || []).length > 0 ? (
                    <section className="relative mt-8 overflow-hidden rounded-3xl border border-[#F1E3DD] bg-gradient-to-br from-[#FFF7F3] via-white to-[#EEF5FC] p-5 shadow-[0_24px_50px_-32px_rgba(21,32,41,0.45)] sm:p-7">
                        <span className="pointer-events-none absolute inset-0 opacity-50 [mask-image:radial-gradient(ellipse_at_top_left,#000_0%,transparent_55%)]" style={{ backgroundImage: "url(\"data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='28' height='48' viewBox='0 0 28 48'%3E%3Cpath d='M14 0l14 8v16l-14 8L0 24V8z M14 32l14 8v16 M14 32L0 40v16' fill='none' stroke='%23FF510A' stroke-opacity='.22' stroke-width='1'/%3E%3C/svg%3E\")", backgroundSize: '28px 48px' }} aria-hidden="true" />
                        <span className="pointer-events-none absolute -top-20 -left-16 h-56 w-56 rounded-full bg-brand/10 blur-3xl" aria-hidden="true" />
                        <span className="pointer-events-none absolute -right-20 -bottom-24 h-64 w-64 rounded-full bg-[#3D7BC4]/15 blur-3xl" aria-hidden="true" />
                        <h2 className="relative text-2xl font-extrabold">Similar publishers</h2>
                        <div className="relative mt-4 flex gap-3 overflow-x-auto pt-1 pb-2">
                            {offer.similar.map((item) => (
                                <A key={item.domain || item.key} href={`/publish/${encodeURIComponent(item.key || item.domain)}`} className="group relative w-64 shrink-0 overflow-hidden rounded-2xl border border-[#E3E5E8] bg-white p-4 transition-all duration-300 hover:-translate-y-1 hover:border-brand/50 hover:shadow-[0_18px_34px_-18px_rgba(255,73,23,0.45)] motion-reduce:transition-none">
                                    <span className="absolute inset-x-0 top-0 h-1 origin-left scale-x-0 bg-gradient-to-r from-brand to-[#FF8A5C] transition-transform duration-300 group-hover:scale-x-100" aria-hidden="true" />
                                    <p className="font-extrabold">{item.display_name || item.domain}</p>
                                    <p className="mt-2 text-xl font-extrabold">{item.price_label || (item.price == null ? '—' : money(item.price))}</p>
                                    <span className="mt-3 inline-flex min-h-11 items-center gap-1 rounded-xl bg-brand-dark px-3 text-sm font-extrabold text-white transition-colors group-hover:bg-brand">View <span className="transition-transform duration-200 group-hover:translate-x-0.5" aria-hidden="true">→</span></span>
                                </A>
                            ))}
                        </div>
                    </section>
                ) : null}
            </div>
        </section>
    );
}

function Facts({ offer }) {
    const facts = [
        [offer.primary_category || '—', 'Primary category', '#FF4917', 'M4 6h16M4 12h10M4 18h7'],
        [offer.language || '—', 'Language', '#3D7BC4', 'M12 3a9 9 0 1 0 0 18 9 9 0 0 0 0-18Zm-9 9h18M12 3c2.5 2.7 2.5 15.3 0 18M12 3c-2.5 2.7-2.5 15.3 0 18'],
        [offer.foreign_language_accepted === true ? 'Accepted' : offer.foreign_language_accepted === false ? 'Not accepted' : '—', 'Foreign-language anchors', '#16A36A', 'M10 14a4 4 0 0 0 5.7 0l3-3a4 4 0 0 0-5.7-5.7l-1 1M14 10a4 4 0 0 0-5.7 0l-3 3a4 4 0 0 0 5.7 5.7l1-1'],
        [offer.google_news === true ? 'Included' : offer.google_news === false ? 'Not included' : '—', 'Google News', '#8B5CF6', 'M5 4h11v16H6a1 1 0 0 1-1-1V4Zm11 4h3v11a1 1 0 0 1-1 1h-2M8 8h5M8 12h5M8 16h3'],
    ];

    return (
        <section className="grid grid-cols-2 gap-3" aria-label="Publisher facts">
            {facts.map(([value, label, color, path]) => (
                <article key={label} className="group relative overflow-hidden rounded-2xl border border-[#E9ECEF] bg-white p-4 text-center shadow-[0_12px_28px_-20px_rgba(21,32,41,0.45)] transition-all duration-300 hover:-translate-y-1 hover:shadow-[0_20px_36px_-20px_rgba(21,32,41,0.5)] motion-reduce:transition-none">
                    <span className="absolute inset-x-0 top-0 h-1" style={{ background: `linear-gradient(90deg, ${color}, ${color}55)` }} aria-hidden="true" />
                    <span className="pointer-events-none absolute -top-10 -right-10 h-24 w-24 rounded-full opacity-0 blur-2xl transition-opacity duration-300 group-hover:opacity-100" style={{ backgroundColor: `${color}22` }} aria-hidden="true" />
                    <span className="mx-auto mb-2.5 grid h-10 w-10 place-items-center rounded-xl transition-transform duration-300 group-hover:scale-110" style={{ backgroundColor: `${color}14`, color }} aria-hidden="true">
                        <svg viewBox="0 0 24 24" className="h-5 w-5" fill="none" stroke="currentColor" strokeWidth="1.9" strokeLinecap="round" strokeLinejoin="round"><path d={path} /></svg>
                    </span>
                    <p className="relative font-extrabold text-navy">{value}</p>
                    <p className="relative mt-1 text-xs font-bold tracking-wide text-[#4A5560] uppercase">{label}</p>
                </article>
            ))}
        </section>
    );
}

function Metrics({ metrics, trends, domain }) {
    const boxes = [
        ['Authority', '#3D7BC4', '#1D4E89', 'text-[#1D4E89]', 'M12 3l7 3v5c0 4.5-3 8.3-7 10-4-1.7-7-5.5-7-10V6l7-3Z', [
            ['DA', metrics.da, 'flat', '#3D7BC4'],
            ['PA', metrics.pa],
        ]],
        ['Trust', '#16A36A', '#0F766E', 'text-[#0F766E]', 'M5 12l4 4L19 6', [
            ['TF', metrics.tf],
            ['CF', metrics.cf],
        ]],
        ['Strength', '#FF4917', '#C0340D', 'text-brand-dark', 'M4 17l5-5 4 4 7-8M14 8h6v6', [
            ['DR', metrics.dr, trends.dr, '#FF4917'],
            ['Traffic', metrics.traffic, trends.traffic, '#FF4917'],
            ['Keywords', metrics.keywords],
        ]],
        ['Link profile', '#17663A', '#0E4426', 'text-[#17663A]', 'M10 14a4 4 0 0 0 5.7 0l3-3a4 4 0 0 0-5.7-5.7l-1 1M14 10a4 4 0 0 0-5.7 0l-3 3a4 4 0 0 0 5.7 5.7l1-1', [
            ['Backlinks', metrics.backlinks],
            ['Ref. domains', metrics.referring_domains],
            ['Spam', metrics.spam, null, null, true],
        ]],
    ];

    return (
        <section className="grid gap-3" aria-label="Website metrics">
            {boxes.map(([name, color, deep, valueClass, icon, stats]) => (
                <article key={name} className="group flex overflow-hidden rounded-2xl border border-[#E9ECEF] bg-white shadow-[0_14px_30px_-22px_rgba(21,32,41,0.45)] transition-all duration-300 hover:-translate-y-0.5 hover:shadow-[0_20px_38px_-22px_rgba(21,32,41,0.55)] motion-reduce:transition-none">
                    <div className="relative flex w-28 shrink-0 flex-col items-center justify-center gap-2 overflow-hidden px-3 py-4 text-center text-sm font-extrabold text-white" style={{ background: `linear-gradient(150deg, ${color}, ${deep})` }}>
                        <span className="pointer-events-none absolute -top-6 -right-6 h-16 w-16 rounded-full bg-white/15 blur-xl" aria-hidden="true" />
                        <span className="relative grid h-9 w-9 place-items-center rounded-xl bg-white/15 ring-1 ring-white/25 transition-transform duration-300 group-hover:scale-110" aria-hidden="true">
                            <svg viewBox="0 0 24 24" className="h-[18px] w-[18px]" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round"><path d={icon} /></svg>
                        </span>
                        <span className="relative leading-tight">{name}</span>
                    </div>
                    <div className="flex min-w-0 flex-1 flex-wrap items-center gap-4 p-4" style={{ background: `linear-gradient(90deg, ${color}0D, transparent 60%)` }}>
                        <div className={`grid min-w-0 items-center gap-3 ${name === 'Trust' ? 'grid-cols-2' : stats.length > 2 ? 'flex-1 grid-cols-2 sm:grid-cols-3' : 'flex-1 grid-cols-2'}`}>
                            {stats.map(([label, value, series, color, percent]) => (
                                <div key={label} className="min-w-0 rounded-xl border border-[#EEF0F3] bg-white/90 px-3 py-2.5 transition-colors duration-200 hover:border-[#D5DCE3]">
                                    <p className="text-[11px] font-bold tracking-[0.08em] text-[#6B7680] uppercase">{label}</p>
                                    <p className={`mt-0.5 text-2xl leading-tight font-extrabold tabular-nums ${percent && Number(value) >= 30 ? 'text-[#A3221F]' : valueClass}`}>{percent && Number.isFinite(Number(value)) ? `${figure(value)}%` : figure(value)}</p>
                                    {series === 'flat' ? <Sparkline flat value={value} color={color} showValue={false} label={`${label} trend, flat preview`} /> : null}
                                    {Array.isArray(series) && series.length >= 2 ? <Sparkline points={series} seed={`${domain}-${label}`} color={color} showValue={false} label={`${label} over 12 months`} /> : null}
                                </div>
                            ))}
                        </div>
                        {name === 'Trust' ? <TrustGraph tf={metrics.tf} cf={metrics.cf} /> : null}
                    </div>
                </article>
            ))}
        </section>
    );
}

function TrustGraph({ tf, cf }) {
    const bars = [
        ['TF', tf, '#16A36A'],
        ['CF', cf, '#0F766E'],
    ];

    return (
        <div className="flex h-[92px] items-end gap-3 rounded-xl border border-[#D7E8DE] bg-gradient-to-b from-white to-[#F0FAF4] px-3 pt-2 pb-1.5" role="img" aria-label={`Trust Flow ${figure(tf)} and Citation Flow ${figure(cf)}, scored out of 100`}>
            {bars.map(([label, value, color]) => {
                const score = Number.isFinite(Number(value)) ? Math.min(100, Math.max(0, Number(value))) : 0;

                return (
                    <div key={label} className="flex h-full w-12 flex-col items-center justify-end gap-1">
                        <span className="flex h-14 w-full items-end overflow-hidden rounded-md bg-[#DDF3E6]">
                            <span className="block w-full rounded-t-md transition-[height] duration-700 ease-out" style={{ height: `${Math.max(score, 4)}%`, background: `linear-gradient(180deg, ${color}AA, ${color})` }} />
                        </span>
                        <span className="text-[11px] font-extrabold text-[#0F766E]">{label}</span>
                    </div>
                );
            })}
        </div>
    );
}

function Countries({ rows, others }) {
    if (!rows.length) {
        return null;
    }

    return (
        <section className="relative overflow-hidden rounded-3xl border border-[#E9ECEF] bg-gradient-to-br from-white via-white to-[#EEF5FC] p-5 shadow-[0_20px_44px_-28px_rgba(21,32,41,0.45)]">
            <span className="pointer-events-none absolute -right-16 -bottom-16 h-48 w-48 rounded-full bg-[#3D7BC4]/10 blur-3xl" aria-hidden="true" />
            <div className="relative flex items-center gap-2.5">
                <span className="grid h-9 w-9 place-items-center rounded-xl bg-gradient-to-br from-[#3D7BC4] to-[#1D4E89] text-white shadow-[0_8px_16px_-8px_rgba(29,78,137,0.7)]" aria-hidden="true">
                    <svg viewBox="0 0 24 24" className="h-[18px] w-[18px]" fill="none" stroke="currentColor" strokeWidth="1.9" strokeLinecap="round"><circle cx="12" cy="12" r="9" /><path d="M3 12h18M12 3c2.5 2.7 2.5 15.3 0 18M12 3c-2.5 2.7-2.5 15.3 0 18" /></svg>
                </span>
                <h2 className="text-lg font-extrabold">Top countries</h2>
            </div>
            <ol className="relative mt-4 space-y-2">
                {rows.map((row, index) => (
                    <li key={row.code} className={`rounded-xl px-3 py-2.5 transition-colors duration-200 ${index === 0 ? 'border border-[#F1E3DD] bg-[#FFF6F2]' : 'hover:bg-white/80'}`}>
                        <div className="flex items-center justify-between gap-3 text-sm font-bold">
                            <span className="inline-flex items-center gap-2.5">
                                <span className={`grid h-6 w-6 place-items-center rounded-full text-[11px] font-extrabold ${index === 0 ? 'bg-brand text-white' : 'bg-[#E7F0FA] text-[#1D4E89]'}`}>{index + 1}</span>
                                <Flag code={row.code} /><span>{row.name}</span>
                            </span>
                            <span className={`tabular-nums ${index === 0 ? 'text-brand-dark' : 'text-navy'}`}>{row.label || `${Number(row.percent).toFixed(2)}%`}</span>
                        </div>
                        <div className="mt-2 h-2 overflow-hidden rounded-full bg-[#E3E8EE]"><span className={`block h-full rounded-full transition-[width] duration-700 ease-out ${index === 0 ? 'bg-gradient-to-r from-brand to-[#FF8A5C]' : 'bg-gradient-to-r from-[#3D7BC4] to-[#7FB0E6]'}`} style={{ width: `${Math.min(100, Number(row.percent) || 0)}%` }} /></div>
                    </li>
                ))}
            </ol>
            {others ? <p className="relative mt-4 border-t border-[#E3E8EE] pt-3 text-center text-xs font-bold text-[#4A5560]">Other countries {Number(others).toFixed(2)}%</p> : null}
        </section>
    );
}

function Description({ offer }) {
    return (
        <div className="mt-4 space-y-4">
            <p className="rounded-xl border-l-[3px] border-brand bg-white/5 p-4 leading-7 text-white">{offer.lead}</p>
            <div className="flex flex-wrap gap-2">
                {(offer.categories || []).map((category) => (
                    <A key={category} href={`/niches/${category.toLowerCase().replace(/&/g, '').replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, '')}`} className="inline-flex min-h-9 items-center rounded-full bg-brand/15 px-3 text-sm font-extrabold text-[#FF8A5C]">{category}</A>
                ))}
            </div>
            <p className="text-sm text-white/60">Organic keywords: {compact(offer.metrics?.keywords) || '—'}</p>
        </div>
    );
}

function Reviews({ reviews }) {
    const items = reviews.items || reviews.list || [];

    if (!items.length) {
        return <p className="mt-4 rounded-2xl border border-dashed border-white/15 p-6 text-center text-white/60">No reviews yet.</p>;
    }

    return (
        <ul className="mt-4 space-y-3">
            {items.map((review) => (
                <li key={`${review.name}-${review.created_at || review.body}`} className="rounded-2xl border border-white/10 p-4">
                    <p className="font-bold">{review.name || 'Customer'} <span className="text-brand">{'★'.repeat(Number(review.rating) || 0)}</span></p>
                    <p className="mt-2 text-sm text-white/60">{review.body || review.comment}</p>
                </li>
            ))}
        </ul>
    );
}
