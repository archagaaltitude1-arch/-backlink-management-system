import { useEffect, useLayoutEffect, useRef, useState } from 'react';
import { createPortal } from 'react-dom';
import { submitForm } from './api';

const lengthOptions = [
    { key: 'short', label: 'Short', hint: 'Article will contain 600–800 words' },
    { key: 'medium', label: 'Medium', hint: 'Article will contain 800–1,200 words' },
    { key: 'long', label: 'Long', hint: 'Article will contain 1,200–1,600 words' },
    { key: 'extra', label: 'Extra', hint: 'Article will contain 1,600–2,000 words' },
];

const titleLengthOptions = [
    { key: 'short', label: 'Short', hint: 'Title will contain 35–50 characters' },
    { key: 'medium', label: 'Medium', hint: 'Title will contain 50–65 characters' },
    { key: 'long', label: 'Long', hint: 'Title will contain 50–90 characters' },
    { key: 'extra', label: 'Extra', hint: 'Title will contain 75–100 characters' },
];

const languages = ['English', 'Spanish', 'German', 'French', 'Portuguese', 'Italian', 'Dutch'];

const writingStyles = [
    { key: 'seo-ieee', label: 'Company blog (Recommended)' },
    { key: 'seo-default', label: 'Company blog, conversational' },
    { key: 'ieee-formal', label: 'Company blog, more formal' },
];

const claudeModels = [
    { key: 'claude-sonnet-4-6', label: 'Claude Sonnet 4.6 (Best Quality)' },
    { key: 'claude-haiku-4-5-20251001', label: 'Claude Haiku 4.5 (Fastest)' },
];

function countWordsFromHtml(html) {
    const div = document.createElement('div');
    div.innerHTML = html || '';
    const text = (div.textContent || '').trim();

    if (!text) {
        return 0;
    }

    return text.split(/\s+/).filter(Boolean).length;
}

function articleBody(html) {
    return (html || '').replace(/^\s*<figure>\s*<img\b[^>]*>\s*<\/figure>/i, '');
}

