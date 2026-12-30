import { useEffect, useMemo, useRef, useState } from 'react';
import { useNavigate } from 'react-router-dom';
import { submitForm } from './api';
import { A } from './chrome';
import { Flag, Sparkline } from './marks';

const attemptedLiveDomains = new Set();
let liveMetricsRateLimited = false;

export function useLivePublisherMetrics(rows = []) {
    const [liveByDomain, setLiveByDomain] = useState({});
    const [batchTick, setBatchTick] = useState(0);
    const runningRef = useRef(false);

    const pendingKey = useMemo(() => rows
        .filter((row) => row && !row.demo && !row.metrics_source && row.domain)
        .map((row) => String(row.domain).toLowerCase())
        .filter((domain) => !attemptedLiveDomains.has(domain) && !liveByDomain[domain])
        .join('|'), [rows, liveByDomain, batchTick]);

    useEffect(() => {
        if (!pendingKey || liveMetricsRateLimited || runningRef.current) {
            return;
        }

        let active = true;
        const domains = pendingKey.split('|').filter(Boolean);
        const chunk = domains.slice(0, 5);

        chunk.forEach((domain) => attemptedLiveDomains.add(domain));
        runningRef.current = true;

        submitForm('/api/publishers/refresh-visible', 'POST', { domains: chunk })
            .then((payload) => {
                if (!active) {
                    return;
                }

                if (payload?.rate_limited || payload?.stopped) {
                    liveMetricsRateLimited = true;
                }

                const updatedRows = Array.isArray(payload?.rows) ? payload.rows : [];

                if (updatedRows.length > 0) {
                    setLiveByDomain((current) => {
                        const next = { ...current };
                        updatedRows.forEach((updated) => {
                            if (updated?.domain) {
                                next[String(updated.domain).toLowerCase()] = updated;
                            }
                        });

                        return next;
                    });
                }
            })
            .catch(() => {
                // Keep stored figures visible if a background check fails.
            })
            .finally(() => {
                runningRef.current = false;

                if (active && !liveMetricsRateLimited && domains.length > chunk.length) {
                    setBatchTick((value) => value + 1);
                }
            });

        return () => {
            active = false;
        };
    }, [pendingKey]);

    return useMemo(() => rows.map((row) => {
        const key = String(row?.domain || '').toLowerCase();

        return liveByDomain[key] ? { ...row, ...liveByDomain[key] } : row;
    }), [rows, liveByDomain]);
}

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
        as: '', da: '', dr: defaults.dr || '', pa: '', tf: '', niche: defaults.niche || '', price_min: '', price: '',
        traffic: '', semrush: '', language: '', sports: '', pharmacy: '', crypto: '', backlinks: '',
        referring: '', spam: '', type: defaults.type || '', validity: '', news: '', sponsored: '',
        country: defaults.country || '', foreign: '',
    });
    const [query, setQuery] = useState('');
    const [bulk, setBulk] = useState('');
    const [bulkOpen, setBulkOpen] = useState(false);
    const [sort, setSort] = useState('dr');
    const [pageSize, setPageSize] = useState(25);
    const [page, setPage] = useState(1);
    const languages = useMemo(() => unique(rows.map((row) => row.language)), [rows]);
    const countries = useMemo(() => unique(rows.map(countryCode)), [rows]);
    const categoryNames = Array.isArray(categories) ? categories : Object.keys(categories || {});

    const visible = useMemo(() => {
        const terms = bulk.toLowerCase().split(/[\s,]+/).map(normalizeSearchTerm).filter(Boolean);
        const matched = rows.filter((row) => matches(row, filters, query, terms));
        matched.sort((left, right) => compareRows(left, right, sort));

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
                <div className="mx-auto flex max-w-3xl flex-col items-center text-center">
                    <h1 className="text-3xl font-extrabold text-balance lg:text-4xl">{title}</h1>
                    {lead ? <p className="mt-3 text-[#4A5560]">{lead}</p> : null}
                </div>
            )}
            {sampleNote && !selectable ? <p className="mt-3 text-sm font-bold text-brand-dark">Language, country, keywords, Semrush, referring domains and link details are sample figures until they are stored on each website.</p> : null}

            <div className="nf relative isolate mt-5 overflow-hidden rounded-[30px] bg-[#151A20] p-5 text-white shadow-[0_34px_70px_-36px_rgba(255,81,10,.55)] ring-1 ring-white/10 sm:p-7">
            <style>{nfCss}</style>
            <span className="pointer-events-none absolute -top-32 -right-24 -z-10 h-80 w-80 rounded-full bg-brand/30 blur-[100px]" aria-hidden="true" />
            <span className="pointer-events-none absolute -bottom-36 -left-24 -z-10 h-72 w-72 rounded-full bg-[#3D7BC4]/20 blur-[100px]" aria-hidden="true" />
            <span className="pointer-events-none absolute inset-0 -z-10 opacity-[.06] [background-image:linear-gradient(#fff_1px,transparent_1px),linear-gradient(90deg,#fff_1px,transparent_1px)] [background-size:40px_40px] [mask-image:radial-gradient(ellipse_at_top_right,#000_10%,transparent_70%)]" aria-hidden="true" />
            <div className="relative grid grid-cols-1 gap-2.5 min-[420px]:grid-cols-2 sm:gap-3 md:grid-cols-3 lg:grid-cols-4 xl:grid-cols-6" aria-label="Website specifications">
                {[['as', 'AS'], ['da', 'DA'], ['dr', 'DR'], ['pa', 'PA'], ['tf', 'TF']].map(([name, label]) => (
                    <Select key={name} label={`Minimum ${label}`} value={filters[name]} onChange={(value) => setFilter(name, value)}>
                        <option value="">{label}</option>
                        {(name === 'dr' ? [...mins, 70] : mins).map((value) => <option key={value} value={value}>{label} {value}+</option>)}
                    </Select>
                ))}
                <Select label="Search by niche" value={filters.niche} onChange={(value) => setFilter('niche', value)}>
                    <option value="">Niche</option>
                    {categoryNames.map((name) => <option key={name} value={name}>{name}</option>)}
                </Select>
                <Select label="Minimum price" value={filters.price_min} onChange={(value) => setFilter('price_min', value)}>
                    <option value="">Price from</option>
                    {[5, 8, 10, 12].map((value) => <option key={value} value={value}>From ${value.toLocaleString()}</option>)}
                </Select>
                <Select label="Price range" value={filters.price} onChange={(value) => setFilter('price', value)}>
                    <option value="">Price range</option>
                    {[8, 10, 12, 15].map((value) => <option key={value} value={value}>Up to ${value.toLocaleString()}</option>)}
                </Select>
                <Select label="Minimum Ahrefs traffic" value={filters.traffic} onChange={(value) => setFilter('traffic', value)}>
                    <option value="">Ahrefs traffic</option>
                    {trafficBands.map(([value, label]) => <option key={value} value={value}>Ahrefs {label}</option>)}
                </Select>
                <Select label="Minimum Semrush traffic" value={filters.semrush} onChange={(value) => setFilter('semrush', value)}>
                    <option value="">Semrush traffic</option>
                    {trafficBands.map(([value, label]) => <option key={value} value={value}>Semrush {label}</option>)}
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
                <Select label="Number of backlinks" value={filters.backlinks} onChange={(value) => setFilter('backlinks', value)}>
                    <option value="">No. of backlinks</option>
                    {countBands.map((value) => <option key={value} value={value}>{value.toLocaleString()}+</option>)}
                </Select>
                <Select label="Number of referring domains" value={filters.referring} onChange={(value) => setFilter('referring', value)}>
                    <option value="">No. of referring domains</option>
                    {countBands.map((value) => <option key={value} value={value}>{value.toLocaleString()}+</option>)}
                </Select>
                <Select label="Spam Score" value={filters.spam} onChange={(value) => setFilter('spam', value)}>
                    <option value="">Spam Score</option>
                    {spamBands.map(([value, label]) => <option key={value} value={value}>{label}</option>)}
                </Select>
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
                <button type="button" className="inline-flex min-h-11 w-full items-center justify-center rounded-full border border-brand/70 bg-brand/10 px-4 text-sm font-extrabold text-[#FF8A5C] uppercase transition hover:bg-brand hover:text-white aria-expanded:bg-brand aria-expanded:text-white" aria-expanded={bulkOpen} onClick={() => setBulkOpen((open) => !open)}>Bulk search</button>
                {bulkOpen ? (
                    <label className="col-span-full text-sm font-bold text-white/80">Domains to search, one per line
                        <textarea className="mt-2 min-h-24 w-full rounded-xl border border-white/15 bg-white/[0.07] p-3 text-white placeholder:text-white/40 outline-none focus:border-brand focus:ring-4 focus:ring-brand/25" value={bulk} placeholder="One domain per line" onChange={(event) => { setBulk(event.target.value); setPage(1); }} />
                    </label>
                ) : null}
            </div>

            <div className="relative mt-5 flex flex-wrap items-center justify-between gap-3 border-t border-white/10 pt-5">
                <p className="text-sm font-semibold text-white/70" aria-live="polite">
                    Showing <span className="font-bold text-white">{from}–{start + shown.length}</span> of <span className="font-bold text-white">{visible.length}</span> publishers
                </p>
                <div className="flex flex-1 flex-wrap items-center justify-end gap-2.5">
                    <input className="min-h-11 w-full max-w-none rounded-full border border-white/15 bg-white/[0.07] px-4 text-sm text-white placeholder:text-white/45 outline-none transition focus:border-brand focus:bg-white/10 focus:ring-4 focus:ring-brand/25 sm:max-w-xs" type="search" placeholder="Search by website or niche" aria-label="Search by website or niche" value={query} onChange={(event) => { setQuery(event.target.value); setPage(1); }} />
                    <select className="nf-pill nf-plain flex-1 min-w-[128px] sm:flex-none sm:w-auto! sm:min-w-[132px]" aria-label="Rows per page" value={pageSize} onChange={(event) => { setPageSize(Number(event.target.value)); setPage(1); }}>
                        {[10, 25, 50].map((size) => <option key={size} value={size}>{size} per page</option>)}
                    </select>
                    <select className="nf-pill nf-plain flex-1 min-w-[150px] sm:flex-none sm:w-auto! sm:min-w-[180px]" aria-label="Sort publishers" value={sort} onChange={(event) => { setSort(event.target.value); setPage(1); }}>
                        <option value="dr">Sort by DR</option>
                        <option value="da">Sort by DA</option>
                        <option value="traffic">Sort by traffic</option>
                        <option value="price">Sort by price</option>
                        <option value="added">Sort by recently added</option>
                    </select>
                </div>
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
            {selectable ? (
                <div className="relative mt-6 flex flex-col items-center justify-between gap-4 overflow-hidden rounded-[24px] bg-[#151A20] p-5 text-white shadow-[0_28px_60px_-30px_rgba(255,81,10,.7)] ring-1 ring-brand/40 sm:flex-row sm:p-6">
                    <span className="pointer-events-none absolute -top-16 -right-10 h-48 w-48 rounded-full bg-brand/35 blur-3xl" aria-hidden="true" />
                    <p className="relative flex items-center gap-3 font-extrabold" id="selection-count">
                        <span className="grid min-h-11 min-w-11 place-items-center rounded-full bg-white/10 px-3 text-lg tabular-nums ring-1 ring-white/15">{limit > 0 ? `${picked.length}/${limit}` : picked.length}</span>
                        <span className="text-white/75">{limit > 0 ? 'websites selected' : 'selected'}</span>
                    </p>
                    <button type="button" className="group relative inline-flex min-h-14 w-full items-center justify-center gap-3 overflow-hidden rounded-full bg-gradient-to-r from-brand to-[#FF8A5C] px-8 text-base font-extrabold text-white shadow-[0_0_0_4px_rgba(255,81,10,0.25),0_16px_36px_-10px_rgba(255,81,10,0.95)] transition hover:-translate-y-0.5 focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-white disabled:cursor-not-allowed disabled:opacity-50 disabled:shadow-none disabled:hover:translate-y-0 sm:w-auto" disabled={pending || (limit > 0 ? picked.length !== limit : picked.length < 1)} onClick={onSubmit}>
                        <span className="pointer-events-none absolute -top-1/2 -left-1/3 h-[200%] w-1/4 rotate-12 bg-white/40 blur-md transition-all duration-700 group-hover:left-[120%]" aria-hidden="true" />
                        <span className="relative">{pending ? 'Saving…' : submitLabel}</span>
                        <span className="relative grid h-8 w-8 place-items-center rounded-full bg-white text-brand transition group-hover:translate-x-0.5" aria-hidden="true">→</span>
                    </button>
                </div>
            ) : null}
        </section>
    );
}

