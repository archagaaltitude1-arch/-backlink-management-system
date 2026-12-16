import { useEffect, useMemo, useRef, useState } from 'react';
import { useNavigate } from 'react-router-dom';
import { A } from './chrome';
import { Flag, Sparkline } from './marks';

const mins = [20, 30, 40, 50, 60];
const trafficBands = [[1000, '1K+'], [5000, '5K+'], [10000, '10K+'], [50000, '50K+']];
const countBands = [10, 50, 100, 500, 1000];
const spamBands = [[5, 'SS up to 5'], [10, 'SS up to 10'], [20, 'SS up to 20'], [30, 'SS up to 30']];
const yesNo = [['sports', 'Sports/Gaming allowed?'], ['pharmacy', 'Pharmacy allowed?'], ['crypto', 'Crypto allowed?'], ['news', 'Google News'], ['sponsored', 'Marked as sponsored'], ['foreign', 'Foreign lang. allowed?']];

function number(row, key) {
    const value = Number(row?.[key] ?? 0);

    return Number.isFinite(value) ? value : 0;
}

function flagOf(value) {
    if (typeof value !== 'boolean') {
        return '';
    }

    return value ? 'yes' : 'no';
}

function countryCode(row) {
    return String(row?.top_countries?.[0]?.[0] || '').toUpperCase();
}

