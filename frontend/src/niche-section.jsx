import { useState } from 'react';
import { A } from './chrome';


const P = { fill: 'none', stroke: 'currentColor', strokeWidth: 1.8, strokeLinecap: 'round', strokeLinejoin: 'round' };
const icons = {
  tech: <><rect x="4" y="4" width="16" height="16" rx="2" /><rect x="9" y="9" width="6" height="6" /><path d="M9 1v3M15 1v3M9 20v3M15 20v3M1 9h3M1 15h3M20 9h3M20 15h3" /></>,
  code: <><path d="M8 8l-4 4 4 4M16 8l4 4-4 4M13 6l-2 12" /></>,
  business: <><rect x="3" y="7" width="18" height="13" rx="2" /><path d="M9 7V5a2 2 0 012-2h2a2 2 0 012 2v2M3 13h18" /></>,
  finance: <><path d="M4 20V10M10 20V4M16 20v-7M22 20H2" /></>,
  health: <><path d="M12 21s-8-5-8-11a4.5 4.5 0 018-3 4.5 4.5 0 018 3c0 6-8 11-8 11z" /><path d="M8 12h2l1-2 2 4 1-2h2" /></>,
  education: <><path d="M2 9l10-5 10 5-10 5z" /><path d="M6 11v5c3 2 9 2 12 0v-5" /></>,
  travel: <><path d="M10 21l2-7-7-3 1-2 8 1 4-6a2 2 0 013 2l-3 7 2 7-2 1-4-6" /></>,
  fashion: <><path d="M8 3l4 3 4-3 5 4-3 4-2-1v11H8V10l-2 1-3-4z" /></>,
  lifestyle: <><circle cx="12" cy="12" r="4" /><path d="M12 2v2M12 20v2M2 12h2M20 12h2M5 5l1.5 1.5M17.5 17.5L19 19M5 19l1.5-1.5M17.5 6.5L19 5" /></>,
  realestate: <><path d="M3 11l9-7 9 7v9a1 1 0 01-1 1h-5v-6H9v6H4a1 1 0 01-1-1z" /></>,
  ecommerce: <><path d="M3 4h2l2.5 11h11L21 7H6.5" /><circle cx="9" cy="20" r="1.5" /><circle cx="18" cy="20" r="1.5" /></>,
  auto: <><path d="M3 16v-4l2-5h14l2 5v4z" /><circle cx="7.5" cy="16.5" r="2" /><circle cx="16.5" cy="16.5" r="2" /></>,
  sports: <><circle cx="12" cy="12" r="9" /><path d="M3 12h18M12 3c3 3 3 15 0 18M12 3c-3 3-3 15 0 18" /></>,
  food: <><path d="M6 3v8a2 2 0 002 2v8M10 3v8M6 7h4M17 21V3c-2 1-3 4-3 8h3" /></>,
  agri: <><path d="M12 21V10" /><path d="M12 10c0-4 3-7 8-7 0 5-3 8-8 7zM12 14c0-3-2-6-7-6 0 4 2 7 7 6z" /></>,
  vision: <><path d="M2 12s4-7 10-7 10 7 10 7-4 7-10 7S2 12 2 12z" /><circle cx="12" cy="12" r="3" /></>,
  voice: <><rect x="9" y="3" width="6" height="11" rx="3" /><path d="M5 11a7 7 0 0014 0M12 18v3M8 21h8" /></>,
  energy: <><circle cx="12" cy="12" r="4" /><path d="M12 2v2M12 20v2M2 12h2M20 12h2M5 5l1.5 1.5M17.5 17.5L19 19M5 19l1.5-1.5M17.5 6.5L19 5" /></>,
  default: <><circle cx="12" cy="12" r="9" /><path d="M12 3a14 14 0 010 18M12 3a14 14 0 000 18M3 12h18" /></>,
};
const rules = [
  [/agent|automat/i, 'tech'], [/analytic|intelligence|data engineering/i, 'finance'], [/mlops|infrastructure/i, 'tech'],
  [/software|devops|dev/i, 'code'], [/iot|industrial/i, 'tech'], [/cyber|security|compliance/i, 'business'],
  [/vision|visual/i, 'vision'], [/voice|conversational/i, 'voice'], [/energy|climate/i, 'energy'],
  [/marketing|commerce|shop/i, 'ecommerce'], [/financ|fintech|crypto|money/i, 'finance'],
  [/health|medical|fitness|wellness/i, 'health'], [/educat|edtech/i, 'education'],
];
const iconFor = (name) => (rules.find(([r]) => r.test(name)) || [, 'default'])[1];

