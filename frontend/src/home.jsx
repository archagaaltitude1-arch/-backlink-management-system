import { useState } from 'react';
import { WhySection } from './why-section';
import { HomeHero } from './home-hero';
import { TrustedMarquee } from './trusted-marquee';
import { AboutSection } from './about-section';
import { NicheSection } from './niche-section';
import { FaqSection } from './faq-section';
import { ServicesShowcase } from './services-showcase';
import { GetStarted } from './get-started';
import { A, money } from './chrome';
import { Flag, Sparkline, compact } from './marks';

function ReasonMark({ name }) {
    const paths = {
        shield: <><path d="M12 3 5 6v6c0 4.2 2.8 7.2 7 8.5 4.2-1.3 7-4.3 7-8.5V6Z" /><path d="m9 12 2 2 4-4" /></>,
        search: <><circle cx="11" cy="11" r="6.5" /><path d="m16 16 4 4" /></>,
        chart: <><path d="M4 19V5" /><path d="M4 19h16" /><path d="m8 15 3.5-4 2.5 2.5L19 8" /></>,
        layers: <><path d="m12 3 9 5-9 5L3 8Z" /><path d="m3 13 9 5 9-5" /></>,
        file: <><path d="M7 3h7l5 5v13H7Z" /><path d="M14 3v5h5" /><path d="M9 13h6M9 17h6" /></>,
        users: <><path d="M16 20v-1.5a3.5 3.5 0 0 0-3.5-3.5h-5A3.5 3.5 0 0 0 4 18.5V20" /><circle cx="10" cy="8" r="3" /><path d="M20 20v-1.5a3.2 3.2 0 0 0-2.4-3.1" /><path d="M16.5 5.2a3 3 0 0 1 0 5.6" /></>,
    };

    return (
        <svg viewBox="0 0 24 24" className="h-5 w-5" fill="none" stroke="currentColor" strokeWidth="1.75" strokeLinecap="round" strokeLinejoin="round" aria-hidden="true">
            {paths[name] || <circle cx="12" cy="12" r="8" />}
        </svg>
    );
}

// Every homepage section shares one frame: full width, same padding, one screen tall, content centred.
const sectionFrame = 'flex min-h-[calc(100dvh-4.5rem)] w-full items-center px-6 py-16 lg:px-12 lg:py-20';


const reasons = [
    ['shield', 'Safe, Relevant Placements', 'Your links appear on websites that match your niche and already attract real readers. We never use link farms or private blog networks.', 'Explore Our Services', '/services', 'Checked websites'],
    ['search', 'A Marketplace You Can Inspect', 'See DR, DA, PA, Trust Flow, monthly traffic, spam score and price for every website, then filter by niche to build your shortlist.', 'See the publisher list', '/publishers', 'Marketplace'],
    ['chart', 'Track Every Order', 'Watch each order move from submitted to published to verified, and receive the live URL and anchor details the moment it goes up.', null, null, 'Order updates'],
    ['layers', 'From One Link to Hundreds', 'Buy a single placement or prepaid credit packages. Credits are only reserved on submission and deducted once your link is verified.', 'See Packages', '/packages', 'Credits and packages'],
    ['file', 'Client-Ready Reports', 'Download white-label reports showing live URLs, anchors and metrics, ready to share with your own clients.', null, null, 'White-label reports'],
    ['users', 'Real SEO Team Support', 'Our specialists check content relevance, review every published page and help you choose the right link type for each target URL.', 'Contact Our Team', '/contact', 'SEO team'],
];

