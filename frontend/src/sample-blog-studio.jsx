import { useEffect, useRef, useState } from 'react';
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
    { key: 'seo-ieee', label: 'SEO + IEEE-Friendly (Recommended)' },
    { key: 'seo-default', label: 'SEO-Friendly (LSI Default)' },
    { key: 'ieee-formal', label: 'IEEE Technical & Formal' },
];

const claudeModels = [
    { key: 'claude-sonnet-4-20250514', label: 'Claude Sonnet 4 (Best Quality)' },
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

export function SampleBlogStudio({ open, onClose, initial = {}, onApply, onGenerated }) {
    const [keywords, setKeywords] = useState(initial.keywords || initial.topic || '');
    const [language, setLanguage] = useState('English');
    const [length, setLength] = useState('medium');
    const [writingStyle, setWritingStyle] = useState('seo-ieee');
    const [model, setModel] = useState('claude-sonnet-4-20250514');
    const [titleLength, setTitleLength] = useState('long');
    const [title, setTitle] = useState(initial.topic || '');
    const [imageMode, setImageMode] = useState('ai');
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

    useEffect(() => {
        if (editorRef.current && article?.html) {
            editorRef.current.innerHTML = article.html;
            setWordCount(countWordsFromHtml(article.html));
        }
    }, [article]);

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
                model,
                target_url: initial.targetUrl || null,
                anchor_text: initial.anchorText || null,
                host_domain: initial.hostDomain || null,
                image_mode: imageMode,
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
        return editorRef.current?.innerHTML || article?.html || '';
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
        const fullHtml = `<!DOCTYPE html>\n<html lang="en">\n<head>\n<meta charset="UTF-8" />\n<title>${docTitle.replace(/</g, '&lt;')}</title>\n<meta name="description" content="${(article?.meta_description || '').replace(/"/g, '&quot;')}" />\n<style>body{font-family:system-ui,-apple-system,sans-serif;max-width:780px;margin:40px auto;padding:0 20px;line-height:1.7;color:#111827}h1{font-size:2rem;line-height:1.2}h2{margin-top:2rem;font-size:1.35rem}h3{margin-top:1.4rem;font-size:1.1rem}a{color:#D63A10}</style>\n</head>\n<body>\n${html}\n</body>\n</html>`;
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
            article.meta_description ? `Meta Description: ${article.meta_description}` : null,
            article.secondary_keywords?.length ? `LSI Keywords: ${article.secondary_keywords.join(', ')}` : null,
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
    const hasContext = Boolean(initial.hostDomain || initial.targetUrl || initial.anchorText);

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
                <form onSubmit={handleGenerate} className="flex w-full shrink-0 flex-col border-b border-slate-200 bg-white lg:w-[370px] lg:border-r lg:border-b-0">
                    <div className="flex items-center justify-between border-b border-slate-100 px-5 py-4">
                        <h2 id="ai-blog-studio-title" className="text-sm font-extrabold tracking-[0.04em] text-slate-900 uppercase">SEO-Friendly Article</h2>
                        <button type="button" onClick={onClose} className="inline-flex cursor-pointer items-center gap-1 text-xs font-semibold text-[#FF4917] transition hover:text-[#D63A10]">
                            <span aria-hidden="true">‹</span> Go back
                        </button>
                    </div>

                    <div className="flex-1 space-y-5 overflow-y-auto px-5 py-4">
                        {hasContext ? (
                            <div className="rounded-lg border border-slate-200/80 bg-slate-50 px-3 py-2 text-[11px] text-slate-600 space-y-0.5">
                                <p className="font-bold text-slate-800">Checkout Context Attached</p>
                                {initial.hostDomain ? <p className="truncate">Host: <span className="font-semibold text-slate-800">{initial.hostDomain}</span></p> : null}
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
                            <p className="mt-0.5 text-[11px] text-slate-500">Choose LSI SEO &amp; IEEE-friendly editorial rigor.</p>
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
                                placeholder="Leave blank to let Claude craft an SEO title"
                                className="mt-1.5 h-10 w-full rounded-lg border border-slate-200 bg-slate-50/70 px-3 text-xs font-medium text-slate-900 outline-none transition focus:border-[#FF4917] focus:bg-white focus:ring-2 focus:ring-[#FF4917]/15"
                            />
                        </div>

                        <div className="space-y-2 border-t border-slate-100 pt-4">
                            <p className="text-xs font-bold text-slate-800">Image</p>
                            <p className="text-[11px] text-slate-500">Copyright-safe editorial header preview for your sample blog.</p>
                            <label className="flex cursor-pointer items-center gap-2 text-xs text-slate-700">
                                <input type="radio" name="image_mode" value="free" checked={imageMode === 'free'} onChange={() => setImageMode('free')} className="accent-[#FF4917]" />
                                Find an image related with article <span className="text-slate-400">(Free)</span>
                            </label>
                            <label className="flex cursor-pointer items-center gap-2 text-xs text-slate-700">
                                <input type="radio" name="image_mode" value="ai" checked={imageMode === 'ai'} onChange={() => setImageMode('ai')} className="accent-[#FF4917]" />
                                Generate an editorial header visual
                            </label>
                            <label className="ml-5 flex cursor-pointer items-center gap-2 text-xs text-slate-600">
                                <input type="checkbox" checked={watermark} onChange={(e) => setWatermark(e.target.checked)} className="rounded accent-[#FF4917]" />
                                Add a watermark to the image
                            </label>
                            <div className="ml-5 flex items-center gap-3 pt-1 text-[11px] text-slate-600">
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
                                {article.model === 'free-sample' ? 'Free sample' : article.model.includes('haiku') ? 'Claude Haiku 4.5' : 'Claude Sonnet 4'}
                            </span>
                        ) : null}
                    </div>

                    {/* Article Canvas */}
                    <div className="flex-1 overflow-y-auto px-5 py-6 sm:px-10">
                        {!article && !pending ? (
                            <div className="mx-auto flex h-full max-w-xl flex-col items-center justify-center text-center">
                                <div className="grid size-14 place-items-center rounded-2xl bg-[#FFF1EC] text-2xl text-[#FF4917] ring-1 ring-[#FF4917]/20" aria-hidden="true">✦</div>
                                <h3 className="mt-4 font-display text-xl font-bold text-slate-900">Preview your LSI &amp; IEEE-ready guest post before checkout</h3>
                                <p className="mt-2 text-sm leading-6 text-slate-500">Enter your primary keyword and optional LSI terms on the left, then click <strong className="text-slate-800">Generate</strong>. Claude will draft an 800–1,200 word structured sample with H1/H2/H3 headings, meta description, contextual backlinks, and IEEE [1][2][3] citations.</p>
                                <div className="mt-5 flex flex-wrap justify-center gap-2 text-[11px] font-semibold text-slate-600">
                                    {['800–1,200 words', '1 Primary + 3–5 LSI Keywords', 'Formal IEEE [1][2][3] Citations', '150–160 Char Meta', '2–4 Sentence Paragraphs'].map((tag) => (
                                        <span key={tag} className="rounded-full border border-slate-200 bg-white px-3 py-1">{tag}</span>
                                    ))}
                                </div>
                            </div>
                        ) : pending ? (
                            <div className="mx-auto flex h-full max-w-lg flex-col items-center justify-center text-center">
                                <div className="h-10 w-10 animate-spin rounded-full border-3 border-slate-200 border-t-[#FF4917]" aria-hidden="true" />
                                <p className="mt-4 text-sm font-bold text-slate-900">Writing your SEO + IEEE sample blog with Claude…</p>
                                <p className="mt-1 text-xs text-slate-500">Structuring H1/H2/H3 headings, natural LSI keywords, contextual backlinks, and numbered IEEE references.</p>
                            </div>
                        ) : (
                            <div className="mx-auto max-w-[780px] space-y-5">
                                {/* Editorial Header Visual matching template */}
                                <div className="relative overflow-hidden rounded-2xl border border-slate-200/80 bg-[linear-gradient(135deg,#F8FAFC_0%,#EEF3F8_100%)] p-6 text-center">
                                    <svg viewBox="0 0 640 170" className="mx-auto h-36 w-full max-w-[520px]" fill="none" aria-hidden="true">
                                        <rect x="190" y="14" width="145" height="90" rx="10" fill="#FFFFFF" stroke="#CBD5E1" strokeWidth="2" />
                                        <rect x="206" y="30" width="84" height="8" rx="4" fill="#FF4917" fillOpacity="0.85" />
                                        <rect x="206" y="48" width="112" height="6" rx="3" fill="#CBD5E1" />
                                        <rect x="206" y="62" width="96" height="6" rx="3" fill="#E2E8F0" />
                                        <rect x="206" y="76" width="64" height="6" rx="3" fill="#E2E8F0" />
                                        <circle cx="386" cy="58" r="34" fill="#FFF1EC" stroke="#FF4917" strokeWidth="2.5" />
                                        <circle cx="386" cy="58" r="18" fill="#FFFFFF" stroke="#1E293B" strokeWidth="2" />
                                        <line x1="410" y1="82" x2="432" y2="104" stroke="#1E293B" strokeWidth="4" strokeLinecap="round" />
                                        <rect x="175" y="122" width="290" height="32" rx="16" fill="#FFFFFF" stroke="#CBD5E1" strokeWidth="1.5" />
                                        <circle cx="198" cy="138" r="6" stroke="#64748B" strokeWidth="2" />
                                        <line x1="202" y1="142" x2="207" y2="147" stroke="#64748B" strokeWidth="2" strokeLinecap="round" />
                                        <rect x="220" y="135" width="150" height="6" rx="3" fill="#94A3B8" fillOpacity="0.6" />
                                    </svg>
                                    <p className="mt-2 text-xs font-medium text-slate-500">{article.image_caption}</p>
                                    {watermark ? (
                                        <span className="absolute right-3 bottom-3 rounded-md bg-slate-900/75 px-2.5 py-1 text-[10px] font-bold tracking-wider text-white uppercase">LinksBee Preview</span>
                                    ) : null}
                                </div>

                                {/* Meta Description & Live SEO/IEEE Compliance Strip */}
                                <div className="rounded-xl border border-slate-200 bg-white p-4 shadow-2xs">
                                    <div className="flex flex-wrap items-center justify-between gap-2">
                                        <span className="text-[11px] font-bold tracking-wider text-slate-500 uppercase">Meta Description</span>
                                        <span className={`rounded-full px-2 py-0.5 text-[11px] font-semibold ${compliance?.meta_ok ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-700'}`}>
                                            {compliance?.meta_length ?? article.meta_description?.length ?? 0} chars (target 150–160)
                                        </span>
                                    </div>
                                    <p className="mt-1.5 text-xs leading-5 text-slate-700">{article.meta_description}</p>
                                    <div className="mt-3 flex flex-wrap gap-1.5 border-t border-slate-100 pt-3 text-[11px] font-semibold">
                                        <span className={`rounded-md px-2 py-0.5 ${compliance?.word_count_ok ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-700'}`}>
                                            {compliance?.word_count_ok ? '✓' : '•'} {wordCount.toLocaleString()} Words
                                        </span>
                                        <span className={`rounded-md px-2 py-0.5 ${compliance?.has_h1 && compliance?.has_subheadings ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-600'}`}>✓ H1 + H2/H3 Structure</span>
                                        <span className={`rounded-md px-2 py-0.5 ${compliance?.has_ieee_citations ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-600'}`}>✓ IEEE [1][2][3] Citations</span>
                                        {compliance?.link_count > 0 ? (
                                            <span className="rounded-md bg-emerald-50 px-2 py-0.5 text-emerald-700">✓ {compliance.link_count} {compliance.link_count === 1 ? 'Link' : 'Links'}</span>
                                        ) : null}
                                        <span className="rounded-md bg-sky-50 px-2 py-0.5 text-sky-700">Primary: {article.primary_keyword}</span>
                                        {(article.secondary_keywords || []).slice(0, 4).map((kw) => (
                                            <span key={kw} className="rounded-md bg-slate-100 px-2 py-0.5 text-slate-600">LSI: {kw}</span>
                                        ))}
                                    </div>
                                </div>

                                {/* Editable Rich Article Body */}
                                <div
                                    ref={editorRef}
                                    contentEditable
                                    suppressContentEditableWarning
                                    onInput={(e) => setWordCount(countWordsFromHtml(e.currentTarget.innerHTML))}
                                    className="sample-blog-prose rounded-2xl border border-slate-200/80 bg-white p-6 text-[14.5px] leading-7 text-slate-800 shadow-2xs outline-none focus:border-[#FF4917]/50 sm:p-8 [&_a]:font-semibold [&_a]:text-[#D63A10] [&_a]:underline [&_h1]:mb-4 [&_h1]:font-display [&_h1]:text-2xl [&_h1]:font-extrabold [&_h1]:text-slate-950 [&_h2]:mt-6 [&_h2]:mb-2.5 [&_h2]:font-display [&_h2]:text-lg [&_h2]:font-bold [&_h2]:text-slate-900 [&_h3]:mt-4 [&_h3]:mb-2 [&_h3]:font-display [&_h3]:text-base [&_h3]:font-bold [&_h3]:text-slate-900 [&_li]:my-1 [&_ol]:my-3 [&_ol]:list-decimal [&_ol]:pl-6 [&_p]:my-3 [&_ul]:my-3 [&_ul]:list-disc [&_ul]:pl-6"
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