export function PublisherBoard({
    rows = [],
    shell,
    send,
    title = 'List of posting websites (All publishers)',
    lead = 'Every publisher website on this list is included. Filter by the niche, language, metrics and price stored on each site, then open the one you want.',
    breadcrumb = 'Publisher list',
    demo = false,
    categories = {},
    defaults = {},
    paidLabel = '',
    sampleNote = false,
    selectable = false,
    picked = [],
    limit = 0,
    onToggle,
    onSubmit,
    submitLabel = 'Continue to Checkout',
    pending = false,
    embedded = false,
    sectionId = '',
    priceHeading = 'Price',
}) {
    const [filters, setFilters] = useState({
        as: '', da: '', dr: defaults.dr || '', pa: '', tf: '', niche: defaults.niche || '', price: '',
        traffic: '', semrush: '', language: '', sports: '', pharmacy: '', crypto: '', backlinks: '',
        referring: '', spam: '', type: defaults.type || '', validity: '', news: '', sponsored: '',
        country: defaults.country || '', foreign: '',
    });
    const [query, setQuery] = useState('');
    const [bulk, setBulk] = useState('');
    const [bulkOpen, setBulkOpen] = useState(false);
    const [sort, setSort] = useState('traffic');
    const [pageSize, setPageSize] = useState(25);
    const [page, setPage] = useState(1);
    const languages = useMemo(() => unique(rows.map((row) => row.language)), [rows]);
    const countries = useMemo(() => unique(rows.map(countryCode)), [rows]);
    const categoryNames = Array.isArray(categories) ? categories : Object.keys(categories || {});

    const visible = useMemo(() => {
        const terms = bulk.toLowerCase().split(/[\s,]+/).filter(Boolean);
        const matched = rows.filter((row) => matches(row, filters, query, terms));
        matched.sort((left, right) => sortValue(right, sort) - sortValue(left, sort));

        return matched;
    }, [rows, filters, query, bulk, sort]);

    const pages = Math.max(1, Math.ceil(visible.length / pageSize));
    const current = Math.min(page, pages);
    const start = (current - 1) * pageSize;
    const shown = visible.slice(start, start + pageSize);
    const from = visible.length === 0 ? 0 : start + 1;

    function setFilter(name, value) {
        setFilters((currentFilters) => ({ ...currentFilters, [name]: value }));
        setPage(1);
    }

    return (
        <section id={sectionId || undefined} className={`scroll-mt-24 px-4 py-8 lg:px-6 ${embedded ? 'bg-[#F7F8FA]' : 'bg-canvas'}`} aria-labelledby={embedded ? 'publishers-heading' : undefined}>
            {paidLabel ? <p className="mb-4 rounded-xl bg-[#FFF1EC] px-4 py-3 text-sm font-bold text-brand-dark" role="status">Payment confirmed. These websites match your {paidLabel}.</p> : null}
            {embedded ? (
                <div className="mx-auto max-w-3xl text-center">
                    <p className="text-xs font-extrabold tracking-[0.1em] text-brand-dark uppercase">Websites</p>
                    <h2 id="publishers-heading" className="mt-3 text-3xl font-extrabold lg:text-4xl">{title}</h2>
                    {lead ? <p className="mx-auto mt-4 text-[17px] leading-7 text-[#4A5560]">{lead}</p> : null}
                </div>
            ) : (
                <>
                    <nav className="text-sm font-bold text-[#4A5560]" aria-label="Breadcrumb"><A href="/">Home</A> <span aria-hidden="true"> / </span> <span>{breadcrumb}</span></nav>
                    <div className="mt-4 flex flex-wrap items-start justify-between gap-4">
                        <h1 className="max-w-3xl text-3xl font-extrabold lg:text-4xl">{title}</h1>
                        <button type="button" className="btn-outline border-brand text-brand" onClick={() => { setSort('added'); setPage(1); document.getElementById('all-publishers')?.scrollIntoView({ behavior: 'smooth' }); }}>See recently added sites</button>
                    </div>
                    <p className="mt-3 max-w-3xl text-[#4A5560]">{lead}</p>
                </>
            )}
            {demo ? <p className="mt-3 text-sm font-bold text-brand-dark">Sample data for preview. These figures belong to fictional .example publishers.</p> : null}
            {sampleNote && !selectable ? <p className="mt-3 text-sm font-bold text-brand-dark">Language, country, keywords, Semrush, referring domains and link details are sample figures until they are stored on each website.</p> : null}
            {selectable ? <p className="mt-3 max-w-3xl text-sm font-bold text-[#17663A]">Backlink charts use the DataForSEO counts after a publisher is refreshed. Until then, the chart uses the stored sample count. AS, DA, DR, Ahrefs, Semrush and country bars stay on every row.</p> : null}

            {selectable ? (
                <div className="mt-5 flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-[#E3E5E8] bg-white p-4">
                    <p className="font-extrabold" id="selection-count">{limit > 0 ? `${picked.length}/${limit}` : `${picked.length} selected`}</p>
                    <button type="button" className="btn-navy" disabled={pending || (limit > 0 ? picked.length !== limit : picked.length < 1)} onClick={onSubmit}>{pending ? 'Saving…' : submitLabel}</button>
                </div>
            ) : null}

            <MetricGrid>
                {[['as', 'AS'], ['da', 'DA'], ['dr', 'DR'], ['pa', 'PA'], ['tf', 'TF']].map(([name, label]) => (
                    <Select key={name} metric label={`Minimum ${label}`} value={filters[name]} onChange={(value) => setFilter(name, value)}>
                        <option value="">{label}</option>
                        {(name === 'dr' ? [...mins, 70] : mins).map((value) => <option key={value} value={value}>{label} {value}+</option>)}
                    </Select>
                ))}
                <Select metric label="Minimum Ahrefs traffic" value={filters.traffic} onChange={(value) => setFilter('traffic', value)}>
                    <option value="">Ahrefs traffic</option>
                    {trafficBands.map(([value, label]) => <option key={value} value={value}>Ahrefs {label}</option>)}
                </Select>
                <Select metric label="Minimum Semrush traffic" value={filters.semrush} onChange={(value) => setFilter('semrush', value)}>
                    <option value="">Semrush traffic</option>
                    {trafficBands.map(([value, label]) => <option key={value} value={value}>Semrush {label}</option>)}
                </Select>
                <Select metric label="Number of backlinks" value={filters.backlinks} onChange={(value) => setFilter('backlinks', value)}>
                    <option value="">No. of backlinks</option>
                    {countBands.map((value) => <option key={value} value={value}>{value.toLocaleString()}+</option>)}
                </Select>
                <Select metric label="Number of referring domains" value={filters.referring} onChange={(value) => setFilter('referring', value)}>
                    <option value="">No. of referring domains</option>
                    {countBands.map((value) => <option key={value} value={value}>{value.toLocaleString()}+</option>)}
                </Select>
                <Select metric label="Spam Score" value={filters.spam} onChange={(value) => setFilter('spam', value)}>
                    <option value="">Spam Score</option>
                    {spamBands.map(([value, label]) => <option key={value} value={value}>{label}</option>)}
                </Select>
            </MetricGrid>
            <div className="mt-4 flex flex-wrap gap-2" aria-label="Website specifications">
                <Select label="Search by niche" value={filters.niche} onChange={(value) => setFilter('niche', value)}>
                    <option value="">Niche</option>
                    {categoryNames.map((name) => <option key={name} value={name}>{name}</option>)}
                </Select>
                <Select label="Price range" value={filters.price} onChange={(value) => setFilter('price', value)}>
                    <option value="">Price range</option>
                    {[100, 250, 500, 1000].map((value) => <option key={value} value={value}>Up to ${value.toLocaleString()}</option>)}
                </Select>
                <Select label="Language" value={filters.language} onChange={(value) => setFilter('language', value)}>
                    <option value="">Language</option>
                    {languages.map((language) => <option key={language}>{language}</option>)}
                </Select>
                {yesNo.map(([name, label]) => (
                    <Select key={name} label={label} value={filters[name]} onChange={(value) => setFilter(name, value)}>
                        <option value="">{label}</option>
                        <option value="yes">Yes</option>
                        <option value="no">No</option>
                    </Select>
                ))}
                <Select label="Link type" value={filters.type} onChange={(value) => setFilter('type', value)}>
                    <option value="">Link type</option>
                    {['Guest post', 'Niche edit', 'Contextual', 'Text link'].map((type) => <option key={type}>{type}</option>)}
                </Select>
                <Select label="Link validity" value={filters.validity} onChange={(value) => setFilter('validity', value)}>
                    <option value="">Link validity</option>
                    {['Permanent', '12 months', '6 months'].map((item) => <option key={item}>{item}</option>)}
                </Select>
                <Select label="Country" value={filters.country} onChange={(value) => setFilter('country', value)}>
                    <option value="">Country</option>
                    {countries.map((country) => <option key={country}>{country}</option>)}
                </Select>
                <button type="button" className="btn-outline border-brand text-brand uppercase" aria-expanded={bulkOpen} onClick={() => setBulkOpen((open) => !open)}>Bulk search</button>
                {bulkOpen ? (
                    <label className="basis-full text-sm font-bold">Domains to search, one per line
                        <textarea className="field mt-2 min-h-24" value={bulk} placeholder="One domain per line" onChange={(event) => { setBulk(event.target.value); setPage(1); }} />
                    </label>
                ) : null}
            </div>

            <div className="mt-5 flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-slate-200/90 bg-white px-4 py-3 shadow-[0_1px_3px_rgba(15,23,42,0.04)]">
                <p className="text-sm font-semibold text-slate-800" aria-live="polite">
                    Showing <span className="font-bold text-slate-950">{from}–{start + shown.length}</span> of <span className="font-bold text-slate-950">{visible.length}</span> publishers
                </p>
                <div className="flex flex-1 flex-wrap items-center justify-end gap-2.5">
                    <input className="field h-10 min-h-10 max-w-xs rounded-xl border-slate-200 bg-slate-50/80 text-sm focus:bg-white" type="search" placeholder="Search by website or niche" aria-label="Search by website or niche" value={query} onChange={(event) => { setQuery(event.target.value); setPage(1); }} />
                    <select className="field h-10 min-h-10 w-auto min-w-[132px] rounded-xl border-slate-200 bg-slate-50/80 text-sm focus:bg-white" aria-label="Rows per page" value={pageSize} onChange={(event) => { setPageSize(Number(event.target.value)); setPage(1); }}>
                        {[10, 25, 50].map((size) => <option key={size} value={size}>{size} per page</option>)}
                    </select>
                    <select className="field h-10 min-h-10 w-auto min-w-[164px] rounded-xl border-slate-200 bg-slate-50/80 text-sm focus:bg-white" aria-label="Sort publishers" value={sort} onChange={(event) => { setSort(event.target.value); setPage(1); }}>
                        <option value="traffic">Sort by traffic</option>
                        <option value="dr">Sort by DR</option>
                        <option value="da">Sort by DA</option>
                        <option value="price">Sort by price</option>
                        <option value="added">Sort by recently added</option>
                    </select>
                </div>
            </div>

            <div id="all-publishers" className="mt-4">
                {shown.length === 0 ? <p className="rounded-2xl bg-white p-5 text-[#4A5560]">No publisher matches these filters.</p> : <PublisherTable rows={shown} shell={shell} send={send} selectable={selectable} picked={picked} limit={limit} onToggle={onToggle} priceHeading={priceHeading} />}
            </div>
            {pages > 1 ? (
                <div className="mt-4 flex flex-wrap gap-2">
                    {Array.from({ length: pages }, (_, index) => index + 1).map((numberPage) => (
                        <button key={numberPage} type="button" className={`rounded-lg px-3 py-2 text-sm font-bold ${numberPage === current ? 'bg-navy text-white' : 'bg-white'}`} onClick={() => setPage(numberPage)}>{numberPage}</button>
                    ))}
                </div>
            ) : null}
        </section>
    );
}

