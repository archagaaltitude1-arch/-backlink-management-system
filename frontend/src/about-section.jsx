import { useEffect, useRef, useState } from 'react';
import { A } from './chrome';

const css = `
.ab-reveal{opacity:0;transform:translateY(28px);transition:opacity .8s ease,transform .8s cubic-bezier(.2,.7,.2,1)}
.ab-on .ab-reveal{opacity:1;transform:none}
.ab-on .ab-d1{transition-delay:.1s}.ab-on .ab-d2{transition-delay:.2s}.ab-on .ab-d3{transition-delay:.3s}.ab-on .ab-d4{transition-delay:.4s}
@keyframes ab-float{0%,100%{transform:translateY(0) rotate(var(--r,0deg))}50%{transform:translateY(-10px) rotate(var(--r,0deg))}}
.ab-float{animation:ab-float 6s ease-in-out infinite}
@keyframes ab-spin{to{transform:rotate(360deg)}}
.ab-spin{animation:ab-spin 22s linear infinite}
@keyframes ab-dash{to{stroke-dashoffset:-40}}
.ab-dash{stroke-dasharray:6 8;animation:ab-dash 2.5s linear infinite}
.ab-card{transition:transform .4s cubic-bezier(.2,.7,.2,1),box-shadow .4s}
.ab-card:hover{transform:translateY(-6px);box-shadow:0 24px 50px -20px rgba(17,17,17,.35)}
.ab-photo img{transition:transform .9s cubic-bezier(.2,.7,.2,1)}
.ab-photo:hover img{transform:scale(1.06)}
@media (prefers-reduced-motion:reduce){.ab-reveal{opacity:1;transform:none;transition:none}.ab-float,.ab-spin,.ab-dash{animation:none}}
`;

const pillars = [
  { t: 'Guest Posts', d: 'Build visibility through relevant articles published on external websites.', i: 'shield' },
  { t: 'Contextual Links', d: 'Discover relevant backlink placements within existing content.', i: 'link' },
  { t: 'Text Links', d: 'Explore link placement opportunities that connect related web content.', i: 'chart' },
];

function Icon({ name }) {
  const p = { fill: 'none', stroke: 'currentColor', strokeWidth: 2, strokeLinecap: 'round', strokeLinejoin: 'round' };
  return (
    <svg viewBox="0 0 24 24" className="h-5 w-5" {...p}>
      {name === 'shield' && <><path d="M12 3l8 3v6c0 5-3.5 8-8 9-4.5-1-8-4-8-9V6z" /><path d="M9 12l2 2 4-4" /></>}
      {name === 'check' && <><circle cx="12" cy="12" r="9" /><path d="M8 12l3 3 5-6" /></>}
      {name === 'chart' && <><path d="M4 20V4M4 20h16" /><path d="M7 15l4-4 3 3 5-6" /></>}
      {name === 'link' && <><path d="M10 14a4 4 0 005.7 0l3-3a4 4 0 00-5.7-5.7l-1 1" /><path d="M14 10a4 4 0 00-5.7 0l-3 3a4 4 0 005.7 5.7l1-1" /></>}
    </svg>
  );
}

