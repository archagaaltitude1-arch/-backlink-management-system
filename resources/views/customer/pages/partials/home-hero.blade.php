{{-- Editorial collage hero. Content (heading, copy, CTAs, trust points) is unchanged; only presentation. --}}
@php
    $heroLines = [
        [['Earn', false], ['Higher', false]],
        [['Rankings', false], ['with', 'light']],
        [['Backlinks', false], ['from', 'light']],
        [['Real,', 'accent'], ['Traffic-Driven', 'accent']],
        [['Websites', 'accent']],
    ];
    $wordIndex = 0;
@endphp

<section class="kh relative overflow-hidden" aria-labelledby="home-heading" data-kh>
    <style>
        .kh { --kh-orange:#FF7518; --kh-ink:#101010; --kh-paper:#F5F5F2; background:var(--kh-paper); color:var(--kh-ink); }
        .kh-noise { background-image: radial-gradient(rgba(16,16,16,.06) 1px, transparent 1px); background-size: 22px 22px; mask-image: linear-gradient(180deg,#000,transparent 85%); -webkit-mask-image: linear-gradient(180deg,#000,transparent 85%); }

        /* Headline */
        .kh-title { font-size: clamp(2.6rem, 7.4vw, 7.6rem); line-height: .92; letter-spacing: -.035em; font-weight: 800; }
        .kh-line { display:block; overflow:hidden; padding-bottom:.06em; }
        .kh-word { display:inline-block; transform: translateY(105%); transition: transform .9s cubic-bezier(.2,.8,.2,1); transition-delay: calc(var(--i) * 70ms + 100ms); margin-right:.22em; }
        .kh-word.light { font-weight: 300; font-style: italic; }
        .kh-word.accent { color: var(--kh-orange); }
        .kh.is-in .kh-word { transform: none; }
        .kh-line:nth-child(2) { padding-left: 1.2em; }
        .kh-line:nth-child(4) { padding-left: .6em; }

        /* Fade-up for copy */
        .kh-fade { opacity:0; transform: translateY(18px); transition: opacity .8s ease, transform .8s ease; transition-delay: var(--d, .8s); }
        .kh.is-in .kh-fade { opacity:1; transform:none; }

        /* Collage pieces */
        .kh-piece { --px:0px; --py:0px; translate: var(--px) var(--py); transition: translate .5s cubic-bezier(.2,.8,.2,1); }
        .kh-mask { clip-path: inset(100% 0 0 0 round 22px); transition: clip-path 1.1s cubic-bezier(.7,0,.2,1); transition-delay: var(--d, .4s); }
        .kh.is-in .kh-mask { clip-path: inset(0 0 0 0 round 22px); }
        .kh-card { background:#fff; border:1px solid rgba(16,16,16,.08); border-radius:22px; box-shadow: 0 30px 60px -28px rgba(16,16,16,.35); transition: transform .5s cubic-bezier(.2,.8,.2,1), box-shadow .5s; }
        .kh-card:hover { transform: rotate(0deg) scale(1.04) !important; box-shadow: 0 40px 80px -30px rgba(16,16,16,.45); z-index: 30; }

        /* Hover-reveal faces */
        .kh-swap { position:relative; }
        .kh-swap > .kh-face { transition: opacity .55s ease, transform .7s cubic-bezier(.2,.8,.2,1); }
        .kh-swap > .kh-face-b { position:absolute; inset:0; opacity:0; transform: scale(1.06); }
        .kh-card:hover .kh-face-a, .kh-card:focus-within .kh-face-a { opacity:0; transform: scale(.96); }
        .kh-card:hover .kh-face-b, .kh-card:focus-within .kh-face-b { opacity:1; transform:none; }

        .kh-float { animation: kh-float 7s ease-in-out infinite; }
        .kh-float-2 { animation: kh-float 9s ease-in-out infinite reverse; }
        .kh-spin { animation: kh-spin 22s linear infinite; transform-origin: center; }
        .kh-dash { stroke-dasharray: 5 9; animation: kh-dash 2.2s linear infinite; }
        .kh-draw { stroke-dasharray: 600; stroke-dashoffset: 600; transition: stroke-dashoffset 2s ease .9s; }
        .kh.is-in .kh-draw { stroke-dashoffset: 0; }
        @keyframes kh-float { 0%,100% { transform: translateY(0) } 50% { transform: translateY(-12px) } }
        @keyframes kh-spin { to { transform: rotate(360deg) } }
        @keyframes kh-dash { to { stroke-dashoffset: -28 } }

        .kh-btn-primary { background: var(--kh-ink); color:#fff; }
        .kh-btn-primary:hover { background: var(--kh-orange); }
        .kh-btn-ghost { border:1.5px solid var(--kh-ink); color: var(--kh-ink); }
        .kh-btn-ghost:hover { background: var(--kh-ink); color:#fff; }

        @media (max-width: 1023px) {
            .kh-piece { translate: none !important; }
            .kh-line:nth-child(n) { padding-left: 0; }
        }
        @media (prefers-reduced-motion: reduce) {
            .kh-word, .kh-fade, .kh-mask, .kh-draw, .kh-piece, .kh-card, .kh-face { transition: none !important; }
            .kh-word { transform:none; } .kh-fade { opacity:1; transform:none; } .kh-mask { clip-path:none; } .kh-draw { stroke-dashoffset:0; }
            .kh-float, .kh-float-2, .kh-spin, .kh-dash { animation: none; }
        }
    </style>

    <div class="kh-noise pointer-events-none absolute inset-0" aria-hidden="true"></div>
    <div class="pointer-events-none absolute -right-24 top-24 h-72 w-72 rounded-full border border-[#FF7518]/40" aria-hidden="true"></div>

    <div class="relative mx-auto w-full max-w-[1400px] px-5 pb-16 pt-10 sm:px-8 lg:min-h-[calc(100dvh-4.5rem)] lg:pb-20 lg:pt-14">
        {{-- Top annotation row --}}
        <div class="kh-fade flex flex-wrap items-center justify-between gap-3 text-[12px] font-semibold uppercase tracking-[.18em] text-[#101010]/60" style="--d:.1s">
            <p class="eyebrow inline-flex items-center gap-2 text-[#101010]">
                <span class="h-2 w-2 rounded-full bg-[#FF7518]"></span>
                Link Building Agency · White-Hat Only
            </p>
            <span class="hidden sm:inline">( {{ $publishers }} Checked Publishers )</span>
        </div>

        <div class="relative mt-6 lg:mt-8">
            {{-- Oversized headline --}}
            <h1 id="home-heading" class="kh-title relative z-20 font-display lg:max-w-[62%]">
                @foreach ($heroLines as $line)
                    <span class="kh-line">
                        @foreach ($line as [$word, $style])
                            <span class="kh-word {{ $style ?: '' }}" style="--i: {{ $wordIndex++ }}">{{ $word }}</span>
                        @endforeach
                    </span>
                @endforeach
            </h1>

            {{-- Collage: absolute on desktop, stacked grid on mobile --}}
            <div class="mt-10 grid grid-cols-2 gap-4 sm:grid-cols-3 lg:pointer-events-none lg:absolute lg:inset-y-0 lg:right-0 lg:mt-0 lg:block lg:w-[46%]" aria-hidden="true">

                {{-- 1. Large publisher browser card (hover: traffic view) --}}
                <div class="kh-piece col-span-2 lg:pointer-events-auto lg:absolute lg:right-[4%] lg:top-[2%] lg:w-[64%]" data-depth="18">
                    <div class="kh-mask" style="--d:.35s">
                        <div class="kh-card kh-swap overflow-hidden lg:rotate-[3deg]" tabindex="-1">
                            <div class="kh-face kh-face-a">
                                <div class="flex items-center gap-1.5 border-b border-black/5 bg-[#101010] px-4 py-2.5">
                                    <span class="h-2.5 w-2.5 rounded-full bg-[#FF7518]"></span><span class="h-2.5 w-2.5 rounded-full bg-white/30"></span><span class="h-2.5 w-2.5 rounded-full bg-white/30"></span>
                                    <span class="ml-3 truncate rounded-full bg-white/10 px-3 py-0.5 text-[11px] text-white/70">techdaily-journal.com/guides</span>
                                </div>
                                <div class="p-5">
                                    <div class="h-28 rounded-xl bg-[linear-gradient(135deg,#101010,#2a2a2a_60%,#FF7518)] p-4">
                                        <div class="h-2 w-16 rounded bg-white/50"></div>
                                        <div class="mt-3 h-3 w-40 rounded bg-white"></div>
                                        <div class="mt-2 h-3 w-28 rounded bg-white/80"></div>
                                    </div>
                                    <div class="mt-4 space-y-2">
                                        <div class="h-2 w-full rounded bg-black/10"></div>
                                        <div class="h-2 w-[92%] rounded bg-black/10"></div>
                                        <div class="h-2 w-[70%] rounded bg-black/10"><span class="ml-[38%] inline-block h-2 w-[30%] rounded bg-[#FF7518]"></span></div>
                                    </div>
                                </div>
                            </div>
                            <div class="kh-face kh-face-b flex flex-col justify-between bg-[#101010] p-5 text-white">
                                <div class="flex items-center justify-between text-[11px] uppercase tracking-widest text-white/60"><span>Organic traffic</span><span class="text-[#FF7518]">Live</span></div>
                                <svg viewBox="0 0 240 100" class="w-full" fill="none">
                                    <path d="M0 90 L30 78 L60 82 L90 60 L120 64 L150 40 L180 44 L210 18 L240 10 L240 100 L0 100Z" fill="#FF7518" fill-opacity=".18"/>
                                    <path d="M0 90 L30 78 L60 82 L90 60 L120 64 L150 40 L180 44 L210 18 L240 10" stroke="#FF7518" stroke-width="3" stroke-linejoin="round"/>
                                </svg>
                                <p class="text-3xl font-extrabold">+184% <span class="text-sm font-medium text-white/60">in 90 days</span></p>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- 2. Domain rating card (hover: authority breakdown) --}}
                <div class="kh-piece lg:pointer-events-auto lg:absolute lg:left-[-4%] lg:top-[46%] lg:w-[40%]" data-depth="34">
                    <div class="kh-mask kh-float" style="--d:.55s">
                        <div class="kh-card kh-swap overflow-hidden p-4 lg:-rotate-[6deg]">
                            <div class="kh-face kh-face-a">
                                <p class="text-[11px] font-semibold uppercase tracking-widest text-black/50">Domain rating</p>
                                <svg viewBox="0 0 120 70" class="mt-2 w-full" fill="none">
                                    <path d="M10 62 A50 50 0 0 1 110 62" stroke="#101010" stroke-opacity=".1" stroke-width="10" stroke-linecap="round"/>
                                    <path class="kh-draw" d="M10 62 A50 50 0 0 1 98 32" stroke="#FF7518" stroke-width="10" stroke-linecap="round"/>
                                    <text x="60" y="60" text-anchor="middle" font-size="24" font-weight="800" fill="#101010">84</text>
                                </svg>
                            </div>
                            <div class="kh-face kh-face-b flex flex-col justify-center gap-2 bg-[#FF7518] p-4 text-[#101010]">
                                <p class="text-[11px] font-bold uppercase tracking-widest">Authority mix</p>
                                @foreach ([['DR 80+', 72], ['DR 60+', 54], ['DR 40+', 36]] as [$l, $w])
                                    <div class="flex items-center gap-2 text-[11px] font-bold"><span class="w-11">{{ $l }}</span><span class="h-1.5 rounded bg-[#101010]" style="width: {{ $w }}%"></span></div>
                                @endforeach
                            </div>
                        </div>
                    </div>
                </div>

                {{-- 3. Rotating orange badge --}}
                <div class="kh-piece grid place-items-center lg:pointer-events-auto lg:absolute lg:right-[-2%] lg:top-[56%] lg:w-[24%]" data-depth="48">
                    <div class="kh-mask" style="--d:.75s">
                        <div class="relative grid aspect-square w-32 place-items-center rounded-full bg-[#FF7518] transition-transform duration-500 hover:scale-110 lg:w-full">
                            <svg viewBox="0 0 200 200" class="kh-spin absolute inset-0 h-full w-full">
                                <defs><path id="kh-circle" d="M100,100 m-74,0 a74,74 0 1,1 148,0 a74,74 0 1,1 -148,0"/></defs>
                                <text font-size="15" font-weight="700" letter-spacing="4" fill="#101010"><textPath href="#kh-circle">WHITE-HAT · VERIFIED · REAL TRAFFIC · </textPath></text>
                            </svg>
                            <svg viewBox="0 0 48 48" class="h-10 w-10" fill="none"><path d="M20 28a7 7 0 0 0 10 0l6-6a7 7 0 0 0-10-10l-2 2M28 20a7 7 0 0 0-10 0l-6 6a7 7 0 0 0 10 10l2-2" stroke="#101010" stroke-width="3.5" stroke-linecap="round"/></svg>
                        </div>
                    </div>
                </div>

                {{-- 4. Small backlink chip (hover: anchor text) --}}
                <div class="kh-piece lg:pointer-events-auto lg:absolute lg:left-[26%] lg:top-[78%] lg:w-[44%]" data-depth="26">
                    <div class="kh-mask kh-float-2" style="--d:.9s">
                        <div class="kh-card kh-swap overflow-hidden lg:rotate-[2deg]">
                            <div class="kh-face kh-face-a flex items-center gap-3 p-4">
                                <span class="grid h-10 w-10 shrink-0 place-items-center rounded-full bg-[#101010] text-[#FF7518]"><x-ui.icon name="check" class="h-4 w-4" /></span>
                                <div><p class="text-sm font-bold">Link verified</p><p class="text-[12px] text-black/50">dofollow · indexed · live</p></div>
                            </div>
                            <div class="kh-face kh-face-b flex items-center gap-2 bg-[#101010] p-4 text-[12px] text-white">
                                <span class="text-white/50">anchor →</span><span class="rounded-full bg-[#FF7518] px-2.5 py-1 font-bold text-[#101010]">your-brand.com</span>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Connector lines --}}
                <svg class="pointer-events-none absolute inset-0 hidden h-full w-full lg:block" viewBox="0 0 100 100" preserveAspectRatio="none" fill="none">
                    <path class="kh-dash" d="M20 60 C 35 40, 55 45, 70 30" stroke="#FF7518" stroke-width=".35" vector-effect="non-scaling-stroke" style="stroke-width:1.5px"/>
                    <path class="kh-dash" d="M45 88 C 70 85, 80 75, 88 66" stroke="#101010" stroke-opacity=".35" vector-effect="non-scaling-stroke" style="stroke-width:1.5px"/>
                </svg>
            </div>
        </div>

        {{-- Copy, CTAs and trust points --}}
        <div class="relative z-20 mt-10 grid gap-8 lg:mt-12 lg:max-w-[52%] lg:grid-cols-[auto_1fr] lg:gap-10">
            <span class="kh-fade hidden h-px w-24 translate-y-4 bg-[#101010] lg:block" style="--d:.9s"></span>
            <div>
                <p class="kh-fade max-w-xl text-[17px] leading-8 text-[#101010]/75" style="--d:.95s">Pick from {{ $publishers }} checked publisher websites and grow your search visibility, visitors and sales with text links, contextual links, guest posts and niche edits. Every one is verified before you get your report.</p>
                <div class="kh-fade mt-7 flex flex-col gap-3 sm:flex-row sm:flex-wrap" style="--d:1.05s">
                    <a href="{{ route('customer.dashboard') }}" class="kh-btn-primary inline-flex min-h-12 items-center justify-center gap-2 rounded-full px-7 text-[15px] font-bold transition-colors duration-300">Start Building Links <span aria-hidden="true">→</span></a>
                    <a href="{{ $publisherListHref }}" class="kh-btn-ghost inline-flex min-h-12 items-center justify-center rounded-full px-7 text-[15px] font-bold transition-colors duration-300">See the publisher list</a>
                </div>
                <ul class="kh-fade mt-8 flex flex-wrap gap-x-5 gap-y-2" style="--d:1.15s">
                    @foreach ([$publishers.' Checked Publishers', 'White-Hat Placements Only', 'Delivered in 3–14 Days', 'Every Link Verified'] as $trust)
                        <li class="flex min-h-9 items-center gap-2 text-[14px] font-semibold">
                            <span class="grid h-5 w-5 shrink-0 place-items-center rounded-full bg-[#FF7518] text-[#101010]"><x-ui.icon name="check" class="h-3 w-3" /></span>
                            <span>{{ $trust }}</span>
                        </li>
                    @endforeach
                </ul>
            </div>
        </div>
    </div>

    <script>
        (() => {
            const hero = document.currentScript.closest('[data-kh]');
            if (!hero) return;
            requestAnimationFrame(() => hero.classList.add('is-in'));

            const reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
            const desktop = window.matchMedia('(min-width: 1024px)');
            if (reduce) return;

            const pieces = hero.querySelectorAll('[data-depth]');
            let frame = null, mx = 0, my = 0;
            const apply = () => {
                frame = null;
                pieces.forEach(p => {
                    const d = +p.dataset.depth;
                    p.style.setProperty('--px', (mx * d).toFixed(1) + 'px');
                    p.style.setProperty('--py', (my * d).toFixed(1) + 'px');
                });
            };
            hero.addEventListener('pointermove', e => {
                if (!desktop.matches || e.pointerType !== 'mouse') return;
                const r = hero.getBoundingClientRect();
                mx = (e.clientX - r.left) / r.width - .5;
                my = (e.clientY - r.top) / r.height - .5;
                frame ??= requestAnimationFrame(apply);
            });
            hero.addEventListener('pointerleave', () => { mx = my = 0; frame ??= requestAnimationFrame(apply); });
        })();
    </script>
</section>