function MetricGrid({ children, label = 'SEO metrics' }) {
    return (
        <div className="mt-4 grid grid-cols-2 gap-1.5 overflow-hidden rounded-2xl bg-[#E7D9D2] p-1.5 shadow-[4px_4px_10px_rgba(21,32,41,0.08),-2px_-2px_6px_#fff] sm:grid-cols-5" aria-label={label}>
            {children}
        </div>
    );
}

function metricSelectClass() {
    return 'field h-12 w-full min-w-0 cursor-pointer rounded-lg border-0 bg-white font-semibold shadow-[0_2px_0_#CDBAB2] transition duration-150 hover:-translate-y-px hover:bg-[#FFF6F2] hover:shadow-[0_3px_0_#CDBAB2] active:translate-y-px active:bg-[#FFE8E0] active:shadow-none focus:z-10 focus:border-transparent focus:shadow-[inset_0_0_0_2px_#FF4917]';
}

function Select({ label, value, onChange, metric = false, children }) {
    return (
        <select className={metric ? metricSelectClass() : 'field w-auto min-w-36'} aria-label={label} value={value} onChange={(event) => onChange(event.target.value)}>
            {children}
        </select>
    );
}

function matches(row, filters, query, terms) {
    const search = `${row.domain || ''} ${(row.niches || []).join(' ')} ${row.language || ''}`.toLowerCase();

    if (query.trim() && !search.includes(query.trim().toLowerCase())) {
        return false;
    }

    if (terms.length && !terms.some((term) => String(row.domain || '').toLowerCase().includes(term))) {
        return false;
    }

    const minimums = { as: 'as', da: 'da', dr: 'dr', pa: 'pa', tf: 'tf', traffic: 'traffic', semrush: 'semrush_traffic', backlinks: 'backlinks', referring: 'referring_domains' };

    for (const [filter, field] of Object.entries(minimums)) {
        if (filters[filter] !== '' && number(row, field) < Number(filters[filter])) {
            return false;
        }
    }

    if (filters.price !== '' && number(row, 'price') > Number(filters.price)) {
        return false;
    }

    if (filters.spam !== '' && number(row, 'spam') > Number(filters.spam)) {
        return false;
    }

    const exact = {
        language: row.language || '',
        country: countryCode(row),
        type: row.link_type || '',
        validity: row.link_validity || '',
        sports: flagOf(row.sports_allowed),
        pharmacy: flagOf(row.pharmacy_allowed),
        crypto: flagOf(row.crypto_allowed),
        news: flagOf(row.google_news),
        sponsored: flagOf(row.sponsored),
        foreign: flagOf(row.foreign_language),
    };

    for (const [filter, value] of Object.entries(exact)) {
        if (filters[filter] !== '' && value !== filters[filter]) {
            return false;
        }
    }

    if (filters.niche && !(row.niches || []).includes(filters.niche)) {
        return false;
    }

    return true;
}