function Select({ label, value, onChange, children }) {
    return (
        <select className="nf-pill" aria-label={label} value={value} onChange={(event) => onChange(event.target.value)}>
            {children}
        </select>
    );
}

function normalizeSearchTerm(value) {
    return String(value || '')
        .trim()
        .toLowerCase()
        .replace(/^https?:\/\//, '')
        .replace(/^www\./, '')
        .replace(/\/+$/, '');
}

function compareRows(left, right, key) {
    const diff = sortValue(right, key) - sortValue(left, key);

    if (diff !== 0) {
        return diff;
    }

    if (key === 'dr') {
        const daDiff = sortValue(right, 'da') - sortValue(left, 'da');

        if (daDiff !== 0) {
            return daDiff;
        }

        return sortValue(right, 'traffic') - sortValue(left, 'traffic');
    }

    return 0;
}

function matches(row, filters, query, terms) {
    const search = `${row.domain || ''} ${(row.niches || []).join(' ')} ${row.language || ''}`.toLowerCase();
    const normalizedQuery = normalizeSearchTerm(query);

    if (normalizedQuery && !search.includes(normalizedQuery)) {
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

    if (filters.price_min && number(row, 'price') < Number(filters.price_min)) {
        return false;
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
    const liveRows = useLivePublisherMetrics(rows);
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

    if (! selectable) {
        columns.push({ label: priceHeading, align: 'text-right px-3' });
    } else {
        columns.push({ label: 'Select', align: 'text-right pl-3 pr-4' });
    }

    const cellBase = 'border border-slate-200 bg-white transition-colors duration-150 group-hover:bg-[#FFF8F5]';
    return (
        <div className="overflow-hidden rounded-2xl border border-slate-200 bg-white xl:[zoom:0.75]">
            <div tabIndex={0} role="region" aria-label="Publisher websites" className="overflow-x-auto xl:overflow-x-visible">
                <table className="-m-px w-[calc(100%+2px)] min-w-[1320px] border-collapse text-left text-[13px] xl:min-w-0">
                    <thead>
                        <tr>
                            {columns.map((column) => (
                                <th
                                    key={column.label}
                                    scope="col"
                                    className={`border border-slate-200 bg-slate-50 py-3 text-[10.5px] font-bold tracking-[0.09em] text-slate-500 uppercase ${column.align}`}
                                >
                                    {column.label}
                                </th>
                            ))}
                        </tr>
                    </thead>
                    <tbody>
                        {liveRows.map((row) => {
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
                                <td className={`${cellBase} py-2.5 pr-3 pl-4 text-left align-middle`}>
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
                                <tr key={domain} className={`group ${frozen ? 'opacity-45' : ''}`}>
                                    {buyNow}
                                    <td className={`${cellBase} py-2.5 pr-3 pl-4 align-middle`}>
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
                                    {selectable ? null : (
                                        <td className={`${cellBase} px-3 py-2.5 text-right align-middle text-[14px] font-bold tabular-nums whitespace-nowrap text-slate-950`}>
                                            {row.price == null ? '' : `$${Number(row.price).toFixed(2)}`}
                                        </td>
                                    )}
                                    {selectable ? (
                                        <td className={`${cellBase} py-2.5 pr-4 pl-3 text-right align-middle`}>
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

const nfCss = `.nf .nf-pill{appearance:none;-webkit-appearance:none;width:100%;min-width:0;min-height:44px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;border-radius:999px;border:1px solid rgba(255,255,255,.16);background:rgba(255,255,255,.06) url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='12' viewBox='0 0 24 24' fill='none' stroke='%23ffffff' stroke-opacity='.7' stroke-width='3' stroke-linecap='round'%3E%3Cpath d='m6 9 6 6 6-6'/%3E%3C/svg%3E") no-repeat right 14px center;padding:0 36px 0 16px;color:#fff;font-size:14px;font-weight:700;cursor:pointer;transition:background-color .2s,border-color .2s,transform .2s,box-shadow .2s}.nf .nf-pill:hover{border-color:rgba(255,138,92,.7);transform:translateY(-1px)}.nf .nf-pill:focus-visible{outline:none;border-color:#FF510A;box-shadow:0 0 0 4px rgba(255,81,10,.3)}.nf .nf-pill option{color:#111;background:#fff}.nf .nf-pill:not(.nf-plain):has(option:checked:not([value=''])){background-color:#FF510A;border-color:#FF510A;box-shadow:0 8px 20px -8px rgba(255,81,10,.9)}@media (prefers-reduced-motion:reduce){.nf .nf-pill{transition:none}.nf .nf-pill:hover{transform:none}}`;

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
    const active = [...current.entries()].filter(([key, value]) => value && !['sort', 'per_page', 'view', 'page'].includes(key)).length;

    return (
        <form key={search} className="nf relative isolate overflow-hidden rounded-[30px] bg-[#151A20] p-5 text-white shadow-[0_34px_70px_-36px_rgba(255,81,10,.55)] ring-1 ring-white/10 sm:p-7" onSubmit={(event) => {
            event.preventDefault();
            applyNicheFilters(event.currentTarget, page.data.slug, navigate);
        }} onChange={(event) => {
            if (event.target.tagName === 'SELECT') {
                applyNicheFilters(event.currentTarget, page.data.slug, navigate);
            }
        }}>
            <style>{nfCss}</style>
            <span className="pointer-events-none absolute -top-32 -right-24 -z-10 h-80 w-80 rounded-full bg-brand/30 blur-[100px]" aria-hidden="true" />
            <span className="pointer-events-none absolute -bottom-36 -left-24 -z-10 h-72 w-72 rounded-full bg-[#3D7BC4]/20 blur-[100px]" aria-hidden="true" />
            <span className="pointer-events-none absolute inset-0 -z-10 opacity-[.06] [background-image:linear-gradient(#fff_1px,transparent_1px),linear-gradient(90deg,#fff_1px,transparent_1px)] [background-size:40px_40px] [mask-image:radial-gradient(ellipse_at_top_right,#000_10%,transparent_70%)]" aria-hidden="true" />
            <p className="mb-4 flex items-center gap-2 font-display text-lg font-extrabold text-white"><span className="grid h-8 w-8 place-items-center rounded-xl bg-gradient-to-br from-brand to-[#FF8A5C] text-sm" aria-hidden="true">⚲</span>Find your perfect publisher</p>
            <div className="relative flex flex-col gap-3 lg:flex-row lg:items-center">
                <label className="relative flex-1">
                    <span className="sr-only">Search {page.data.name} websites</span>
                    <svg className="pointer-events-none absolute top-1/2 left-4 h-5 w-5 -translate-y-1/2 text-white/50" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" aria-hidden="true"><circle cx="11" cy="11" r="7" /><path d="m20 20-3.5-3.5" /></svg>
                    <input className="min-h-12 w-full rounded-full border border-white/15 bg-white/[0.07] pr-4 pl-11 text-[15px] text-white placeholder:text-white/45 outline-none transition focus:border-brand focus:bg-white/10 focus:ring-4 focus:ring-brand/25" type="search" name="search" defaultValue={current.get('search') || ''} placeholder="Search by website or niche" />
                </label>
                <div className="flex flex-wrap items-center gap-2">
                    {active > 0 ? <span className="inline-flex min-h-9 items-center gap-1.5 rounded-full bg-white/10 px-3 text-xs font-extrabold text-white ring-1 ring-white/15"><span className="grid h-5 w-5 place-items-center rounded-full bg-brand text-[11px] text-white">{active}</span>active {active === 1 ? 'filter' : 'filters'}</span> : null}
                    <button className="group inline-flex min-h-12 items-center gap-2 rounded-full bg-gradient-to-r from-brand to-[#FF8A5C] px-6 text-[15px] font-extrabold text-white shadow-[0_12px_28px_-10px_rgba(255,81,10,.8)] transition hover:-translate-y-0.5" type="submit">Apply filters <span aria-hidden="true" className="transition group-hover:translate-x-0.5">→</span></button>
                    <A href={`/niches/${page.data.slug}`} className="inline-flex min-h-12 items-center rounded-full px-4 text-sm font-bold text-white/60 transition hover:bg-white/10 hover:text-white">Clear all</A>
                </div>
            </div>
            <div className="relative mt-5 grid grid-cols-1 gap-3 border-t border-white/10 pt-5 min-[420px]:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 xl:grid-cols-5">
                        {fields.map(([name, label, values]) => (
                        <select key={name} className="nf-pill" name={name} aria-label={`Minimum ${label}`} defaultValue={current.get(name) || ''}>
                        <option value="">{label}</option>
                        {values.map((value) => <option key={value} value={value}>{label} {value}+</option>)}
                        </select>
                        ))}
                        <select className="nf-pill" name="price_min" aria-label="Minimum price" defaultValue={current.get('price_min') || ''}>
                            <option value="">Price from</option>
                            {[5, 8, 10, 12].map((value) => <option key={value} value={value}>From ${value.toLocaleString()}</option>)}
                        </select>
                        <select className="nf-pill" name="price_max" aria-label="Price range" defaultValue={current.get('price_max') || ''}>
                        <option value="">Price range</option>
                        {[8, 10, 12, 15].map((value) => <option key={value} value={value}>Up to ${value.toLocaleString()}</option>)}
                        </select>
                        <select className="nf-pill" name="traffic_min" aria-label="Minimum Ahrefs traffic" defaultValue={current.get('traffic_min') || ''}>
                        <option value="">Ahrefs traffic</option>
                        {trafficBands.map(([value, label]) => <option key={value} value={value}>Ahrefs {label}</option>)}
                        </select>
                        <select className="nf-pill" name="semrush_min" aria-label="Minimum Semrush traffic" defaultValue={current.get('semrush_min') || ''}>
                        <option value="">Semrush traffic</option>
                        {trafficBands.map(([value, label]) => <option key={value} value={value}>Semrush {label}</option>)}
                        </select>
                        <select className="nf-pill" name="link_type" aria-label="Link type" defaultValue={current.get('link_type') || ''}>
                        <option value="">Link type</option>
                        {['Guest post', 'Niche edit', 'Contextual', 'Text link'].map((type) => <option key={type}>{type}</option>)}
                        </select>
                        <select className="nf-pill" name="link_validity" aria-label="Link validity" defaultValue={current.get('link_validity') || ''}>
                        <option value="">Link validity</option>
                        {['Permanent', '12 months', '6 months'].map((item) => <option key={item}>{item}</option>)}
                        </select>
                        <select className="nf-pill" name="backlinks_min" aria-label="Number of backlinks" defaultValue={current.get('backlinks_min') || ''}>
                        <option value="">No. of backlinks</option>
                        {countBands.map((value) => <option key={value} value={value}>{value.toLocaleString()}+</option>)}
                        </select>
                        <select className="nf-pill" name="referring_min" aria-label="Number of referring domains" defaultValue={current.get('referring_min') || ''}>
                        <option value="">No. of referring domains</option>
                        {countBands.map((value) => <option key={value} value={value}>{value.toLocaleString()}+</option>)}
                        </select>
                        <select className="nf-pill" name="spam_max" aria-label="Spam Score" defaultValue={current.get('spam_max') || ''}>
                        <option value="">Spam Score</option>
                        {spamBands.map(([value, label]) => <option key={value} value={value}>{label}</option>)}
                        </select>
                        {[['sports', 'Sports/Gaming allowed?'], ['pharmacy', 'Pharmacy allowed?'], ['crypto', 'Crypto allowed?']].map(([name, label]) => (
                        <select key={name} className="nf-pill" name={name} aria-label={label} defaultValue={current.get(name) || ''}>
                        <option value="">{label}</option><option value="yes">Yes</option><option value="no">No</option>
                        </select>
                        ))}
                        {[['google_news', 'Google News'], ['sponsored', 'Marked as sponsored'], ['foreign_language', 'Foreign lang. allowed?']].map(([name, label]) => (
                        <select key={name} className="nf-pill" name={name} aria-label={label} defaultValue={current.get(name) || ''}>
                        <option value="">{label}</option><option value="yes">Yes</option><option value="no">No</option>
                        </select>
                        ))}
                        <select className="nf-pill" name="language" aria-label="Language" defaultValue={current.get('language') || ''}>
                        <option value="">Language</option>
                        {(page.data.languages || []).map((language) => <option key={language}>{language}</option>)}
                        </select>
                        <select className="nf-pill" name="country" aria-label="Country" defaultValue={current.get('country') || ''}>
                        <option value="">Country</option>
                        {(page.data.countries || []).map((country) => <option key={country}>{country}</option>)}
                        </select>
                        <select className="nf-pill nf-plain" name="sort" aria-label="Sort publishers" defaultValue={current.get('sort') || 'traffic_desc'}>
                        <option value="traffic_desc">Sort by Ahrefs traffic</option>
                        <option value="semrush_desc">Sort by Semrush traffic</option>
                        <option value="dr_desc">Sort by DR</option>
                        <option value="da_desc">Sort by DA</option>
                        <option value="as_desc">Sort by AS</option>
                        <option value="price_asc">Price: low to high</option>
                        <option value="price_desc">Price: high to low</option>
                        <option value="newest">Newest</option>
                        </select>
                        <select className="nf-pill nf-plain" name="per_page" aria-label="Publishers per page" defaultValue={current.get('per_page') || '20'}>
                        {[20, 25, 50, 100].map((size) => <option key={size} value={size}>{size} per page</option>)}
                        </select>
                        <select className="nf-pill nf-plain" name="view" aria-label="Change website view" defaultValue={current.get('view') || 'table'}>
                        <option value="table">Table</option>
                        <option value="cards">Cards</option>
                        </select>
            </div>
            <details className="group mt-4 relative rounded-2xl border border-dashed border-white/20 open:border-solid open:bg-white/[0.04]" open={Boolean(current.get('bulk'))}>
                <summary className="flex min-h-12 cursor-pointer list-none items-center justify-between gap-3 px-4 text-sm font-bold text-white/80 [&::-webkit-details-marker]:hidden">
                    Check a list of domains in bulk
                    <span className="grid h-7 w-7 place-items-center rounded-full bg-white/10 transition group-open:rotate-45" aria-hidden="true">+</span>
                </summary>
                <label className="block px-4 pb-4 text-sm font-bold text-white/80">Bulk domains, one per line
                    <textarea className="mt-2 min-h-24 w-full rounded-xl border border-white/15 bg-white/[0.07] p-3 text-white placeholder:text-white/40 outline-none focus:border-brand focus:ring-4 focus:ring-brand/25" name="bulk" defaultValue={current.get('bulk') || ''} placeholder="One domain per line" />
                </label>
            </details>
        </form>
    );
}
