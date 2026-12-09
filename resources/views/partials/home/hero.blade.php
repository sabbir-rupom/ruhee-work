<!-- =========================================================
   SECTION 1: WELCOME BANNER (Full Viewport)
========================================================== -->
<header id="welcome"
    class="relative min-h-screen w-full flex flex-col items-center justify-center overflow-hidden px-6 py-20">
    <!-- Ambient CSS Aurora Orbs -->
    <div class="aurora-orb orb-indigo" aria-hidden="true"></div>
    <div class="aurora-orb orb-cyan" aria-hidden="true"></div>
    <div class="aurora-orb orb-violet" aria-hidden="true"></div>

    <!-- Interactive Constellation Canvas -->
    <canvas id="constellation-canvas" class="absolute inset-0 w-full h-full pointer-events-none"
        aria-hidden="true"></canvas>

    <!-- Subtle radial vignette to keep center text crisp -->
    <div class="absolute inset-0 pointer-events-none bg-[radial-gradient(circle_at_center,transparent_0%,rgba(6,9,19,0.55)_75%,rgba(6,9,19,0.92)_100%)]"
        aria-hidden="true"></div>

    <!-- Hero Content -->
    <div class="relative z-10 max-w-3xl mx-auto text-center flex flex-col items-center">
        <!-- Glowing Badge -->
        <div
            class="hero-enter delay-1 inline-flex items-center gap-2.5 px-4 py-1.5 rounded-full border border-indigo-400/25 bg-indigo-500/10 backdrop-blur-md shadow-[0_0_25px_rgba(99,102,241,0.2)] mb-8">
            <span class="relative flex h-2 w-2">
                <span
                    class="animate-ping absolute inline-flex h-full w-full rounded-full bg-cyan-400 opacity-75"></span>
                <span class="relative inline-flex rounded-full h-2 w-2 bg-cyan-400"></span>
            </span>
            <span class="text-xs sm:text-sm font-medium tracking-wide text-indigo-200">
                Welcome to ruhee.work
            </span>
        </div>

        <!-- Kinetic Gradient Headline -->
        <h1
            class="hero-enter delay-2 font-display text-5xl sm:text-6xl md:text-7xl font-bold tracking-tight leading-[1.08] kinetic-gradient mb-6">
            Reliable Help for Your Online Work
        </h1>

        <!-- Welcoming Tagline -->
        <p
            class="hero-enter delay-3 text-base sm:text-lg md:text-xl text-slate-300/90 max-w-xl leading-relaxed font-light mb-12">
            Content writing, affiliate marketing, survey completion, and dependable online task support—all managed with care.
        </p>

        <!-- Smooth Scroll Button / Indicator -->
        <a href="#about" id="scroll-to-about"
            class="hero-enter delay-4 group inline-flex items-center gap-3 px-6 py-3.5 rounded-full border border-white/15 bg-white/[0.04] hover:bg-white/[0.09] hover:border-cyan-400/40 backdrop-blur-md text-sm font-medium text-slate-200 transition-all duration-300 shadow-[0_0_30px_rgba(6,182,212,0.1)] hover:shadow-[0_0_35px_rgba(56,189,248,0.22)] focus:outline-none focus:ring-2 focus:ring-cyan-400/50">
            <span>Our Services</span>
            <svg class="w-4 h-4 text-cyan-300 animate-gentle-bounce transition-transform duration-300 group-hover:translate-y-1"
                fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M19 14l-7 7m0 0l-7-7m7 7V3" />
            </svg>
        </a>
    </div>
</header>