const VISIBLE = 8;
const pad = (n) => String(n).padStart(2, '0');
const Ico = ({ name, className = 'h-6 w-6' }) => <svg viewBox="0 0 24 24" className={className} {...P}>{icons[iconFor(name)]}</svg>;

const css2 = `
.nx-tile{transition:transform .45s cubic-bezier(.2,.7,.2,1),box-shadow .45s}
.nx-tile:hover{transform:translateY(-3px);box-shadow:0 18px 36px -22px rgba(255,73,23,.5)}
.nx-tile .nx-arrow{transition:transform .4s cubic-bezier(.2,.7,.2,1),background .3s,color .3s}
.nx-tile:hover .nx-arrow{transform:rotate(-45deg);background:var(--color-brand);color:#fff}
.nx-tile .nx-big{transition:transform .8s cubic-bezier(.2,.7,.2,1)}
.nx-tile:hover .nx-big{transform:scale(1.12) rotate(-6deg)}
@keyframes nx-ring{to{transform:rotate(360deg)}}
.nx-ring{animation:nx-ring 30s linear infinite}
.nx-chip{transition:border-color .3s,background .3s,transform .3s}
.nx-chip:hover{border-color:var(--color-brand);background:#FFF7F4;transform:translateY(-2px)}
.nx-tile:hover .nx-ci{background:var(--color-brand);color:#fff}
@keyframes nx-in{from{opacity:0;transform:translateY(10px)}to{opacity:1;transform:none}}
.nx-new{animation:nx-in .45s cubic-bezier(.2,.7,.2,1) both}
@media (prefers-reduced-motion:reduce){.nx-ring,.nx-new{animation:none}.nx-tile,.nx-chip,.nx-tile *{transition:none}}
`;

