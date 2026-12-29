<?php

namespace App\Http\Middleware;

use App\Support\FaqContent;
use App\Support\SiteSettings;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ServeReactFrontend
{
    /**
     * Serve the React document for the public site, checkout, and customer account.
     *
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (! $this->shouldServe($request)) {
            return $next($request);
        }

        $index = public_path('app/index.html');

        if (! is_file($index)) {
            return $next($request);
        }

        $html = (string) file_get_contents($index);
        $path = trim($request->path(), '/');
        $branding = view('components.site-branding-head', [
            'siteSettings' => app(SiteSettings::class)->publicPayload(),
            'applyTheme' => preg_match('#^(customer|orders)(/|$)#', $path) !== 1,
        ])->render();

        if (str_contains($html, '</head>')) {
            $html = str_replace('</head>', $branding.'</head>', $html);
        }

        $html = $this->withBootLoader($html, $path);

        return response($html, 200, [
            'Content-Type' => 'text/html; charset=UTF-8',
            'Cache-Control' => 'no-cache, no-store, must-revalidate',
        ]);
    }

    /**
     * Show a bouncing-dots loader while the app boots. Home and FAQ also get
     * crawler-readable FAQ HTML inside <noscript>, and /faq gets SEO metadata.
     */
    private function withBootLoader(string $html, string $path): string
    {
        $isFaqPage = $path === 'faq';
        $includeFaqNoscript = $isFaqPage || $path === '' || $path === 'home';

        $loader = '<style>'
            .'@keyframes loading-ui-bouncing-dots{0%,100%{transform:scale(0.8);opacity:0.5}50%{transform:scale(1.2);opacity:1}}'
            .'.lb-boot-loader{display:flex;min-height:100vh;width:100%;align-items:center;justify-content:center;background:#fff}'
            .'.lb-boot-dots{display:inline-flex;align-items:center;gap:6px;width:48px;color:rgba(15,23,42,0.6)}'
            .'.lb-boot-dot{display:inline-block;width:10px;height:10px;border-radius:9999px;background:currentColor;animation:loading-ui-bouncing-dots 1.4s ease-in-out infinite}'
            .'.lb-boot-dot:nth-child(2){animation-delay:0.2s}'
            .'.lb-boot-dot:nth-child(3){animation-delay:0.4s}'
            .'.lb-sr-only{position:absolute;width:1px;height:1px;padding:0;margin:-1px;overflow:hidden;clip:rect(0,0,0,0);white-space:nowrap;border:0}'
            .'</style>'
            .'<div class="lb-boot-loader"><span role="status" class="lb-boot-dots">'
            .'<span aria-hidden="true" class="lb-boot-dot"></span>'
            .'<span aria-hidden="true" class="lb-boot-dot"></span>'
            .'<span aria-hidden="true" class="lb-boot-dot"></span>'
            .'<span class="lb-sr-only">Loading</span>'
            .'</span></div>';

        $root = '<div id="root">'.$loader.'</div>';

        if ($includeFaqNoscript) {
            $markup = view('components.faq-content', [
                'faqs' => FaqContent::items(),
                'asPage' => $isFaqPage,
            ])->render();
            $root .= '<noscript>'.$markup.'</noscript>';
        }

        $html = preg_replace(
            '#<div id="root">\s*</div>#',
            $root,
            $html,
            1,
        ) ?? $html;

        if ($isFaqPage) {
            $html = preg_replace('#<title>.*?</title>#s', '<title>'.e(FaqContent::TITLE).'</title>', $html, 1) ?? $html;
            $head = '<meta name="description" content="'.e(FaqContent::DESCRIPTION).'">'
                .'<meta name="robots" content="index, follow">'
                .'<link rel="canonical" href="'.e(url('/faq')).'">'
                .'<meta property="og:title" content="'.e(FaqContent::TITLE).'">'
                .'<meta property="og:description" content="'.e(FaqContent::DESCRIPTION).'">'
                .'<script type="application/ld+json">'.json_encode(FaqContent::schema(), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG).'</script>';
            $html = str_replace('</head>', $head.'</head>', $html);
        }

        return $html;
    }

    private function shouldServe(Request $request): bool
    {
        if (! config('frontend.serve') || $request->headers->has('X-Backlink-Spa')) {
            return false;
        }

        if (! $request->isMethod('GET') && ! $request->isMethod('HEAD')) {
            return false;
        }

        $path = trim($request->path(), '/');

        if (preg_match('/\.(css|js|map|png|jpe?g|gif|webp|svg|ico|woff2?|ttf|json|txt|xml|webmanifest)$/i', $path) === 1) {
            return false;
        }

        if ($path === '' || $path === 'home' || $path === 'contact' || $path === 'login' || $path === 'register' || $path === 'forgot-password' || str_starts_with($path, 'reset-password/') || $path === 'return-refund-policy' || $path === 'terms-and-conditions' || $path === 'privacy-policy' || $path === 'faq') {
            return true;
        }

        if (preg_match('#/download$#', $path) === 1) {
            return false;
        }

        return (bool) preg_match(
            '#^(services|packages|publishers|niches|sites|tools|wishlist|cart|marketplace|publish|customer|orders)(/|$)#',
            $path,
        );
    }
}