function sortValue(row, key) {
    if (key === 'added') {
        const added = row.added_at;

        return typeof added === 'number' ? added : Date.parse(added || 0) || 0;
    }

    if (key === 'semrush') {
        return number(row, 'semrush_traffic');
    }

    return number(row, key);
}

function unique(values) {
    return [...new Set(values.map((value) => String(value || '').trim()).filter(Boolean))].sort();
}

function metricBarColor(value) {
    const num = Number(value);

    if (!Number.isFinite(num) || value === '' || value === null || value === undefined) {
        return { text: 'text-slate-400', bar: 'bg-slate-200', pct: 0 };
    }

    const pct = Math.max(8, Math.min(100, num));

    if (num >= 50) {
        return { text: 'text-emerald-700', bar: 'bg-emerald-500', pct };
    }

    if (num >= 30) {
        return { text: 'text-sky-800', bar: 'bg-sky-500', pct };
    }

    return { text: 'text-slate-700', bar: 'bg-slate-400', pct };
}

export function PublisherTable({ rows, shell, send, selectable = false, picked = [], limit = 0, onToggle, priceHeading = 'Price' }) {
    const saved = new Set(shell?.wishlistDomains || []);
    const [buyingDomain, setBuyingDomain] = useState('');
    const [basketDomain, setBasketDomain] = useState('');
    const columns = [
        ...(selectable ? [] : [{ label: 'Buy now', align: 'pl-4 pr-3 text-left' }]),
        { label: 'Website URL', align: 'text-left pl-4 pr-3' },
        { label: 'AS', align: 'text-center px-2' },
        { label: 'DA', align: 'text-center px-2' },
        { label: 'DR', align: 'text-center px-2' },
        { label: 'Niche', align: 'text-left px-3' },
        { label: 'Language', align: 'text-left px-3' },
        { label: 'Ahrefs traffic', align: 'text-center px-2.5' },
        { label: 'Ahrefs keywords', align: 'text-center px-2.5' },
        { label: 'Countries', align: 'text-left px-3' },
        { label: 'Semrush traffic', align: 'text-center px-2.5' },
    ];

    if (selectable) {
        columns.push(
            { label: 'Backlinks', align: 'text-center px-2.5' },
            { label: 'Referring domains', align: 'text-center px-2.5' },
        );
    }

    columns.push({ label: priceHeading, align: 'text-right px-3' });
    if (selectable) {
        columns.push({ label: 'Select', align: 'text-right pl-3 pr-4' });
    }

    const cellBase = 'border-y border-r border-[#E3E8EF] bg-white transition-colors duration-150 group-hover:border-[#FF4917]/25 group-hover:bg-[#FFFCFB]';
    const topScrollRef = useRef(null);
    const bodyScrollRef = useRef(null);
    const scrollLock = useRef(false);
    const [trackWidth, setTrackWidth] = useState(0);
    const [canScroll, setCanScroll] = useState(false);

    useEffect(() => {
        const body = bodyScrollRef.current;
        const table = body?.querySelector('table');

        if (!body || !table) {
            return undefined;
        }

        const measure = () => {
            setTrackWidth(table.scrollWidth);
            setCanScroll(body.clientWidth + 1 < table.scrollWidth);
        };

        measure();
        const observer = new ResizeObserver(measure);
        observer.observe(table);
        observer.observe(body);

        return () => observer.disconnect();
    }, [rows, columns.length]);

    function syncScroll(event) {
        const from = event.currentTarget;
        const to = from === topScrollRef.current ? bodyScrollRef.current : topScrollRef.current;

        if (!to || scrollLock.current) {
            return;
        }

        scrollLock.current = true;
        to.scrollLeft = from.scrollLeft;
        scrollLock.current = false;
    }

    return (
        <div className="min-w-0 overflow-hidden rounded-2xl border border-slate-200/90 bg-[#F3F5F8] p-2 sm:p-3">
            {canScroll ? (
                <div ref={topScrollRef} className="table-top-scroll mb-2" aria-label="Scroll the metrics table left or right" onScroll={syncScroll}>
                    <div style={{ width: trackWidth }} className="h-3" />
                </div>
            ) : null}
            <div ref={bodyScrollRef} className="overflow-x-auto overscroll-x-contain [scrollbar-color:#D63A10_#E7E5E4] [scrollbar-width:thin]" onScroll={syncScroll}>
                <table className="w-max min-w-[1760px] border-separate border-spacing-y-2 text-left text-[13px]">
                    <thead>
                        <tr>
                            {columns.map((column) => (
                                <th
                                    key={column.label}
                                    scope="col"
                                    className={`border-r border-[#E3E8EF] pt-1.5 pb-2 text-[10.5px] font-bold tracking-[0.09em] whitespace-nowrap text-slate-500 uppercase last:border-r-0 ${column.align}`}
                                >
                                    {column.label}
                                </th>
                            ))}
                        </tr>
                    </thead>
                    <tbody>
                        {rows.map((row) => {
                            const domain = row.domain;
                            const initial = String(domain || '?').trim().charAt(0).toUpperCase();
                            const on = saved.has(String(domain || '').toLowerCase());
                            const publish = `/publish/${encodeURIComponent(row.id && !row.demo ? row.id : domain)}`;
                            const nicheList = Array.isArray(row.niches) && row.niches.length > 0
                                ? row.niches
                                : (row.niche ? [row.niche] : []);

                            const chosen = picked.includes(domain);
                            const frozen = selectable && limit > 0 && !chosen && picked.length >= limit;

                            const rowBusy = buyingDomain === domain || basketDomain === domain;
                            const buyNow = selectable ? null : (
                                <td className={`${cellBase} rounded-l-xl border-l py-2.5 pr-3 pl-4 text-left align-middle`}>
                                    {send ? (
                                        <div className="inline-flex h-8 overflow-hidden rounded-full bg-[#FF4917] shadow-[0_2px_8px_-2px_rgba(255,73,23,0.45)]">
                                            <button
                                                type="button"
                                                disabled={rowBusy}
                                                onClick={async () => {
                                                    setBuyingDomain(domain);
                                                    try {
                                                        await send('/cart', 'POST', { domain, order_type: 'write_and_publish', quantity: 1 });
                                                    } finally {
                                                        setBuyingDomain('');
                                                    }
                                                }}
                                                className="inline-flex cursor-pointer items-center gap-1 px-3 text-[11px] font-bold tracking-[0.05em] whitespace-nowrap text-white uppercase transition-colors hover:bg-[#D63A10] disabled:cursor-not-allowed disabled:opacity-60 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#FF4917]"
                                            >
                                                <span>{buyingDomain === domain ? 'Adding…' : 'Buy now'}</span>
                                                <span aria-hidden="true">→</span>
                                            </button>
                                            <button
                                                type="button"
                                                disabled={rowBusy}
                                                aria-label={`Add ${domain} to basket`}
                                                onClick={async () => {
                                                    setBasketDomain(domain);
                                                    try {
                                                        await send('/cart', 'POST', { domain, order_type: 'write_and_publish', quantity: 1, basket: true });
                                                    } finally {
                                                        setBasketDomain('');
                                                    }
                                                }}
                                                className="grid w-8 cursor-pointer place-items-center border-l border-white/30 text-white transition-colors hover:bg-[#D63A10] disabled:cursor-not-allowed disabled:opacity-60 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#FF4917]"
                                            >
                                                <svg viewBox="0 0 24 24" className="h-3.5 w-3.5" fill="none" stroke="currentColor" strokeWidth="1.75" aria-hidden="true">
                                                    <path d="M6 6h15l-1.5 9h-12L6 6Z" />
                                                    <path d="M6 6 5 3H2" />
                                                    <circle cx="9" cy="20" r="1.2" fill="currentColor" stroke="none" />
                                                    <circle cx="18" cy="20" r="1.2" fill="currentColor" stroke="none" />
                                                </svg>
                                            </button>
                                        </div>
                                    ) : (
                                        <A
                                            href={publish}
                                            className="group/btn inline-flex h-8 items-center justify-center gap-1 rounded-full bg-[#FF4917] px-3.5 text-[11px] font-bold tracking-[0.05em] whitespace-nowrap text-white uppercase shadow-[0_2px_8px_-2px_rgba(255,73,23,0.45)] transition-all duration-150 hover:bg-[#D63A10] hover:shadow-[0_6px_16px_-4px_rgba(255,73,23,0.55)] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#FF4917]"
                                        >
                                            <span>Buy now</span>
                                            <span className="transition-transform duration-150 group-hover/btn:translate-x-0.5" aria-hidden="true">→</span>
                                        </A>
                                    )}
                                </td>
                            );

                            return (
                                <tr key={domain} className={`group rounded-xl shadow-[0_1px_2px_rgba(21,32,41,0.05)] transition-shadow duration-150 hover:shadow-[0_4px_12px_rgba(21,32,41,0.08)] ${frozen ? 'opacity-45' : ''}`}>
                                    {buyNow}
                                    <td className={`${cellBase} ${selectable ? 'rounded-l-xl border-l' : ''} py-2.5 pr-3 pl-4 align-middle`}>
                                        <div className="inline-flex items-center gap-2.5">
                                            <span
                                                className="grid size-7 shrink-0 place-items-center bg-[#FFF1EC] text-[11px] font-extrabold text-[#D63A10] transition-colors duration-150 group-hover:bg-[#FF4917] group-hover:text-white"
                                                style={{ clipPath: 'polygon(50% 0%, 95% 25%, 95% 75%, 50% 100%, 5% 75%, 5% 25%)' }}
                                                aria-hidden="true"
                                            >
                                                {initial}
                                            </span>
                                            <A
                                                href={row.demo || !row.id ? publish : `/marketplace/${row.id}`}
                                                className="text-[13.5px] font-semibold whitespace-nowrap text-slate-900 transition-colors hover:text-[#FF4917]"
                                            >
                                                {domain}
                                            </A>
                                            <button
                                                type="button"
                                                className={`inline-flex size-6 shrink-0 cursor-pointer items-center justify-center rounded-full text-sm leading-none transition-all focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#FF4917] ${on ? 'bg-[#FFF1EC] text-[#FF4917]' : 'text-slate-300 hover:bg-amber-50 hover:text-amber-500'}`}
                                                aria-pressed={on}
                                                aria-label={on ? `Remove ${domain} from wishlist` : `Save ${domain}`}
                                                onClick={() => send(on ? '/wishlist' : '/wishlist', on ? 'DELETE' : 'POST', { domain })}
                                            >
                                                ★
                                            </button>
                                        </div>
                                    </td>
                                    {['as', 'da', 'dr'].map((field) => {
                                        const tone = metricBarColor(row[field]);

                                        return (
                                            <td key={field} className={`${cellBase} w-[56px] px-2 py-2.5 text-center align-middle`}>
                                                <div className="inline-flex flex-col items-center gap-1">
                                                    <span className={`text-[13px] leading-none font-bold tabular-nums ${tone.text}`}>
                                                        {row[field] ?? '—'}
                                                    </span>
                                                    <span className="block h-[3px] w-7 overflow-hidden rounded-full bg-slate-100" aria-hidden="true">
                                                        <span className={`block h-full rounded-full ${tone.bar}`} style={{ width: `${tone.pct}%` }} />
                                                    </span>
                                                </div>
                                            </td>
                                        );
                                    })}
                                    <td className={`${cellBase} px-3 py-2.5 align-middle`}>
                                        <div className="flex flex-wrap items-center gap-1">
                                            {nicheList.map((item) => (
                                                <span key={item} className="inline-flex items-center rounded-full border border-slate-200/80 bg-slate-50 px-2.5 py-0.5 text-[11.5px] font-medium whitespace-nowrap text-slate-700">
                                                    {item}
                                                </span>
                                            ))}
                                        </div>
                                    </td>
                                    <td className={`${cellBase} px-3 py-2.5 align-middle text-[12.5px] font-medium whitespace-nowrap text-slate-600`}>
                                        {row.language || ''}
                                    </td>
                                    <td className={`${cellBase} px-2.5 py-2.5 align-middle`}>
                                        <div className="flex justify-center">
                                            <div className="w-[200px] rounded-xl bg-rose-50/60 px-3 py-2 ring-1 ring-rose-100/90 transition-colors group-hover:bg-rose-50/90">
                                                <Sparkline seed={`${domain}-ahrefs`} color="#E05252" value={row.traffic} label={`Ahrefs traffic trend for ${domain}`} large />
                                            </div>
                                        </div>
                                    </td>
                                    <td className={`${cellBase} px-2.5 py-2.5 text-center align-middle text-[13px] font-bold tabular-nums whitespace-nowrap text-slate-800`}>
                                        {compactNumber(row.keywords)}
                                    </td>
                                    <td className={`${cellBase} px-3 py-2.5 align-middle`}>
                                        <div className="flex flex-col gap-1">
                                            {(row.top_countries || []).slice(0, 3).map((country) => {
                                                const code = String(country[0] || '');
                                                const flag = code.toUpperCase() === 'UK' ? 'gb' : code.toLowerCase();

                                                return (
                                                    <span key={code} className="inline-flex items-center gap-1.5 text-[12px] leading-tight font-medium tabular-nums whitespace-nowrap text-slate-700">
                                                        <Flag code={flag} className="h-[12px] w-[18px] shrink-0 rounded-[2px] ring-1 ring-slate-900/10" />
                                                        <span>{Number(country[1] || 0).toFixed(1)}%</span>
                                                    </span>
                                                );
                                            })}
                                        </div>
                                    </td>
                                    <td className={`${cellBase} px-2.5 py-2.5 align-middle`}>
                                        <div className="flex justify-center">
                                            <div className="w-[200px] rounded-xl bg-emerald-50/60 px-3 py-2 ring-1 ring-emerald-100/90 transition-colors group-hover:bg-emerald-50/90">
                                                <Sparkline seed={`${domain}-semrush`} color="#16A36A" value={row.semrush_traffic} label={`Semrush traffic trend for ${domain}`} large />
                                            </div>
                                        </div>
                                    </td>
                                    {selectable ? (
                                        <>
                                            <td className={`${cellBase} px-2.5 py-2 align-middle`}>
                                                <div className="flex flex-col items-center gap-0.5">
                                                    <div className="rounded-lg bg-sky-50/55 px-2 py-1 ring-1 ring-sky-100/80">
                                                        <Sparkline seed={`${domain}-backlinks`} color="#3B82F6" value={row.backlinks} label={`Backlinks for ${domain}`} compact />
                                                    </div>
                                                    {row.metrics_source === 'dataforseo' ? <p className="text-[10px] font-semibold text-emerald-700">DataForSEO</p> : null}
                                                </div>
                                            </td>
                                            <td className={`${cellBase} px-2.5 py-2.5 text-center align-middle text-[13px] font-bold tabular-nums whitespace-nowrap text-slate-800`}>
                                                {compactNumber(row.referring_domains)}
                                            </td>
                                        </>
                                    ) : null}
                                    <td className={`${cellBase} ${selectable ? '' : 'rounded-r-xl'} px-3 py-2.5 text-right align-middle text-[14px] font-bold tabular-nums whitespace-nowrap text-slate-950`}>
                                        {row.price == null ? '' : `$${Number(row.price).toFixed(2)}`}
                                    </td>
                                    {selectable ? (
                                        <td className={`${cellBase} rounded-r-xl border-r py-2.5 pr-4 pl-3 text-right align-middle`}>
                                            <label className="inline-flex min-h-9 min-w-9 cursor-pointer items-center justify-center">
                                                <input type="checkbox" className="size-4 rounded border-slate-300 accent-[#FF4917]" name="websites[]" value={domain} checked={chosen} disabled={frozen} onChange={() => onToggle?.(domain)} />
                                                <span className="sr-only">Select {domain}</span>
                                            </label>
                                        </td>
                                    ) : null}
                                </tr>
                            );
                        })}
                    </tbody>
                </table>
            </div>
        </div>
    );
}

