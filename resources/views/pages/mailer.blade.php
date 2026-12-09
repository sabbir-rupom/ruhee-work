@extends('layouts.app')

@section('html_class', 'bg-slate-50')
@section('body_class', 'min-h-screen bg-slate-50 text-slate-900 font-sans antialiased selection:bg-indigo-100 selection:text-indigo-900')

@section('seo_title', 'Mailer | Ruhee.work')
@section('seo_meta_title', 'Ruhee.work Mailer — Authenticated Webmail Composer')
@section('seo_description', 'Compose and send authenticated emails directly through the Ruhee.work mail server with rich text HTML formatting.')
@section('seo_robots', 'noindex, nofollow')
@section('seo_canonical', route('mailer.index'))
@section('seo_theme_color', '#f8fafc')

@section('content')
    @include('partials.toast')

    <div class="min-h-screen flex flex-col">
        <!-- Top Light Navigation Header -->
        <header class="sticky top-0 z-30 border-b border-slate-200/80 bg-white/90 backdrop-blur-md">
            <div class="max-w-4xl mx-auto px-4 sm:px-6 h-16 flex items-center justify-between gap-4">
                <div class="flex items-center gap-3">
                    <a href="{{ route('home') }}"
                        class="inline-flex items-center gap-2.5 group focus:outline-none focus:ring-2 focus:ring-indigo-500/30 rounded-lg">
                        <span
                            class="w-9 h-9 rounded-xl bg-gradient-to-br from-indigo-600 to-sky-500 text-white flex items-center justify-center shadow-sm shadow-indigo-500/20">
                            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"
                                aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                    d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
                            </svg>
                        </span>
                        <div class="leading-tight">
                            <span class="font-display font-bold text-slate-900 text-base tracking-tight block">
                                Ruhee.work <span class="text-indigo-600">Mailer</span>
                            </span>
                            <span class="text-[11px] text-slate-500 font-medium block">
                                {{ $mailHost }} &middot; SMTP SSL/TLS
                            </span>
                        </div>
                    </a>
                </div>

                <a href="{{ route('home') }}"
                    class="inline-flex items-center gap-1.5 text-xs sm:text-sm font-medium text-slate-600 hover:text-indigo-600 px-3 py-1.5 rounded-lg border border-slate-200 hover:border-indigo-200 bg-white hover:bg-indigo-50/40 transition-colors">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"
                        aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
                    </svg>
                    <span>Home</span>
                </a>
            </div>
        </header>

        <!-- Main Mailer Form Container -->
        <main class="flex-1 w-full max-w-4xl mx-auto px-4 sm:px-6 py-8 sm:py-10">
            <!-- Page Intro -->
            <div class="mb-6 flex flex-col sm:flex-row sm:items-end sm:justify-between gap-2">
                <div>
                    <h1 class="font-display text-2xl sm:text-3xl font-bold text-slate-900 tracking-tight">
                        Compose Email
                    </h1>
                    <p class="text-sm text-slate-500 mt-1">
                        Authenticate with your <span class="font-medium text-slate-700">&#64;{{ $mailDomain }}</span> mailbox credentials to deliver rich-text emails.
                    </p>
                </div>
                <div class="inline-flex items-center gap-1.5 self-start sm:self-auto px-3 py-1 rounded-full bg-emerald-50 border border-emerald-200/80 text-emerald-700 text-xs font-medium">
                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                    <span>Authenticated SMTP Delivery</span>
                </div>
            </div>

            <!-- Composer Card -->
            <section class="relative bg-white rounded-2xl border border-slate-200/90 shadow-sm overflow-hidden">
                <!-- Indeterminate top progress indicator while sending -->
                <div id="mailer-processing-bar"
                    class="hidden absolute top-0 left-0 right-0 h-1 bg-indigo-100 overflow-hidden z-20"
                    aria-hidden="true">
                    <div class="mailer-progress-bar-fill h-full bg-gradient-to-r from-indigo-500 via-sky-500 to-indigo-500 rounded-full"></div>
                </div>

                <form id="mailer-form"
                    class="relative transition-colors duration-200"
                    action="{{ route('mailer.send') }}"
                    method="POST"
                    novalidate
                    aria-busy="false"
                    data-send-url="{{ route('mailer.send') }}"
                    data-max-to="{{ $maxTo }}"
                    data-max-cc="{{ $maxCc }}"
                    data-max-subject="{{ $maxSubject }}"
                    data-mail-domain="{{ $mailDomain }}">
                    @csrf

                    <div id="mailer-form-fields" class="relative p-6 sm:p-8 space-y-6 transition-opacity duration-200">
                        <!-- Subtle Light-Grey Processing Overlay -->
                        <div id="mailer-processing-overlay"
                            class="hidden absolute inset-0 z-10 bg-slate-200/45 backdrop-blur-[1px] flex items-center justify-center cursor-wait"
                            role="status"
                            aria-live="polite">
                            <div class="inline-flex items-center gap-3 px-5 py-3 rounded-xl bg-white/95 border border-slate-200 shadow-md shadow-slate-900/10 text-sm font-semibold text-slate-700">
                                <svg class="w-4 h-4 text-indigo-600 animate-spin" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                                </svg>
                                <span>Authenticating &amp; sending mail...</span>
                            </div>
                        </div>
                        <!-- Row 1: Sender From Email & Password -->
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-5 pb-6 border-b border-slate-100">
                            <!-- Sender 'From' Email -->
                            <div>
                                <label for="from_email" class="block text-sm font-semibold text-slate-700 mb-1.5">
                                    From Email <span class="text-rose-500">*</span>
                                </label>
                                <div class="relative">
                                    <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-slate-400">
                                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M16 12a4 4 0 10-8 0 4 4 0 008 0zm0 0v1.5a2.5 2.5 0 005 0V12a9 9 0 10-9 9m4.5-1.206a8.959 8.959 0 01-4.5 1.207" />
                                        </svg>
                                    </div>
                                    <input type="email"
                                        id="from_email"
                                        name="from_email"
                                        autocomplete="username"
                                        required
                                        placeholder="name&#64;{{ $mailDomain }}"
                                        class="w-full rounded-xl border border-slate-300 bg-white pl-10 pr-4 py-2.5 text-sm text-slate-900 placeholder:text-slate-400 shadow-2xs transition focus:border-indigo-500 focus:outline-none focus:ring-3 focus:ring-indigo-500/15" />
                                </div>
                                <p id="error-from_email" class="mt-1.5 text-xs text-rose-600 hidden" role="alert"></p>
                            </div>

                            <!-- Sender Password -->
                            <div>
                                <label for="mail_password" class="block text-sm font-semibold text-slate-700 mb-1.5">
                                    Email Password <span class="text-rose-500">*</span>
                                </label>
                                <div class="relative">
                                    <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-slate-400">
                                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                                        </svg>
                                    </div>
                                    <input type="password"
                                        id="mail_password"
                                        name="mail_password"
                                        autocomplete="current-password"
                                        required
                                        placeholder="Enter mailbox password"
                                        class="w-full rounded-xl border border-slate-300 bg-white pl-10 pr-11 py-2.5 text-sm text-slate-900 placeholder:text-slate-400 shadow-2xs transition focus:border-indigo-500 focus:outline-none focus:ring-3 focus:ring-indigo-500/15" />
                                    <button type="button"
                                        id="toggle-password-btn"
                                        aria-label="Show password"
                                        class="absolute inset-y-0 right-0 flex items-center pr-3.5 text-slate-400 hover:text-slate-600 transition-colors focus:outline-none">
                                        <svg id="eye-icon-open" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                        </svg>
                                        <svg id="eye-icon-closed" class="w-4 h-4 hidden" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21" />
                                        </svg>
                                    </button>
                                </div>
                                <p id="error-mail_password" class="mt-1.5 text-xs text-rose-600 hidden" role="alert"></p>
                            </div>
                        </div>

                        <!-- Row 2: Receiver 'To' Email Panel (Badges, Max 10) -->
                        <div>
                            <div class="flex items-center justify-between mb-1.5">
                                <label for="to_email_input" class="block text-sm font-semibold text-slate-700">
                                    To <span class="text-rose-500">*</span>
                                </label>
                                <span id="to-counter" class="text-xs font-medium text-slate-500">0 / {{ $maxTo }}</span>
                            </div>
                            <div id="to-badge-panel"
                                class="min-h-[46px] w-full rounded-xl border border-slate-300 bg-white px-3 py-2 flex flex-wrap items-center gap-2 cursor-text shadow-2xs transition focus-within:border-indigo-500 focus-within:ring-3 focus-within:ring-indigo-500/15">
                                <div id="to-badges-list" class="contents"></div>
                                <input type="text"
                                    id="to_email_input"
                                    autocomplete="off"
                                    placeholder="Type recipient email and press Space or Comma..."
                                    class="flex-1 min-w-[200px] border-0 bg-transparent p-0.5 text-sm text-slate-900 placeholder:text-slate-400 focus:outline-none focus:ring-0" />
                            </div>
                            <div class="mt-1 flex items-center justify-between gap-2">
                                <p class="text-xs text-slate-500">
                                    Press <kbd class="px-1.5 py-0.5 text-[11px] font-semibold text-slate-600 bg-slate-100 border border-slate-200 rounded">Space</kbd> or <kbd class="px-1.5 py-0.5 text-[11px] font-semibold text-slate-600 bg-slate-100 border border-slate-200 rounded">,</kbd> to add a recipient (max {{ $maxTo }}).
                                </p>
                            </div>
                            <p id="error-to_emails" class="mt-1 text-xs text-rose-600 hidden" role="alert"></p>
                        </div>

                        <!-- Row 3: CC Email Panel (Badges, Max 10) -->
                        <div>
                            <div class="flex items-center justify-between mb-1.5">
                                <label for="cc_email_input" class="block text-sm font-semibold text-slate-700">
                                    CC <span class="text-xs font-normal text-slate-400">(Optional)</span>
                                </label>
                                <span id="cc-counter" class="text-xs font-medium text-slate-500">0 / {{ $maxCc }}</span>
                            </div>
                            <div id="cc-badge-panel"
                                class="min-h-[46px] w-full rounded-xl border border-slate-300 bg-white px-3 py-2 flex flex-wrap items-center gap-2 cursor-text shadow-2xs transition focus-within:border-indigo-500 focus-within:ring-3 focus-within:ring-indigo-500/15">
                                <div id="cc-badges-list" class="contents"></div>
                                <input type="text"
                                    id="cc_email_input"
                                    autocomplete="off"
                                    placeholder="Type CC email and press Space or Comma..."
                                    class="flex-1 min-w-[200px] border-0 bg-transparent p-0.5 text-sm text-slate-900 placeholder:text-slate-400 focus:outline-none focus:ring-0" />
                            </div>
                            <p id="error-cc_emails" class="mt-1 text-xs text-rose-600 hidden" role="alert"></p>
                        </div>

                        <!-- Row 4: Subject (Max 200 characters) -->
                        <div>
                            <div class="flex items-center justify-between mb-1.5">
                                <label for="subject" class="block text-sm font-semibold text-slate-700">
                                    Subject <span class="text-rose-500">*</span>
                                </label>
                                <span id="subject-counter" class="text-xs font-medium text-slate-500">0 / {{ $maxSubject }}</span>
                            </div>
                            <input type="text"
                                id="subject"
                                name="subject"
                                maxlength="{{ $maxSubject }}"
                                required
                                placeholder="Write a clear subject line..."
                                class="w-full rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm text-slate-900 placeholder:text-slate-400 shadow-2xs transition focus:border-indigo-500 focus:outline-none focus:ring-3 focus:ring-indigo-500/15" />
                            <p id="error-subject" class="mt-1.5 text-xs text-rose-600 hidden" role="alert"></p>
                        </div>

                        <!-- Row 5: Mail Content (TinyMCE Rich Text HTML, rows="8", no image attachment) -->
                        <div>
                            <div class="flex items-center justify-between mb-1.5">
                                <label for="mail_content" class="block text-sm font-semibold text-slate-700">
                                    Mail Content <span class="text-rose-500">*</span>
                                </label>
                                <span class="text-xs text-slate-400">Rich Text HTML &middot; No image attachments</span>
                            </div>
                            <div id="mail-editor-wrapper" class="rounded-xl overflow-hidden border border-slate-300 focus-within:border-indigo-500 focus-within:ring-3 focus-within:ring-indigo-500/15 transition">
                                <textarea id="mail_content"
                                    name="content"
                                    rows="8"
                                    placeholder="Write your email message here..."
                                    class="w-full block p-4 text-sm text-slate-900 border-0 focus:outline-none"></textarea>
                            </div>
                            <p id="error-content" class="mt-1.5 text-xs text-rose-600 hidden" role="alert"></p>
                        </div>
                    </div>

                    <!-- Footer Action Bar: Send & Reset Buttons -->
                    <div class="px-6 sm:px-8 py-4 bg-slate-50/90 border-t border-slate-200/80 flex flex-col-reverse sm:flex-row items-stretch sm:items-center justify-between gap-3">
                        <p class="text-xs text-slate-500 text-center sm:text-left">
                            Credentials are verified live against <span class="font-medium text-slate-700">{{ $mailHost }}</span> and never stored.
                        </p>

                        <div class="flex items-center justify-end gap-3">
                            <button type="button"
                                id="reset-mail-btn"
                                class="inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-xl border border-slate-300 bg-white hover:bg-slate-100 disabled:bg-slate-100 disabled:text-slate-400 disabled:opacity-70 disabled:cursor-not-allowed text-sm font-semibold text-slate-700 transition-colors cursor-pointer focus:outline-none focus:ring-2 focus:ring-slate-400/40">
                                <svg class="w-4 h-4 text-slate-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                                </svg>
                                <span>Reset</span>
                            </button>

                            <button type="submit"
                                id="send-mail-btn"
                                class="inline-flex items-center justify-center gap-2 px-6 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 active:bg-indigo-800 disabled:opacity-65 disabled:cursor-not-allowed text-sm font-semibold text-white shadow-sm shadow-indigo-600/20 transition-all cursor-pointer focus:outline-none focus:ring-2 focus:ring-indigo-500/40">
                                <svg id="send-btn-icon" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8" />
                                </svg>
                                <svg id="send-btn-spinner" class="w-4 h-4 animate-spin hidden" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                                </svg>
                                <span id="send-btn-label">Send Mail</span>
                            </button>
                        </div>
                    </div>
                </form>
            </section>
        </main>

        <!-- Light Footer -->
        <footer class="py-6 px-4 text-center text-xs text-slate-400 border-t border-slate-200/70 bg-white/60">
            Copyright &copy; {{ date('Y') }} ruhee.work &mdash; Mail Delivery Service
        </footer>
    </div>
@endsection

@push('scripts')
    @vite(['resources/js/mailer.js'])
@endpush
