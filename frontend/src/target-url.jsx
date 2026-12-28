import { useState } from 'react';

const COMPOUND_SUFFIXES = [
    'co.uk', 'org.uk', 'ac.uk', 'com.au', 'net.au', 'org.au',
    'co.nz', 'com.lk', 'co.in', 'com.sg', 'com.br', 'co.za', 'com.mx',
];

function needsWww(host) {
    if (host.startsWith('www.')) {
        return false;
    }

    const suffix = COMPOUND_SUFFIXES.find((item) => host.endsWith(`.${item}`));

    if (suffix) {
        return !host.slice(0, -(suffix.length + 1)).includes('.');
    }

    return host.split('.').length === 2;
}

function withWww(host) {
    if (host.startsWith('www.') || !needsWww(host)) {
        return host;
    }

    return `www.${host}`;
}

function withoutWww(host) {
    return host.startsWith('www.') ? host.slice(4) : host;
}

function targetUrlParts(value) {
    const raw = String(value || '').trim();

    if (raw === '' || /\s/.test(raw)) {
        return null;
    }

    const candidate = /^[a-z][a-z0-9+.-]*:\/\//i.test(raw) ? raw : `https://${raw}`;
    let parsed;

    try {
        parsed = new URL(candidate);
    } catch {
        return null;
    }

    const host = parsed.hostname.toLowerCase();

    if (!/^(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\.)+[a-z]{2,}$/.test(host)) {
        return null;
    }

    return {
        host,
        port: parsed.port ? `:${parsed.port}` : '',
        path: parsed.pathname === '/' ? '' : parsed.pathname,
        query: parsed.search || '',
        fragment: parsed.hash || '',
    };
}

export function formatTargetUrl(value, format = 'https') {
    const parts = targetUrlParts(value);

    if (!parts) {
        return String(value || '').trim();
    }

    const chosen = ['https', 'www', 'domain'].includes(format) ? format : 'https';
    const host = chosen === 'domain' ? withoutWww(parts.host) : withWww(parts.host);
    const tail = `${parts.path}${parts.query}${parts.fragment}`;

    if (chosen === 'https') {
        return `https://${host}${parts.port}${tail}`;
    }

    return `${host}${tail}`;
}

export function TargetUrlField({ index, defaultUrl = '', defaultFormat = 'https', error, inputClassName, labelClassName, className = '' }) {
    const [value, setValue] = useState(defaultUrl);
    const [format, setFormat] = useState(['https', 'www', 'domain'].includes(defaultFormat) ? defaultFormat : 'https');
    const parts = targetUrlParts(value);
    const formatted = formatTargetUrl(value, format);
    const inputClass = inputClassName || 'field';
    const labelClass = labelClassName || 'text-sm font-extrabold';

    return (
        <label className={`${labelClass} ${className}`.trim()}>
            Target URL *
            <input type="hidden" name={`items[${index}][target_url]`} value={parts ? formatted : value.trim()} />
            <span className="mt-1 flex flex-col gap-2 sm:flex-row">
                <input className={`${inputClass} min-w-0 flex-1 !w-auto`} value={value} required maxLength={2048} placeholder="your-site.com/page" autoComplete="url" onChange={(event) => setValue(event.target.value)} />
                <select className={`${inputClass} w-full shrink-0 sm:w-36`} name={`items[${index}][url_format]`} value={format} aria-label="URL format" onChange={(event) => setFormat(event.target.value)}>
                    <option value="https">https://</option>
                    <option value="www">www</option>
                    <option value="domain">Domain name</option>
                </select>
            </span>
            <span className="mt-1 block text-xs font-semibold text-navy/55">{value.trim() === '' ? 'Choose https://, www, or the domain name.' : parts ? `Saved as ${formatted}` : 'Enter a domain name, such as example.com/page.'}</span>
            {error ? <span className="mt-1 block text-sm font-semibold text-red-800">{error}</span> : null}
        </label>
    );
}