export function SampleBlogStudio({ open, onClose, initial = {}, onApply, onGenerated }) {
    const [keywords, setKeywords] = useState(initial.keywords || initial.topic || '');
    const [language, setLanguage] = useState('English');
    const [length, setLength] = useState('medium');
    const [writingStyle, setWritingStyle] = useState('seo-ieee');
    const [model, setModel] = useState('claude-sonnet-4-6');
    const [titleLength, setTitleLength] = useState('long');
    const [title, setTitle] = useState(initial.topic || '');
    const [author, setAuthor] = useState('');
    const [brand, setBrand] = useState('');
    const [watermark, setWatermark] = useState(false);
    const [imageQuality, setImageQuality] = useState('medium');
    const [pending, setPending] = useState(false);
    const [error, setError] = useState('');
    const [article, setArticle] = useState(null);
    const [wordCount, setWordCount] = useState(0);
    const [copied, setCopied] = useState(false);
    const editorRef = useRef(null);

    useEffect(() => {
        if (!open) {
            return;
        }

        setError('');
        setKeywords(initial.keywords || initial.topic || '');
        setTitle(initial.topic || '');
    }, [open, initial.keywords, initial.topic, initial.hostDomain, initial.targetUrl]);

    useEffect(() => {
        if (!open) {
            return undefined;
        }

        const prev = document.body.style.overflow;
        document.body.style.overflow = 'hidden';

        function onKeyDown(event) {
            if (event.key === 'Escape') {
                onClose?.();
            }
        }

        document.addEventListener('keydown', onKeyDown);

        return () => {
            document.body.style.overflow = prev;
            document.removeEventListener('keydown', onKeyDown);
        };
    }, [open, onClose]);

    useLayoutEffect(() => {
        const editor = editorRef.current;

        if (!editor || !article?.html || pending) {
            return;
        }

        editor.innerHTML = articleBody(article.html);
        setWordCount(countWordsFromHtml(article.html));
    }, [article, pending]);

    if (!open) {
        return null;
    }

    const currentLength = lengthOptions.find((item) => item.key === length) || lengthOptions[1];
    const currentTitleLength = titleLengthOptions.find((item) => item.key === titleLength) || titleLengthOptions[2];

    async function handleGenerate(event) {
        event.preventDefault();
        event.stopPropagation();
        setError('');

        if (!keywords.trim()) {
            setError('Enter at least one primary keyword (separate additional LSI keywords with commas).');

            return;
        }

        setPending(true);

        try {
            const payload = await submitForm('/api/sample-blog/generate', 'POST', {
                keywords: keywords.trim(),
                language,
                length,
                writing_style: writingStyle,
                title_length: titleLength,
                title: title.trim() || null,
                author: author.trim() || null,
                brand: brand.trim() || null,
                model,
                target_url: initial.targetUrl || null,
                anchor_text: initial.anchorText || null,
                host_domain: initial.hostDomain || null,
                niche: initial.niche || null,
                image_mode: 'free',
                watermark,
                image_quality: imageQuality,
            });

            if (payload?.article) {
                setArticle(payload.article);
                onGenerated?.(payload.article);
            } else {
                const msg = Object.values(payload?.errors || {}).flat()[0] || payload?.message || 'Could not generate the sample blog. Please try again.';
                setError(msg);
            }
        } catch (failure) {
            const msg = Object.values(failure?.payload?.errors || {}).flat()[0]
                || failure?.payload?.message
                || failure?.message
                || 'Could not generate the sample blog. Please try again.';
            setError(msg);
        } finally {
            setPending(false);
        }
    }

    function formatDoc(command, value = null) {
        editorRef.current?.focus();
        document.execCommand(command, false, value);
        if (editorRef.current) {
            setWordCount(countWordsFromHtml(editorRef.current.innerHTML));
        }
    }

    function currentHtml() {
        const body = editorRef.current?.innerHTML || articleBody(article?.html || '');

        if (!article?.image_url || /<img\b/i.test(body)) {
            return body;
        }

        const alt = String(article.image_alt || '').replace(/&/g, '&amp;').replace(/"/g, '&quot;').replace(/</g, '&lt;');
        const src = String(article.image_url).replace(/"/g, '');

        return `<figure><img src="${src}" alt="${alt}"></figure>${body}`;
    }

    function handleCopyHtml() {
        const html = currentHtml();
        if (!html) {
            return;
        }
        navigator.clipboard?.writeText(html);
        setCopied(true);
        window.setTimeout(() => setCopied(false), 1800);
    }

    function handleDownload() {
        const html = currentHtml();
        if (!html) {
            return;
        }

        const docTitle = article?.title || title || 'sample-seo-article';
        const slug = docTitle.toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, '') || 'sample-article';
        const fullHtml = `<!DOCTYPE html>\n<html lang="en">\n<head>\n<meta charset="UTF-8" />\n<title>${docTitle.replace(/</g, '&lt;')}</title>\n<meta name="description" content="${(article?.meta_description || '').replace(/"/g, '&quot;')}" />\n<link rel="preconnect" href="https://fonts.bunny.net" />\n<link href="https://fonts.bunny.net/css?family=dm-sans:400,600,700&display=swap" rel="stylesheet" />\n<style>body{font-family:"DM Sans",ui-sans-serif,system-ui,sans-serif;max-width:760px;margin:48px auto;padding:0 24px;color:#1a1a1a;font-size:17px;font-weight:400;line-height:1.75}h1,h2,h3,p,li,td,th{font-family:"DM Sans",ui-sans-serif,system-ui,sans-serif;letter-spacing:0}h1{margin:0 0 .85rem;font-size:1.75rem;font-weight:700;line-height:1.3}h2{margin:2.5rem 0 .85rem;font-size:1.3rem;font-weight:600;line-height:1.4}h3{margin:1.65rem 0 .45rem;font-size:1.0625rem;font-weight:600;line-height:1.45}p{margin:0 0 1.15rem}h1+p{margin-bottom:1.6rem;color:#5c6570;font-size:.9375rem}a{color:#D63A10;font-weight:600}img{width:100%;aspect-ratio:2/1;object-fit:cover;object-position:center;border-radius:12px}figure{margin:0 0 1.75rem}.blog-table{margin:1.85rem 0 2rem;overflow-x:auto;border:1px solid #E3E5E8;border-radius:14px}table{width:100%;min-width:40rem;border-collapse:collapse;font-size:.9375rem;line-height:1.55}.blog-table table{margin:0}th,td{padding:.95rem 1.1rem;text-align:left;vertical-align:top}thead th{background:#111;color:#fff;font-weight:600;font-size:.8125rem}tbody td{border-top:1px solid #E6E8EB}tbody td:first-child{font-weight:600;width:28%}tbody tr:nth-child(even) td{background:#F7F8FA}</style>\n</head>\n<body>\n${html}\n</body>\n</html>`;
        const blob = new Blob([fullHtml], { type: 'text/html;charset=utf-8' });
        const url = URL.createObjectURL(blob);
        const link = document.createElement('a');
        link.href = url;
        link.download = `${slug}.html`;
        document.body.appendChild(link);
        link.click();
        link.remove();
        URL.revokeObjectURL(url);
    }

    function handleApplyToCheckout() {
        if (!article) {
            return;
        }

        const html = currentHtml();
        const div = document.createElement('div');
        div.innerHTML = html;
        const headings = [...div.querySelectorAll('h2')].map((node) => node.textContent?.trim()).filter(Boolean);
        const summary = [
            `Approved AI Sample Title: ${article.title}`,
            article.meta_title ? `Meta Title: ${article.meta_title}` : null,
            article.slug ? `URL slug: ${article.slug}` : null,
            article.meta_description ? `Meta Description: ${article.meta_description}` : null,
            article.secondary_keywords?.length ? `Related keywords: ${article.secondary_keywords.join(', ')}` : null,
            headings.length ? `Suggested Structure: ${headings.join(' | ')}` : null,
            `Style: ${writingStyles.find((s) => s.key === writingStyle)?.label || writingStyle} (${wordCount} words)`,
        ].filter(Boolean).join('\n');

        onApply?.({
            title: article.title,
            keywords,
            summary,
            html,
        });
        onClose?.();
    }

    const compliance = article?.compliance || null;
    const hasContext = Boolean(initial.hostDomain || initial.niche || initial.targetUrl || initial.anchorText);
    const publisherLabel = [initial.hostDomain, initial.niche].filter(Boolean).join(' · ');

    const modal = (
        <div
            className="fixed inset-0 z-[110] flex items-center justify-center bg-slate-950/60 p-2 backdrop-blur-xs sm:p-4"
            role="dialog"
            aria-modal="true"
            aria-labelledby="ai-blog-studio-title"
            onClick={(event) => {
                if (event.target === event.currentTarget) {
                    onClose?.();
                }
            }}
            onSubmit={(event) => event.stopPropagation()}
        >
            <div className="flex h-[94dvh] w-full max-w-[1380px] flex-col overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-2xl lg:flex-row">
                {/* Left Configuration Sidebar matching the attached template */}
                <form onSubmit={handleGenerate} className="flex min-h-0 w-full max-h-[46%] shrink flex-col overflow-hidden border-b border-slate-200 bg-white lg:max-h-full lg:w-[370px] lg:shrink-0 lg:border-r lg:border-b-0">
                    <div className="flex items-center justify-between border-b border-slate-100 px-5 py-4">
                        <h2 id="ai-blog-studio-title" className="text-sm font-extrabold tracking-[0.04em] text-slate-900 uppercase">Company Blog</h2>
                        <button type="button" onClick={onClose} className="inline-flex cursor-pointer items-center gap-1 text-xs font-semibold text-[#FF4917] transition hover:text-[#D63A10]">
                            <span aria-hidden="true">‹</span> Go back
                        </button>
                    </div>

                    <div className="min-h-0 flex-1 space-y-5 overflow-y-auto px-5 py-4">
                        {hasContext ? (
                            <div className="rounded-lg border border-slate-200/80 bg-slate-50 px-3 py-2 text-[11px] text-slate-600 space-y-0.5">
                                <p className="font-bold text-slate-800">Checkout Context Attached</p>
                                {initial.hostDomain ? <p className="truncate">Host: <span className="font-semibold text-slate-800">{initial.hostDomain}</span></p> : null}
                                {initial.niche ? <p className="truncate">Niche: <span className="font-semibold text-slate-800">{initial.niche}</span></p> : null}
                                {initial.targetUrl ? <p className="truncate">Backlink: <span className="font-semibold text-[#D63A10]">{initial.targetUrl}</span></p> : null}
                                {initial.anchorText ? <p className="truncate">Anchor: <span className="font-semibold text-slate-800">{initial.anchorText}</span></p> : null}
                            </div>
                        ) : null}
                        <div>
                            <label htmlFor="ai-keywords" className="block text-xs font-bold text-slate-800">Keywords</label>
                            <p className="mt-0.5 text-[11px] text-slate-500">The first keyword is the <span className="font-semibold text-[#D63A10]">primary</span> one. Separate keywords with comma.</p>
                            <input
                                id="ai-keywords"
                                type="text"
                                required
                                value={keywords}
                                onChange={(e) => setKeywords(e.target.value)}
                                placeholder="e.g. cloud security architecture, zero trust, IAM"
                                className="mt-2 h-10 w-full rounded-lg border border-slate-200 bg-slate-50/70 px-3 text-xs font-medium text-slate-900 outline-none transition focus:border-[#FF4917] focus:bg-white focus:ring-2 focus:ring-[#FF4917]/15"
                            />
                        </div>

                        <div>
                            <label htmlFor="ai-language" className="block text-xs font-bold text-slate-800">Content Language</label>
                            <p className="mt-0.5 text-[11px] text-slate-500">We suggest the language of inputs matches Content Language.</p>
                            <select
                                id="ai-language"
                                value={language}
                                onChange={(e) => setLanguage(e.target.value)}
                                className="mt-2 h-10 w-full rounded-lg border border-slate-200 bg-slate-50/70 px-3 text-xs font-semibold text-slate-800 outline-none transition focus:border-[#FF4917] focus:bg-white"
                            >
                                {languages.map((lang) => <option key={lang} value={lang}>{lang}</option>)}
                            </select>
                        </div>

                        <div>
                            <p className="text-xs font-bold text-slate-800">Content Length</p>
                            <p className="mt-0.5 text-[11px] text-slate-500">{currentLength.hint}</p>
                            <div className="mt-2 grid grid-cols-4 gap-1.5">
                                {lengthOptions.map((option) => (
                                    <button
                                        key={option.key}
                                        type="button"
                                        onClick={() => setLength(option.key)}
                                        className={`h-8 cursor-pointer rounded-md border text-xs font-semibold transition ${length === option.key ? 'border-[#FF4917] bg-[#FF4917] text-white shadow-xs' : 'border-slate-200 bg-white text-slate-600 hover:border-slate-300 hover:bg-slate-50'}`}
                                    >
                                        {option.label}
                                    </button>
                                ))}
                            </div>
                        </div>

                        <div>
                            <label htmlFor="ai-style" className="block text-xs font-bold text-slate-800">Writing Style</label>
                            <p className="mt-0.5 text-[11px] text-slate-500">Same structure: practical sections, a comparison table, challenges, and an FAQ.</p>
                            <select
                                id="ai-style"
                                value={writingStyle}
                                onChange={(e) => setWritingStyle(e.target.value)}
                                className="mt-2 h-10 w-full rounded-lg border border-slate-200 bg-slate-50/70 px-3 text-xs font-semibold text-slate-800 outline-none transition focus:border-[#FF4917] focus:bg-white"
                            >
                                {writingStyles.map((item) => <option key={item.key} value={item.key}>{item.label}</option>)}
                            </select>
                        </div>

                        <div>
                            <label htmlFor="ai-model" className="block text-xs font-bold text-slate-800">Anthropic Claude Model</label>
                            <select
                                id="ai-model"
                                value={model}
                                onChange={(e) => setModel(e.target.value)}
                                className="mt-1.5 h-10 w-full rounded-lg border border-slate-200 bg-slate-50/70 px-3 text-xs font-semibold text-slate-800 outline-none transition focus:border-[#FF4917] focus:bg-white"
                            >
                                {claudeModels.map((item) => <option key={item.key} value={item.key}>{item.label}</option>)}
                            </select>
                        </div>

                        <div>
                            <p className="text-xs font-bold text-slate-800">Title Length</p>
                            <p className="mt-0.5 text-[11px] text-slate-500">{currentTitleLength.hint}</p>
                            <div className="mt-2 grid grid-cols-4 gap-1.5">
                                {titleLengthOptions.map((option) => (
                                    <button
                                        key={option.key}
                                        type="button"
                                        onClick={() => setTitleLength(option.key)}
                                        className={`h-8 cursor-pointer rounded-md border text-xs font-semibold transition ${titleLength === option.key ? 'border-[#FF4917] bg-[#FF4917] text-white shadow-xs' : 'border-slate-200 bg-white text-slate-600 hover:border-slate-300 hover:bg-slate-50'}`}
                                    >
                                        {option.label}
                                    </button>
                                ))}
                            </div>
                        </div>

                        <div>
                            <label htmlFor="ai-title" className="block text-xs font-bold text-slate-800">Title <span className="font-normal text-slate-400">(Optional)</span></label>
                            <input
                                id="ai-title"
                                type="text"
                                value={title}
                                onChange={(e) => setTitle(e.target.value)}
                                placeholder="Leave blank to let Claude write an editorial headline"
                                className="mt-1.5 h-10 w-full rounded-lg border border-slate-200 bg-slate-50/70 px-3 text-xs font-medium text-slate-900 outline-none transition focus:border-[#FF4917] focus:bg-white focus:ring-2 focus:ring-[#FF4917]/15"
                            />
                        </div>

                        <div>
                            <label htmlFor="ai-author" className="block text-xs font-bold text-slate-800">Author <span className="font-normal text-slate-400">(Optional)</span></label>
                            <input
                                id="ai-author"
                                type="text"
                                value={author}
                                maxLength={80}
                                onChange={(e) => setAuthor(e.target.value)}
                                placeholder="Michael K. Perez"
                                className="mt-1.5 h-10 w-full rounded-lg border border-slate-200 bg-slate-50/70 px-3 text-xs font-medium text-slate-900 outline-none transition focus:border-[#FF4917] focus:bg-white focus:ring-2 focus:ring-[#FF4917]/15"
                            />
                        </div>

                        <div>
                            <label htmlFor="ai-brand" className="block text-xs font-bold text-slate-800">Company or product <span className="font-normal text-slate-400">(Optional)</span></label>
                            <p className="mt-0.5 text-[11px] text-slate-500">Mentioned once, as an example of the architecture. Not a sales pitch.</p>
                            <input
                                id="ai-brand"
                                type="text"
                                value={brand}
                                maxLength={80}
                                onChange={(e) => setBrand(e.target.value)}
                                placeholder="Aerbix"
                                className="mt-1.5 h-10 w-full rounded-lg border border-slate-200 bg-slate-50/70 px-3 text-xs font-medium text-slate-900 outline-none transition focus:border-[#FF4917] focus:bg-white focus:ring-2 focus:ring-[#FF4917]/15"
                            />
                        </div>

                        <div className="space-y-2 border-t border-slate-100 pt-4">
                            <p className="text-xs font-bold text-slate-800">Header photo</p>
                            <p className="text-[11px] text-slate-500">A real related photograph is placed at the top of the article.</p>
                            <label className="flex cursor-pointer items-center gap-2 text-xs text-slate-600">
                                <input type="checkbox" checked={watermark} onChange={(e) => setWatermark(e.target.checked)} className="rounded accent-[#FF4917]" />
                                Add a watermark to the image
                            </label>
                            <div className="flex items-center gap-3 pt-1 text-[11px] text-slate-600">
                                <span className="font-semibold text-slate-700">Quality:</span>
                                {['low', 'medium', 'high'].map((q) => (
                                    <label key={q} className="flex cursor-pointer items-center gap-1 capitalize">
                                        <input type="radio" name="image_quality" value={q} checked={imageQuality === q} onChange={() => setImageQuality(q)} className="accent-[#FF4917]" />
                                        {q}
                                    </label>
                                ))}
                            </div>
                        </div>

                        {error ? (
                            <p className="rounded-lg border border-rose-200 bg-rose-50 px-3 py-2.5 text-xs font-semibold text-rose-700" role="alert">{error}</p>
                        ) : null}
                    </div>

                    <div className="border-t border-slate-100 bg-white px-5 py-3.5">
                        <button
                            type="submit"
                            disabled={pending}
                            className="inline-flex h-10 w-full cursor-pointer items-center justify-center gap-2 rounded-lg bg-[#FF4917] px-4 text-xs font-bold tracking-wide text-white shadow-sm transition hover:bg-[#D63A10] disabled:cursor-not-allowed disabled:opacity-60"
                        >
                            {pending ? 'Generating with Claude…' : 'Generate'}
                        </button>
                    </div>
                </form>

                {/* Right Rich Preview & Editor Pane */}
                <div className="flex min-h-0 flex-1 flex-col bg-[#FAFBFC]">
                    {/* Editor Formatting Toolbar */}
                    <div className="flex flex-wrap items-center gap-1 border-b border-slate-200 bg-white px-4 py-2.5 text-xs text-slate-600">
                        {[
                            ['B', 'bold', null, 'font-bold'],
                            ['I', 'italic', null, 'italic'],
                            ['U', 'underline', null, 'underline'],
                            ['H1', 'formatBlock', 'h1', 'font-bold'],
                            ['H2', 'formatBlock', 'h2', 'font-bold'],
                            ['H3', 'formatBlock', 'h3', 'font-bold'],
                            ['• List', 'insertUnorderedList', null, ''],
                            ['1. List', 'insertOrderedList', null, ''],
                        ].map(([label, cmd, val, cls]) => (
                            <button
                                key={label}
                                type="button"
                                onClick={() => formatDoc(cmd, val)}
                                className={`h-7 cursor-pointer rounded-md px-2 text-xs text-slate-700 transition hover:bg-slate-100 ${cls}`}
                            >
                                {label}
                            </button>
                        ))}
                        {article?.model ? (
                            <span className="ml-auto rounded-full bg-slate-100 px-2.5 py-1 text-[11px] font-semibold text-slate-600">
                                {article.model === 'free-sample' ? 'Free sample' : article.model.includes('haiku') ? 'Claude Haiku 4.5' : 'Claude Sonnet 4.6'}
                            </span>
                        ) : null}
                    </div>

                    {/* Article Canvas */}
                    <div className="flex-1 overflow-y-auto px-5 py-6 sm:px-10">
                        {!article && !pending ? (
                            <div className="mx-auto flex h-full max-w-xl flex-col items-center justify-center text-center">
                                <div className="grid size-14 place-items-center rounded-2xl bg-[#FFF1EC] text-2xl text-[#FF4917] ring-1 ring-[#FF4917]/20" aria-hidden="true">✦</div>
                                <h3 className="mt-4 font-display text-xl font-bold text-slate-900">Preview a company blog before checkout</h3>
                                <p className="mt-2 text-sm leading-6 text-slate-500">Enter a primary keyword and related terms, then click <strong className="text-slate-800">Generate</strong>. Claude drafts the article for {publisherLabel || 'this publisher'}, with one suitable header photograph, practical sections, a comparison table, and an FAQ.</p>
                                <div className="mt-5 flex flex-wrap justify-center gap-2 text-[11px] font-semibold text-slate-600">
                                    {['Real header photo', 'Practical ways', 'Comparison table', 'Challenges', 'FAQ'].map((tag) => (
                                        <span key={tag} className="rounded-full border border-slate-200 bg-white px-3 py-1">{tag}</span>
                                    ))}
                                </div>
                            </div>
                        ) : pending ? (
                            <div className="mx-auto flex h-full max-w-lg flex-col items-center justify-center text-center">
                                <div className="h-10 w-10 animate-spin rounded-full border-3 border-slate-200 border-t-[#FF4917]" aria-hidden="true" />
                                <p className="mt-4 text-sm font-bold text-slate-900">Writing your company blog with Claude…</p>
                                <p className="mt-1 text-xs text-slate-500">Finding one suitable header photo, then drafting the comparison table, challenges, and FAQ.</p>
                            </div>
                        ) : (
                            <div className="mx-auto max-w-[780px] space-y-5">
                                {publisherLabel ? <p className="text-xs font-semibold tracking-wide text-slate-500 uppercase">{publisherLabel}</p> : null}
                                {article.image_url ? (
                                    <figure className="overflow-hidden rounded-2xl border border-slate-200/80 bg-slate-100">
                                        <img src={article.image_url} alt={article.image_alt || ''} className="aspect-[2/1] w-full object-cover object-center" />
                                        <figcaption className="flex items-center justify-between gap-3 bg-white px-3 py-2 text-[11px] text-slate-500">
                                            <span>{article.image_credit || article.image_alt}</span>
                                            {watermark ? (
                                                <span className="rounded-md bg-slate-900/80 px-2 py-1 text-[10px] font-bold tracking-wider text-white uppercase">LinksBee Preview</span>
                                            ) : null}
                                        </figcaption>
                                    </figure>
                                ) : null}

                                {/* Meta Description & Live SEO/IEEE Compliance Strip */}
                                <div className="rounded-xl border border-slate-200 bg-white p-4 shadow-2xs">
                                    {article.meta_title ? <p className="text-sm font-semibold text-slate-900">{article.meta_title}</p> : null}
                                    {article.slug ? <p className="mt-1 font-mono text-[11px] text-slate-500">{article.slug}</p> : null}
                                    <div className="mt-3 flex flex-wrap items-center justify-between gap-2">
                                        <span className="text-[11px] font-bold tracking-wider text-slate-500 uppercase">Meta Description</span>
                                        <span className={`rounded-full px-2 py-0.5 text-[11px] font-semibold ${compliance?.meta_ok ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-700'}`}>
                                            {compliance?.meta_length ?? article.meta_description?.length ?? 0} chars (target 140–165)
                                        </span>
                                    </div>
                                    <p className="mt-1.5 text-xs leading-5 text-slate-700">{article.meta_description}</p>
                                    <div className="mt-3 flex flex-wrap gap-1.5 border-t border-slate-100 pt-3 text-[11px] font-semibold">
                                        <span className={`rounded-md px-2 py-0.5 ${compliance?.word_count_ok ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-700'}`}>
                                            {compliance?.word_count_ok ? '✓' : '•'} {wordCount.toLocaleString()} Words
                                        </span>
                                        <span className={`rounded-md px-2 py-0.5 ${compliance?.has_h1 && compliance?.has_subheadings ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-600'}`}>✓ H1 + H2/H3 Structure</span>
                                        <span className={`rounded-md px-2 py-0.5 ${compliance?.has_table ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-600'}`}>{compliance?.has_table ? '✓' : '•'} Comparison table</span>
                                        <span className={`rounded-md px-2 py-0.5 ${compliance?.has_faq ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-600'}`}>{compliance?.has_faq ? '✓' : '•'} FAQ</span>
                                        <span className={`rounded-md px-2 py-0.5 ${compliance?.has_image ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-600'}`}>{compliance?.has_image ? '✓' : '•'} Header photo</span>
                                        {compliance?.link_count > 0 ? (
                                            <span className="rounded-md bg-emerald-50 px-2 py-0.5 text-emerald-700">✓ {compliance.link_count} {compliance.link_count === 1 ? 'Link' : 'Links'}</span>
                                        ) : null}
                                        <span className="rounded-md bg-sky-50 px-2 py-0.5 text-sky-700">Primary: {article.primary_keyword}</span>
                                        {(article.secondary_keywords || []).slice(0, 4).map((kw) => (
                                            <span key={kw} className="rounded-md bg-slate-100 px-2 py-0.5 text-slate-600">Related: {kw}</span>
                                        ))}
                                    </div>
                                </div>

                                {/* Editable Rich Article Body */}
                                <div
                                    ref={editorRef}
                                    contentEditable
                                    suppressContentEditableWarning
                                    onInput={(e) => setWordCount(countWordsFromHtml(e.currentTarget.innerHTML))}
                                    className="sample-blog-prose rounded-2xl border border-slate-200/80 bg-white px-6 py-8 shadow-2xs outline-none focus:border-[#FF4917]/50 sm:px-10 sm:py-10"
                                />
                            </div>
                        )}
                    </div>

                    {/* Bottom Action Bar matching template */}
                    <div className="flex flex-wrap items-center justify-between gap-3 border-t border-slate-200 bg-white px-5 py-3">
                        <p className="text-xs font-bold text-slate-700 tabular-nums">{wordCount.toLocaleString()} Words</p>
                        <div className="flex flex-wrap items-center gap-2">
                            <button
                                type="button"
                                disabled={!article}
                                onClick={handleCopyHtml}
                                className="inline-flex h-9 cursor-pointer items-center rounded-lg border border-slate-200 bg-white px-3.5 text-xs font-semibold text-slate-700 transition hover:bg-slate-50 disabled:cursor-not-allowed disabled:opacity-50"
                            >
                                {copied ? 'Copied HTML' : 'Copy HTML'}
                            </button>
                            {onApply ? (
                                <button
                                    type="button"
                                    disabled={!article}
                                    onClick={handleApplyToCheckout}
                                    className="inline-flex h-9 cursor-pointer items-center rounded-lg bg-[#0284C7] px-3.5 text-xs font-bold text-white transition hover:bg-[#0369A1] disabled:cursor-not-allowed disabled:opacity-50"
                                >
                                    Use in Checkout
                                </button>
                            ) : null}
                            <button
                                type="button"
                                disabled={!article}
                                onClick={handleDownload}
                                className="inline-flex h-9 cursor-pointer items-center rounded-lg bg-[#FF4917] px-4 text-xs font-bold text-white transition hover:bg-[#D63A10] disabled:cursor-not-allowed disabled:opacity-50"
                            >
                                Download
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    );

    return createPortal(modal, document.body);
}
