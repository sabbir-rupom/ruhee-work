(function () {
    'use strict';

    const prefersReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    /* -------------------------------------------------------
       1. Interactive Constellation Particle Canvas
    -------------------------------------------------------- */
    const canvas = document.getElementById('constellation-canvas');
    if (canvas) {
        const ctx = canvas.getContext('2d');
        let width = 0;
        let height = 0;
        let dpr = Math.min(window.devicePixelRatio || 1, 2);
        let particles = [];
        let animationFrameId = null;

        const pointer = { x: null, y: null, radius: 150 };

        function getParticleCount() {
            const area = window.innerWidth * window.innerHeight;
            return Math.max(32, Math.min(85, Math.floor(area / 18000)));
        }

        function createParticles() {
            const count = getParticleCount();
            particles = [];
            for (let i = 0; i < count; i++) {
                particles.push({
                    x: Math.random() * width,
                    y: Math.random() * height,
                    vx: (Math.random() - 0.5) * 0.35,
                    vy: (Math.random() - 0.5) * 0.35,
                    size: Math.random() * 1.6 + 0.8,
                    alpha: Math.random() * 0.45 + 0.25,
                });
            }
        }

        function resizeCanvas() {
            const rect = canvas.parentElement.getBoundingClientRect();
            width = rect.width;
            height = rect.height;
            dpr = Math.min(window.devicePixelRatio || 1, 2);
            canvas.width = Math.floor(width * dpr);
            canvas.height = Math.floor(height * dpr);
            canvas.style.width = width + 'px';
            canvas.style.height = height + 'px';
            ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
            createParticles();
            if (prefersReducedMotion) {
                drawFrame();
            }
        }

        function drawFrame() {
            ctx.clearRect(0, 0, width, height);

            for (let i = 0; i < particles.length; i++) {
                const p = particles[i];

                if (!prefersReducedMotion) {
                    p.x += p.vx;
                    p.y += p.vy;

                    // Wrap gently around edges
                    if (p.x < -10) p.x = width + 10;
                    if (p.x > width + 10) p.x = -10;
                    if (p.y < -10) p.y = height + 10;
                    if (p.y > height + 10) p.y = -10;

                    // Gentle cursor interaction
                    if (pointer.x !== null && pointer.y !== null) {
                        const dx = pointer.x - p.x;
                        const dy = pointer.y - p.y;
                        const dist = Math.hypot(dx, dy);
                        if (dist > 0 && dist < pointer.radius) {
                            const force = (pointer.radius - dist) / pointer.radius;
                            p.x -= (dx / dist) * force * 0.65;
                            p.y -= (dy / dist) * force * 0.65;
                        }
                    }
                }

                // Draw particle node
                ctx.beginPath();
                ctx.arc(p.x, p.y, p.size, 0, Math.PI * 2);
                ctx.fillStyle = `rgba(165, 180, 252, ${p.alpha})`;
                ctx.fill();

                // Draw subtle connecting lines
                for (let j = i + 1; j < particles.length; j++) {
                    const p2 = particles[j];
                    const dx = p.x - p2.x;
                    const dy = p.y - p2.y;
                    const dist = Math.hypot(dx, dy);
                    const maxDist = 130;

                    if (dist < maxDist) {
                        const lineAlpha = (1 - dist / maxDist) * 0.16;
                        ctx.beginPath();
                        ctx.moveTo(p.x, p.y);
                        ctx.lineTo(p2.x, p2.y);
                        ctx.strokeStyle = `rgba(56, 189, 248, ${lineAlpha})`;
                        ctx.lineWidth = 0.8;
                        ctx.stroke();
                    }
                }
            }
        }

        function animate() {
            drawFrame();
            animationFrameId = window.requestAnimationFrame(animate);
        }

        const heroEl = document.getElementById('welcome');
        if (heroEl && !prefersReducedMotion) {
            heroEl.addEventListener('mousemove', function (e) {
                const rect = heroEl.getBoundingClientRect();
                pointer.x = e.clientX - rect.left;
                pointer.y = e.clientY - rect.top;
            });
            heroEl.addEventListener('mouseleave', function () {
                pointer.x = null;
                pointer.y = null;
            });
        }

        window.addEventListener('resize', resizeCanvas);
        resizeCanvas();

        if (!prefersReducedMotion) {
            animate();
        }
    }

    /* -------------------------------------------------------
       2. Scroll-Triggered Reveal via IntersectionObserver
    -------------------------------------------------------- */
    const revealEl = document.getElementById('about-reveal');
    if (revealEl) {
        if (prefersReducedMotion || !('IntersectionObserver' in window)) {
            revealEl.classList.add('is-visible');
        } else {
            const observer = new IntersectionObserver(
                function (entries, obs) {
                    entries.forEach(function (entry) {
                        if (entry.isIntersecting) {
                            entry.target.classList.add('is-visible');
                            obs.unobserve(entry.target);
                        }
                    });
                },
                { threshold: 0.2 }
            );
            observer.observe(revealEl);
        }
    }

    /* -------------------------------------------------------
       3. About Card: Mouse-Tracking Spotlight & Gentle 3D Tilt
    -------------------------------------------------------- */
    const card = document.getElementById('about-card');
    if (card && !prefersReducedMotion) {
        card.addEventListener('mousemove', function (e) {
            const rect = card.getBoundingClientRect();
            const x = e.clientX - rect.left;
            const y = e.clientY - rect.top;

            card.style.setProperty('--mouse-x', x + 'px');
            card.style.setProperty('--mouse-y', y + 'px');
            card.style.setProperty('--spot-opacity', '1');

            // Subtle 3D tilt (max ~4.5 degrees)
            const centerX = rect.width / 2;
            const centerY = rect.height / 2;
            const rotateX = ((y - centerY) / centerY) * -4.5;
            const rotateY = ((x - centerX) / centerX) * 4.5;

            card.style.transform = `rotateX(${rotateX.toFixed(2)}deg) rotateY(${rotateY.toFixed(2)}deg)`;
        });

        card.addEventListener('mouseleave', function () {
            card.style.setProperty('--spot-opacity', '0');
            card.style.transform = 'rotateX(0deg) rotateY(0deg)';
        });
    }
})();