export function NicheSection({ sectionClass, niches }) {
  const [open, setOpen] = useState(false);
  const [q, setQ] = useState('');
  const query = q.trim().toLowerCase();
  const list = query ? niches.filter((n) => n.name.toLowerCase().includes(query)) : open ? niches : niches.slice(0, VISIBLE);
  const more = niches.length - VISIBLE;

  return (
    <section className={`${sectionClass} bg-[#111111]`} aria-labelledby="home-niches-heading">
      <style>{css2}</style>
      <div className="relative mx-auto w-full max-w-7xl overflow-hidden rounded-3xl bg-white">
        <div className="pointer-events-none absolute -right-24 -top-24 h-72 w-72 rounded-full bg-brand/10 blur-3xl" />
        <div className="pointer-events-none absolute inset-x-0 top-0 h-56 opacity-50" style={{ backgroundImage: 'radial-gradient(#11111114 1px, transparent 1px)', backgroundSize: '20px 20px', maskImage: 'linear-gradient(to bottom, #000, transparent)' }} />

        {/* Header */}
        <div className="relative grid items-end gap-8 border-b border-[#E6E8EB] px-6 pt-10 pb-8 lg:grid-cols-[1.1fr_1fr] lg:px-12 lg:pt-14">
          <div>
            <p className="eyebrow inline-flex items-center gap-2 text-brand-dark">Niches</p>
            <h2 id="home-niches-heading" className="mt-4 max-w-xl text-4xl text-[#111111] lg:text-[44px]">Browse Publisher Websites by Niche</h2>
          </div>
          <div className="lg:justify-self-end lg:max-w-md">
            <p className="text-[15px] leading-7 text-[#4A5560]">Open a niche to see the publisher websites that accept guest posts, contextual links, niche edits and text links.</p>
            <label className="mt-5 flex items-center gap-3 rounded-2xl border-2 border-[#111111] bg-white py-1.5 pr-1.5 pl-4 shadow-[4px_4px_0_#111111] transition focus-within:border-brand focus-within:shadow-[4px_4px_0_var(--color-brand)]">
              <svg viewBox="0 0 24 24" className="h-5 w-5 shrink-0 text-[#8B939C]" {...P}><circle cx="11" cy="11" r="7" /><path d="M20 20l-4-4" /></svg>
              <input value={q} onChange={(e) => setQ(e.target.value)} placeholder="Find your niche…" aria-label="Search niches" className="min-w-0 flex-1 bg-transparent py-2 font-sans text-sm font-semibold text-[#111111] outline-none placeholder:text-[#8B939C]" />
              <span className="shrink-0 rounded-xl bg-[#111111] px-3 py-2 font-sans text-xs font-bold text-white">{query ? list.length : niches.length} niches</span>
            </label>
          </div>
        </div>

        {/* Grid */}
        <div className="relative px-6 py-8 lg:px-12 lg:py-10">
          {list.length === 0 ? (
            <p className="py-10 text-center text-sm text-[#4A5560]">No niche matches “{q}”. Try another keyword.</p>
          ) : (
            <div className="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-4">
              {list.map((n, i) => (
                <A key={n.slug} href={`/niches/${n.slug}`}
                  className={`nx-tile group relative flex items-center gap-4 overflow-hidden rounded-2xl border border-[#E6E8EB] bg-white p-4 text-[#111111] hover:border-brand focus-visible:outline-2 focus-visible:outline-brand ${i >= VISIBLE || query ? 'nx-new' : ''}`}
                  style={i >= VISIBLE || query ? { animationDelay: `${(query ? i : i - VISIBLE) * 40}ms` } : undefined}>
                  <span className="absolute inset-y-0 left-0 w-1 origin-bottom scale-y-0 bg-brand transition-transform duration-300 group-hover:scale-y-100" />
                  <span className="nx-ci grid h-11 w-11 shrink-0 place-items-center rounded-xl bg-[#F7F8FA] text-[#111111] transition"><Ico name={n.name} className="h-5 w-5" /></span>
                  <span className="min-w-0 flex-1">
                    <span className="block font-sans text-[11px] font-bold tracking-widest text-[#8B939C]">{pad(niches.indexOf(n) + 1)}</span>
                    <span className="block truncate font-sans text-[15px] font-bold">{n.name}</span>
                  </span>
                  <span className="nx-arrow grid h-8 w-8 shrink-0 place-items-center rounded-full border border-[#E6E8EB] text-sm text-[#8B939C]" aria-hidden="true">→</span>
                </A>
              ))}
            </div>
          )}

          {!query && more > 0 && (
            <div className="mt-8 flex items-center gap-4">
              <span className="h-px flex-1 bg-gradient-to-r from-transparent to-[#E6E8EB]" />
              <button type="button" onClick={() => setOpen((v) => !v)} aria-expanded={open}
                className="group inline-flex items-center gap-3 rounded-full bg-[#111111] py-1.5 pr-1.5 pl-6 font-sans text-sm font-bold text-white transition hover:bg-brand">
                {open ? 'Show less' : 'Show more niches'}
                <span className={`grid h-8 min-w-8 place-items-center rounded-full bg-white px-2 text-xs text-[#111111] transition ${open ? '' : ''}`}>{open ? '↑' : `+${more}`}</span>
              </button>
              <span className="h-px flex-1 bg-gradient-to-l from-transparent to-[#E6E8EB]" />
            </div>
          )}
        </div>
      </div>
    </section>
  );
}