function compactNumber(value) {
    const numberValue = Number(value);

    if (!Number.isFinite(numberValue)) {
        return '';
    }

    if (numberValue >= 1000000) {
        return `${(numberValue / 1000000).toFixed(1).replace(/\.0$/, '')}M`;
    }

    if (numberValue >= 1000) {
        return `${(numberValue / 1000).toFixed(1).replace(/\.0$/, '')}K`;
    }

    return String(Math.round(numberValue));
}

function applyNicheFilters(form, slug, navigate) {
    const data = new FormData(form);
    const next = new URLSearchParams();
    data.forEach((value, key) => {
        if (String(value).trim() !== '') {
            next.set(key, value);
        }
    });
    navigate(`/niches/${slug}?${next.toString()}`);
}

export function NicheFilters({ page, search }) {
    const navigate = useNavigate();
    const current = new URLSearchParams(search);
    const fields = [
        ['as_min', 'AS', mins],
        ['da_min', 'DA', mins],
        ['dr_min', 'DR', [...mins, 70]],
        ['pa_min', 'PA', mins],
        ['tf_min', 'TF', mins],
    ];

    return (
        <form key={search} className="space-y-3" onSubmit={(event) => {
            event.preventDefault();
            applyNicheFilters(event.currentTarget, page.data.slug, navigate);
        }} onChange={(event) => {
            if (event.target.tagName === 'SELECT') {
                applyNicheFilters(event.currentTarget, page.data.slug, navigate);
            }
        }}>
            <MetricGrid label="Website filters">
                {fields.map(([name, label, values]) => (
                    <select key={name} className={metricSelectClass()} name={name} aria-label={`Minimum ${label}`} defaultValue={current.get(name) || ''}>
                        <option value="">{label}</option>
                        {values.map((value) => <option key={value} value={value}>{label} {value}+</option>)}
                    </select>
                ))}
                <select className={metricSelectClass()} name="traffic_min" aria-label="Minimum Ahrefs traffic" defaultValue={current.get('traffic_min') || ''}>
                    <option value="">Ahrefs traffic</option>
                    {trafficBands.map(([value, label]) => <option key={value} value={value}>Ahrefs {label}</option>)}
                </select>
                <select className={metricSelectClass()} name="semrush_min" aria-label="Minimum Semrush traffic" defaultValue={current.get('semrush_min') || ''}>
                    <option value="">Semrush traffic</option>
                    {trafficBands.map(([value, label]) => <option key={value} value={value}>Semrush {label}</option>)}
                </select>
                <select className={metricSelectClass()} name="backlinks_min" aria-label="Number of backlinks" defaultValue={current.get('backlinks_min') || ''}>
                    <option value="">No. of backlinks</option>
                    {countBands.map((value) => <option key={value} value={value}>{value.toLocaleString()}+</option>)}
                </select>
                <select className={metricSelectClass()} name="referring_min" aria-label="Number of referring domains" defaultValue={current.get('referring_min') || ''}>
                    <option value="">No. of referring domains</option>
                    {countBands.map((value) => <option key={value} value={value}>{value.toLocaleString()}+</option>)}
                </select>
                <select className={metricSelectClass()} name="spam_max" aria-label="Spam Score" defaultValue={current.get('spam_max') || ''}>
                    <option value="">Spam Score</option>
                    {spamBands.map(([value, label]) => <option key={value} value={value}>{label}</option>)}
                </select>
                <select className={metricSelectClass()} name="price_max" aria-label="Price range" defaultValue={current.get('price_max') || ''}>
                    <option value="">Price range</option>
                    {[100, 250, 500, 1000].map((value) => <option key={value} value={value}>Up to ${value.toLocaleString()}</option>)}
                </select>
                <select className={metricSelectClass()} name="language" aria-label="Language" defaultValue={current.get('language') || ''}>
                    <option value="">Language</option>
                    {(page.data.languages || []).map((language) => <option key={language}>{language}</option>)}
                </select>
                {[['sports', 'Sports/Gaming allowed?'], ['pharmacy', 'Pharmacy allowed?'], ['crypto', 'Crypto allowed?']].map(([name, label]) => (
                    <select key={name} className={metricSelectClass()} name={name} aria-label={label} defaultValue={current.get(name) || ''}>
                        <option value="">{label}</option><option value="yes">Yes</option><option value="no">No</option>
                    </select>
                ))}
                <select className={metricSelectClass()} name="link_type" aria-label="Link type" defaultValue={current.get('link_type') || ''}>
                    <option value="">Link type</option>
                    {['Guest post', 'Niche edit', 'Contextual', 'Text link'].map((type) => <option key={type}>{type}</option>)}
                </select>
                <select className={metricSelectClass()} name="link_validity" aria-label="Link validity" defaultValue={current.get('link_validity') || ''}>
                    <option value="">Link validity</option>
                    {['Permanent', '12 months', '6 months'].map((item) => <option key={item}>{item}</option>)}
                </select>
                {[['google_news', 'Google News'], ['sponsored', 'Marked as sponsored'], ['foreign_language', 'Foreign lang. allowed?']].map(([name, label]) => (
                    <select key={name} className={metricSelectClass()} name={name} aria-label={label} defaultValue={current.get(name) || ''}>
                        <option value="">{label}</option><option value="yes">Yes</option><option value="no">No</option>
                    </select>
                ))}
                <select className={metricSelectClass()} name="country" aria-label="Country" defaultValue={current.get('country') || ''}>
                    <option value="">Country</option>
                    {(page.data.countries || []).map((country) => <option key={country}>{country}</option>)}
                </select>
                <select className={metricSelectClass()} name="per_page" aria-label="Publishers per page" defaultValue={current.get('per_page') || '20'}>
                    {[20, 25, 50, 100].map((size) => <option key={size} value={size}>{size} per page</option>)}
                </select>
                <select className={metricSelectClass()} name="sort" aria-label="Sort publishers" defaultValue={current.get('sort') || 'traffic_desc'}>
                    <option value="traffic_desc">Sort by Ahrefs traffic</option>
                    <option value="semrush_desc">Sort by Semrush traffic</option>
                    <option value="dr_desc">Sort by DR</option>
                    <option value="da_desc">Sort by DA</option>
                    <option value="as_desc">Sort by AS</option>
                    <option value="price_asc">Price: low to high</option>
                    <option value="price_desc">Price: high to low</option>
                    <option value="newest">Newest</option>
                </select>
                <select className={metricSelectClass()} name="view" aria-label="Change website view" defaultValue={current.get('view') || 'table'}>
                    <option value="table">Table</option>
                    <option value="cards">Cards</option>
                </select>
                <div className="col-span-2 flex h-12 items-center justify-center gap-3 rounded-lg bg-white px-3 shadow-[0_2px_0_#CDBAB2] sm:col-span-1">
                    <button className="inline-flex h-9 items-center justify-center rounded-lg bg-navy px-4 text-sm font-extrabold text-white shadow-[0_2px_0_#D0BFB6] transition hover:-translate-y-px hover:bg-[#2A2A2A] hover:shadow-[0_3px_0_#D0BFB6] active:translate-y-px active:shadow-none" type="submit">Filter</button>
                    <A href={`/niches/${page.data.slug}`} className="text-sm font-bold text-brand-dark">Clear filters</A>
                </div>
            </MetricGrid>
            <div className="flex flex-wrap gap-2">
                <input className="field max-w-sm" type="search" name="search" defaultValue={current.get('search') || ''} placeholder="Search by website or niche" aria-label={`Search ${page.data.name} websites`} />
            </div>
            <label className="block text-sm font-bold">Bulk domains, one per line
                <textarea className="field mt-2 min-h-24" name="bulk" defaultValue={current.get('bulk') || ''} placeholder="One domain per line" />
            </label>
        </form>
    );
}
