@php
    $resolveSeo = static function (string $section, string $default) use ($__env): string {
        $raw = trim($__env->yieldContent($section, $default));
        return html_entity_decode($raw, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    };

    $seoTitle = $resolveSeo('seo_title', 'Ruhee.work | Content Writing & Online Task Services');
    $seoMetaTitle = $resolveSeo('seo_meta_title', 'Ruhee.work — Content Writing & Online Task Services');
    $seoDescription = $resolveSeo('seo_description', 'Ruhee.work provides content writing, affiliate marketing, survey completion, and other reliable online task services.');
    $seoKeywords = $resolveSeo('seo_keywords', 'Ruhee.work, content writing, affiliate marketing, survey completion, online task services, freelance digital support');
    $seoAuthor = $resolveSeo('seo_author', 'Ruhee');
    $seoRobots = $resolveSeo('seo_robots', 'index, follow, max-image-preview:large');
    $seoCanonical = $resolveSeo('seo_canonical', url()->current());
    $seoThemeColor = $resolveSeo('seo_theme_color', '#060913');
    $seoOgType = $resolveSeo('seo_og_type', 'website');
    $seoOgDescription = $resolveSeo('seo_og_description', 'Reliable content writing, affiliate marketing, survey completion, and online task support.');
    $seoOgImage = $resolveSeo('seo_og_image', url('/og-image.png'));
@endphp

<!-- Primary SEO Meta Tags -->
<title>{{ $seoTitle }}</title>
<meta name="title" content="{{ $seoMetaTitle }}" />
<meta name="description" content="{{ $seoDescription }}" />
<meta name="keywords" content="{{ $seoKeywords }}" />
<meta name="author" content="{{ $seoAuthor }}" />
<meta name="robots" content="{{ $seoRobots }}" />
<link rel="canonical" href="{{ $seoCanonical }}" />
<meta name="theme-color" content="{{ $seoThemeColor }}" />

<!-- Open Graph / Facebook / LinkedIn / WhatsApp -->
<meta property="og:type" content="{{ $seoOgType }}" />
<meta property="og:url" content="{{ $seoCanonical }}" />
<meta property="og:site_name" content="ruhee.work" />
<meta property="og:locale" content="en_US" />
<meta property="og:title" content="{{ $seoMetaTitle }}" />
<meta property="og:description" content="{{ $seoOgDescription }}" />
<meta property="og:image" content="{{ $seoOgImage }}" />
<meta property="og:image:width" content="1200" />
<meta property="og:image:height" content="630" />

<!-- Twitter / X Card -->
<meta name="twitter:card" content="summary_large_image" />
<meta name="twitter:url" content="{{ $seoCanonical }}" />
<meta name="twitter:title" content="{{ $seoMetaTitle }}" />
<meta name="twitter:description" content="{{ $seoOgDescription }}" />
<meta name="twitter:image" content="{{ $seoOgImage }}" />