export function AboutSection({ publishers }) {
  const ref = useRef(null);
  const [on, setOn] = useState(false);
  useEffect(() => {
    const el = ref.current;
    if (!el) return;
    const io = new IntersectionObserver(([e]) => { if (e.isIntersecting) { setOn(true); io.disconnect(); } }, { threshold: 0.15 });
    io.observe(el);
    return () => io.disconnect();
  }, []);

  return (
    <section ref={ref} id="about" className={`relative overflow-hidden bg-[#F7F8FA] py-20 md:py-28 ${on ? 'ab-on' : ''}`}>
      <style>{css}</style>
      <div className="pointer-events-none absolute -left-32 top-10 h-80 w-80 rounded-full bg-brand/10 blur-3xl" />
      <div className="pointer-events-none absolute inset-0 opacity-[.35]" style={{ backgroundImage: 'radial-gradient(#11111122 1px, transparent 1px)', backgroundSize: '22px 22px', maskImage: 'linear-gradient(to bottom, transparent, #000 30%, #000 70%, transparent)' }} />

      <div className="relative mx-auto grid max-w-7xl items-center gap-14 px-5 md:px-8 lg:grid-cols-2 lg:gap-20">
        {/* Visual collage */}
        <div className="ab-reveal relative mx-auto h-[460px] w-full max-w-[520px] sm:h-[520px]">
          <svg className="absolute inset-0 h-full w-full" viewBox="0 0 520 520" fill="none">
            <path className="ab-dash" d="M120 140 C 260 60, 380 160, 400 300" stroke="var(--color-brand)" strokeWidth="2" />
            <path className="ab-dash" d="M140 400 C 240 460, 360 430, 420 360" stroke="#111111" strokeOpacity=".4" strokeWidth="2" />
          </svg>

          <div className="ab-photo absolute left-0 top-6 h-[300px] w-[62%] overflow-hidden rounded-[28px] border-4 border-white shadow-2xl sm:h-[340px]">
            <img src="/images/hero/hero-laptop-closeup.jpg" alt="Team working on link building campaigns" className="h-full w-full object-cover" loading="lazy" />
            <div className="absolute inset-0 bg-gradient-to-t from-[#111111]/60 to-transparent" />
            <span className="absolute bottom-4 left-4 rounded-full bg-white/90 px-3 py-1 text-xs font-semibold text-[#111111]">Our team at work</span>
          </div>

          <div className="ab-photo absolute bottom-4 right-0 h-[240px] w-[52%] overflow-hidden rounded-[28px] border-4 border-white shadow-2xl sm:h-[280px]">
            <img src="/images/hero/hero-person-senior.jpg" alt="Outreach specialist" className="h-full w-full object-cover" loading="lazy" />
          </div>

          <div className="ab-float absolute right-2 top-2 sm:right-6" style={{ '--r': '6deg' }}>
            <div className="relative grid h-28 w-28 place-items-center rounded-full bg-[#111111] text-white shadow-xl">
              <svg viewBox="0 0 100 100" className="ab-spin absolute inset-0 h-full w-full">
                <defs><path id="abc" d="M50 50 m-38 0 a38 38 0 1 1 76 0 a38 38 0 1 1 -76 0" /></defs>
                <text fontSize="9.5" letterSpacing="2.5" fill="#fff" fontWeight="700"><textPath href="#abc">REAL SITES ✦ REAL TRAFFIC ✦ REAL LINKS ✦</textPath></text>
              </svg>
              <span className="grid h-10 w-10 place-items-center rounded-full bg-brand"><Icon name="link" /></span>
            </div>
          </div>

          <div className="ab-float ab-card absolute bottom-24 left-2 rounded-2xl bg-white p-4 shadow-xl sm:left-6" style={{ '--r': '-4deg', animationDelay: '1.5s' }}>
            <p className="text-3xl font-black text-[#111111]">{publishers}<span className="text-brand">+</span></p>
            <p className="text-xs font-medium text-[#4A5560]">Vetted publishers</p>
          </div>

          <div className="ab-float absolute left-[46%] top-[46%] grid h-14 w-14 place-items-center rounded-2xl bg-brand text-white shadow-lg" style={{ '--r': '12deg', animationDelay: '.8s' }}>
            <Icon name="shield" />
          </div>
        </div>

        {/* Copy */}
        <div>
          <h2 className="ab-reveal ab-d1 text-5xl font-black leading-none tracking-tight text-[#111111] md:text-6xl">
            About <span className="relative inline-block text-brand">LinksBee
              <svg className="absolute -bottom-3 left-0 w-full" viewBox="0 0 200 12" fill="none" preserveAspectRatio="none"><path d="M2 9 C 50 2, 150 2, 198 8" stroke="currentColor" strokeWidth="4" strokeLinecap="round" /></svg>
            </span>
          </h2>
          <p className="ab-reveal ab-d1 mt-6 text-xl font-bold text-[#111111] md:text-2xl">Better Links. Stronger Digital Presence.</p>
          <p className="ab-reveal ab-d2 mt-6 max-w-xl text-base leading-relaxed text-[#4A5560] md:text-lg">
            LinksBee makes link building simpler. We connect businesses, website owners and SEO professionals with backlink placement opportunities through one convenient platform.
          </p>

          <p className="ab-reveal ab-d2 mt-8 text-xs font-bold uppercase tracking-widest text-[#8B939C]">What We Offer</p>
          <div className="mt-3 grid gap-3">
            {pillars.map((p, i) => (
              <div key={p.t} className={`ab-reveal ab-d${i + 2} ab-card group flex gap-4 rounded-2xl border border-[#111111]/5 bg-white p-4`}>
                <span className="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-[#111111] text-white transition-colors group-hover:bg-brand"><Icon name={p.i} /></span>
                <div>
                  <h3 className="font-bold text-[#111111]">{p.t}</h3>
                  <p className="mt-0.5 text-sm text-[#4A5560]">{p.d}</p>
                </div>
              </div>
            ))}
          </div>

          <div className="ab-reveal ab-d3 mt-5 grid gap-3 sm:grid-cols-2">
            <div className="rounded-2xl bg-[#111111] p-5 text-white">
              <p className="flex items-center gap-2 text-sm font-bold"><span className="text-brand"><Icon name="check" /></span>Why LinksBee?</p>
              <p className="mt-2 text-sm leading-6 text-white/70">We bring backlink opportunities, ordering and tracking together in one place. Our platform helps simplify the process of discovering placements and managing link-building activities.</p>
            </div>
            <div className="rounded-2xl bg-brand p-5 text-white">
              <p className="flex items-center gap-2 text-sm font-bold"><Icon name="chart" />Our Goal</p>
              <p className="mt-2 text-sm leading-6 text-white/90">To make backlink building more accessible, organized and efficient for everyone looking to strengthen their online presence.</p>
            </div>
          </div>

          <div className="ab-reveal ab-d4 mt-8 border-l-4 border-brand pl-5">
            <p className="text-xl font-black text-[#111111]">Your Link-Building Journey Starts Here.</p>
            <p className="mt-1 text-sm text-[#4A5560]">Explore opportunities. Build connections. Grow your digital presence with LinksBee.</p>
            <A href="/publishers" className="mt-5 inline-flex items-center gap-2 rounded-xl bg-[#111111] px-6 py-3 font-semibold text-white transition hover:bg-brand">
              Explore opportunities <span aria-hidden>→</span>
            </A>
          </div>
        </div>
      </div>
    </section>
  );
}
