@extends('layouts.app')

@section('html_class', 'home-theme')
@section('body_class', 'bg-void text-slate-100 font-sans selection:bg-indigo-500/30 selection:text-cyan-200')

@section('seo_title', 'Ruhee.work | Content Writing & Online Task Services')
@section('seo_meta_title', 'Ruhee.work — Content Writing & Online Task Services')
@section('seo_description', 'Ruhee.work provides content writing, affiliate marketing, survey completion, and other reliable online task services.')
@section('seo_keywords', 'Ruhee.work, content writing, affiliate marketing, survey completion, online task services, digital work support')
@section('seo_canonical', 'https://ruhee.work/')
@section('seo_theme_color', '#060913')
@section('seo_og_description', 'Reliable content writing, affiliate marketing, survey completion, and online task support.')
@section('seo_og_image', 'https://ruhee.work/og-image.png')

@push('structured_data')
    @php
        $homeJsonLd = [
            '@context' => 'https://schema.org',
            '@graph' => [
                [
                    '@type' => 'WebSite',
                    'name' => 'ruhee.work',
                    'url' => 'https://ruhee.work/',
                    'description' => 'Content writing, affiliate marketing, survey completion, and online task services.',
                ],
                [
                    '@type' => 'Person',
                    'name' => 'Ruhee',
                    'url' => 'https://ruhee.work/',
                    'image' => 'https://ruhee.work/apple-touch-icon.png',
                ],
                [
                    '@type' => 'ProfessionalService',
                    'name' => 'Ruhee.work',
                    'url' => 'https://ruhee.work/',
                    'description' => 'Practical digital services including content writing, affiliate marketing, survey completion, and reliable online task support.',
                    'serviceType' => [
                        'Content Writing',
                        'Affiliate Marketing',
                        'Survey Completion',
                        'Online Task Support',
                    ],
                ],
            ],
        ];
    @endphp
    <script type="application/ld+json">{!! json_encode($homeJsonLd, JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT) !!}</script>
@endpush

@push('styles')
    @vite(['resources/css/home.css'])
@endpush

@section('content')
    @include('partials.home.hero')
    @include('partials.home.about')
    @include('partials.home.footer')
@endsection

@push('scripts')
    @vite(['resources/js/home.js'])
@endpush