export function HomePage({ page }) {
    const data = page.data || {};
    const publishers = data.publisherCount == null ? 'Checked' : `${Number(data.publisherCount).toLocaleString()}+`;
    const startHref = page.shell?.auth ? '/marketplace' : '/register';
    const dashboardHref = '/customer/dashboard';
    const cards = data.serviceCards || [];
    const samples = data.samplePublishers || [];
    const niches = data.nicheTiles || [];

    return (
        <div>
            <HomeHero publishers={publishers} dashboardHref={dashboardHref} />
            <TrustedMarquee niches={niches} />
            <AboutSection publishers={publishers} />

            <ServicesShowcase cards={cards} servicesPublished={Boolean(data.servicesPublished)} sectionClass={sectionFrame} />
            <WhySection
                sectionClass={sectionFrame}
                reasons={reasons}
                renderIcon={(name) => <ReasonMark name={name} />}
            />

            <NicheSection sectionClass={sectionFrame} niches={niches} />
            <FaqSection faqs={data.faqs || []} sectionClass={sectionFrame} />
            <GetStarted sectionClass={sectionFrame} startHref={startHref} />

            <section className={`${sectionFrame} relative overflow-hidden bg-[#FBF8F4] text-center`}>
                <svg className="pointer-events-none absolute -top-10 -left-16 h-72 w-72 text-[#FFE3D6]" viewBox="0 0 200 200" aria-hidden="true"><path fill="currentColor" d="M44.6-58.4C57.4-49.7 66.8-35.3 71-19.2 75.2-3.1 74.2 14.7 66.4 28.6 58.6 42.5 44 52.5 28 59.7 12 66.9-5.4 71.3-21.7 67.4-38 63.5-53.2 51.3-62.5 35.7-71.8 20.1-75.2 1.1-70.4-15.2-65.6-31.5-52.6-45.1-38.1-53.6-23.6-62.1-7.6-65.5 7.1-64.1 21.8-62.7 31.8-67.1 44.6-58.4Z" transform="translate(100 100)" /></svg>
                <svg className="pointer-events-none absolute -right-20 -bottom-16 h-80 w-80 text-[#DCEBFF]" viewBox="0 0 200 200" aria-hidden="true"><path fill="currentColor" d="M39.5-48.3C51.2-37.6 60.6-24.7 64.3-9.6 68-.5 66 20.1 56.4 33.4 46.8 46.7 29.6 56.7 11 61.8-7.6 66.9-27.6 67.1-42.4 58.1-57.2 49.1-66.8 30.9-69.4 12.2-72 -6.5-67.6-25.7-56.4-37.1-45.2-48.5-27.2-52.1-10.9-56.6 5.4-61.1 27.8-59 39.5-48.3Z" transform="translate(100 100)" /></svg>
                <svg className="pointer-events-none absolute top-24 right-[8%] hidden h-24 w-24 text-[#C9C3F7] lg:block" viewBox="0 0 100 100" aria-hidden="true">{Array.from({ length: 25 }, (_, i) => <circle key={i} cx={10 + (i % 5) * 20} cy={10 + Math.floor(i / 5) * 20} r="3" fill="currentColor" />)}</svg>

                <div className="relative mx-auto w-full max-w-7xl">
                    <p className="inline-flex items-center gap-2 rounded-full bg-[#111111] px-4 py-1.5 text-sm font-bold tracking-widest text-white uppercase"><span className="h-2 w-2 rounded-full bg-brand" aria-hidden="true" />Do it yourself</p>
                    <h2 className="mt-4 text-3xl font-extrabold text-[#111111] lg:text-5xl">Prefer to Choose <span className="relative inline-block text-brand">Every Website<svg className="absolute -bottom-2 left-0 h-3 w-full text-[#FFC93C]" viewBox="0 0 200 12" preserveAspectRatio="none" aria-hidden="true"><path d="M2 9C50 2 150 2 198 8" fill="none" stroke="currentColor" strokeWidth="5" strokeLinecap="round" /></svg></span> Yourself?</h2>
                    <p className="mx-auto mt-5 max-w-3xl text-lg font-bold text-[#4A5560]">Shop contextual placements straight from our publisher marketplace. Filter by metrics, niche and price, see everything up front, and order in minutes.</p>
                    <div className="mt-12 grid auto-rows-fr gap-6 text-left md:grid-cols-2 lg:grid-cols-3">
                        {[
                            [`${publishers} Checked Publishers`, 'Each website is reviewed by our team for real traffic and genuine content before it\'s listed.', null, 'publishers', ['#FF6B3D', '#FFB347'], '#FFF1EA'],
                            ['Filter by Niche & Metrics', 'Narrow the list by DR, DA, PA, traffic, spam score, niche and price to match your campaign.', data.nicheCount, 'filter', ['#5B5BF0', '#8E7CFF'], '#EFEEFF'],
                            ['Clear SEO Metrics', 'Authority, traffic and spam data are shown on every listing and on each website\'s details page.', null, 'metrics', ['#14B88A', '#5EE0B5'], '#E6F8F1'],
                            ['No Hidden Networks', 'Every publisher is a real, named website. Check the full details before you buy.', null, 'network', ['#1E88E5', '#5CC8FF'], '#E8F4FF'],
                            ['You Stay in Control', 'Set your target URL and anchor text. Our team writes and publishes the placement.', null, 'control', ['#E5487A', '#FF8FB1'], '#FFEDF3'],
                            ['Delivery in 3–14 Days', 'Most placements are live within two weeks, with a verified report when done.', null, 'delivery', ['#F2A900', '#FFD45C'], '#FFF7E0'],
                        ].map(([title, text, count, art, colors, wash], index) => (
                            <article key={title} style={{ '--glow': `${colors[0]}55`, '--glow-strong': `${colors[0]}99` }} className="group relative flex h-full flex-col overflow-hidden rounded-[26px] bg-white/75 shadow-[0_18px_40px_-18px_rgba(17,17,17,0.25),inset_0_1px_0_rgba(255,255,255,0.9)] backdrop-blur-md transition duration-300 hover:-translate-y-1.5 hover:shadow-[0_0_0_4px_var(--glow),0_24px_50px_-14px_var(--glow-strong),inset_0_1px_0_rgba(255,255,255,0.9)] focus-within:shadow-[0_0_0_4px_var(--glow),0_24px_50px_-14px_var(--glow-strong)] motion-reduce:hover:translate-y-0">
                                <span
                                    className="pointer-events-none absolute inset-0 rounded-[26px] p-[2px] opacity-50 transition-opacity duration-300 group-hover:opacity-100 group-focus-within:opacity-100"
                                    style={{
                                        background: `linear-gradient(135deg, ${colors[0]}, rgba(255,255,255,0.95) 40%, rgba(255,255,255,0.4) 60%, ${colors[1]})`,
                                        WebkitMask: 'linear-gradient(#000 0 0) content-box, linear-gradient(#000 0 0)',
                                        WebkitMaskComposite: 'xor',
                                        mask: 'linear-gradient(#000 0 0) content-box exclude, linear-gradient(#000 0 0)',
                                    }}
                                    aria-hidden="true"
                                />
                                <span className="pointer-events-none absolute -top-1/2 -left-1/2 h-[200%] w-1/3 rotate-12 bg-gradient-to-r from-transparent via-white/60 to-transparent opacity-0 transition-all duration-700 group-hover:left-[120%] group-hover:opacity-100 motion-reduce:hidden" aria-hidden="true" />
                                <div className="relative flex flex-1 flex-col p-6">
                                    <span className="grid h-10 w-10 place-items-center rounded-xl text-[13px] font-extrabold text-[#111111] tabular-nums" style={{ backgroundColor: wash }} aria-hidden="true">{String(index + 1).padStart(2, '0')}</span>
                                    <h3 className="mt-4 text-[21px] leading-tight font-extrabold text-[#111111]">{title}</h3>
                                    <p className="mt-2 text-[15px] leading-6 text-[#4A5560]">{text}</p>
                                    <div className="mt-auto flex items-center justify-between gap-3 pt-5">
                                        <span className="h-1.5 w-12 rounded-full" style={{ background: `linear-gradient(90deg, ${colors[0]}, ${colors[1]})` }} aria-hidden="true" />
                                        {count != null ? <span className="rounded-full px-3 py-1 text-[12px] font-bold text-white" style={{ background: `linear-gradient(90deg, ${colors[0]}, ${colors[1]})` }}>{Number(count).toLocaleString()} active {Number(count) === 1 ? 'niche' : 'niches'}</span> : null}
                                    </div>
                                </div>
                            </article>
                        ))}
                    </div>
                    <div className="mt-10 overflow-hidden rounded-[20px] border border-[#E3E5E8] text-left shadow-lg" aria-hidden="true">
                        <div className="flex flex-wrap items-center gap-2 border-b border-[#E3E5E8] bg-[#F7F8F9] px-4 py-3 text-xs font-bold text-[#4A5560]">
                            <span className="h-2 w-2 rounded-full bg-[#FF5F57]" /><span className="h-2 w-2 rounded-full bg-[#FEBC2E]" /><span className="h-2 w-2 rounded-full bg-[#28C840]" />
                            {['All', 'DR', 'Traffic', 'Niche', 'Price'].map((chip) => <span key={chip} className="rounded-md bg-white px-2 py-1">{chip}</span>)}
                            <span className="ml-auto rounded-full bg-[#FFF1EC] px-2 py-0.5 text-[10px] font-extrabold tracking-wide text-brand-dark uppercase">Sample</span>
                        </div>
                        <div className="overflow-x-auto">
                            <table className="w-full min-w-[1100px] text-center text-[13px]">
                                <thead className="bg-navy text-xs text-white"><tr>{['Website URL', 'AS', 'DA', 'DR', 'Niche', 'Language', 'Ahrefs traffic', 'Ahrefs keywords', 'Countries', 'Semrush traffic', 'Price', 'Buy now'].map((heading) => <th key={heading} className="px-2 py-3">{heading}</th>)}</tr></thead>
                                <tbody>
                                    {samples.map((sample) => {
                                        const country = sample.top_countries?.[0];
                                        const code = String(country?.[0] || '');

                                        return (
                                            <tr key={sample.domain} className="border-t border-[#B7C0C8]">
                                                <td className="px-2 py-3 font-extrabold">{sample.domain}</td>
                                                <td className="font-extrabold">{sample.as}</td>
                                                <td className="font-extrabold">{sample.da}</td>
                                                <td className="font-extrabold">{sample.dr}</td>
                                                <td>{sample.niches?.[0] || 'Technology'}</td>
                                                <td>{sample.language}</td>
                                                <td><div className="flex justify-center"><Sparkline seed={`${sample.domain}-ahrefs`} color="#E98989" value={sample.traffic} /></div></td>
                                                <td className="font-extrabold">{compact(sample.keywords)}</td>
                                                <td>{country ? <span className="inline-flex items-center justify-center gap-1.5 font-bold"><Flag code={code.toUpperCase() === 'UK' ? 'gb' : code} />{Number(country[1] || 0).toFixed(1)}%</span> : null}</td>
                                                <td><div className="flex justify-center"><Sparkline seed={`${sample.domain}-semrush`} color="#7DCEA0" value={sample.semrush_traffic} /></div></td>
                                                <td className="font-extrabold">{money(sample.price)}</td>
                                                <td><A href={`/publish/${sample.domain}`} className="inline-flex min-h-9 items-center rounded-[10px] bg-brand-dark px-3 text-[11px] font-extrabold text-white uppercase">Publish</A></td>
                                            </tr>
                                        );
                                    })}
                                </tbody>
                            </table>
                        </div>
                    </div>
                    <ul className="mt-6 flex flex-wrap justify-center gap-2">
                        {['Verified Websites', 'Metrics Updated Regularly', 'White-Hat Only'].map((chip) => <li key={chip} className="inline-flex min-h-11 items-center rounded-full border border-navy px-4 text-sm font-bold">{chip}</li>)}
                    </ul>
                    <div className="mt-6"><A href="/publishers#all-publishers" className="btn-primary">See the publisher list</A></div>
                </div>
            </section>
        </div>
    );
}