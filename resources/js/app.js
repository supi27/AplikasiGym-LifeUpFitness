import Alpine from 'alpinejs';
import gsap from 'gsap';
import Lenis from 'lenis';
import { animate as motionAnimate } from 'motion';
import Cropper from 'cropperjs';
import QRCode from 'qrcode';
import Chart from 'chart.js/auto';

window.Alpine = Alpine;
window.gsap = gsap;
window.motionAnimate = motionAnimate;
window.Cropper = Cropper;
window.QRCode = QRCode;
window.Chart = Chart;

// Smooth scroll with Lenis
const lenis = new Lenis({
    duration: 0.9,
    easing: (t) => Math.min(1, 1.001 - Math.pow(2, -10 * t)),
    smoothWheel: true,
    prevent: (node) => node.closest('[data-lenis-prevent]') !== null,
});

function raf(time) {
    lenis.raf(time);
    requestAnimationFrame(raf);
}
requestAnimationFrame(raf);

// Soft, flicker-free page transitions (native View Transitions + non-blocking progress bar)
const prefersReducedMotion = () => window.matchMedia('(prefers-reduced-motion: reduce)').matches;

const resetProgressBar = () => {
    const bar = document.getElementById('page-progress-bar');
    if (bar) {
        bar.classList.remove('is-active');
        bar.style.width = '0%';
    }
};

window.addEventListener('pageshow', resetProgressBar);

document.addEventListener('DOMContentLoaded', () => {
    resetProgressBar();

    // Auto-convert all data tables into zero-horizontal-scroll stacked cards on mobile
    document.querySelectorAll('table').forEach((table) => {
        const headers = Array.from(table.querySelectorAll('thead th')).map((th) => th.textContent.trim());
        if (headers.length < 3) return;
        table.classList.add('mobile-card-table');
        table.querySelectorAll('tbody tr').forEach((tr) => {
            const cells = Array.from(tr.children).filter((el) => el.tagName === 'TD');
            if (cells.length === 1 && cells[0].hasAttribute('colspan')) {
                cells[0].classList.add('mobile-empty-cell');
                return;
            }
            cells.forEach((td, idx) => {
                if (headers[idx] && !td.hasAttribute('data-label')) {
                    td.setAttribute('data-label', headers[idx]);
                }
            });
        });
    });

    if (!prefersReducedMotion()) {
        // Choreographed Landing Page entrance animations
        const landingHero = document.querySelector('.landing-hero');
        if (landingHero) {
            const tl = gsap.timeline({ defaults: { ease: 'power3.out', clearProps: 'transform,opacity' } });
            tl.from('.landing-badge', { y: 12, opacity: 0, scale: 0.94, duration: 0.42 })
              .from('.landing-title', { y: 20, opacity: 0, duration: 0.5 }, '-=0.26')
              .from('.landing-highlight', { scale: 0.88, rotate: -2, duration: 0.4, ease: 'back.out(1.7)' }, '-=0.3')
              .from('.landing-desc', { y: 14, opacity: 0, duration: 0.42 }, '-=0.28')
              .from('.landing-info', { y: 16, opacity: 0, duration: 0.44 }, '-=0.24')
              .from('.landing-pkg-head', { y: 12, opacity: 0, duration: 0.36 }, '-=0.38')
              .from('.landing-pkg-card', { y: 22, opacity: 0, duration: 0.44, stagger: 0.09 }, '-=0.28');
        }

        // Generic reveal elements (non-dashboard)
        const reveals = document.querySelectorAll('.gsap-reveal');
        if (reveals.length > 0 && !document.querySelector('.vt-stage')) {
            gsap.from(reveals, {
                y: 14,
                opacity: 0,
                duration: 0.45,
                stagger: 0.06,
                ease: 'power2.out',
                clearProps: 'transform,opacity',
            });
        }

        // Subtle floating + gentle tilt motion on hero sketch illustrations
        const floaters = document.querySelectorAll('.motion-float');
        floaters.forEach((el, idx) => {
            motionAnimate(
                el,
                { y: [0, -10, 0], rotate: idx % 2 === 0 ? [-3, 3, -3] : [3, -3, 3] },
                { duration: 3.6 + idx * 0.5, repeat: Infinity, easing: 'ease-in-out' }
            );
        });
    }

    // Reset accidental mobile zoom after finishing typing in an input/textarea/select
    document.addEventListener('focusout', (e) => {
        if (!e.target || !e.target.matches('input, textarea, select')) {
            return;
        }
        const vp = document.querySelector('meta[name="viewport"]');
        if (!vp || !window.visualViewport || window.visualViewport.scale <= 1.01) {
            return;
        }
        const original = vp.getAttribute('content') || 'width=device-width, initial-scale=1.0';
        vp.setAttribute('content', 'width=device-width, initial-scale=1.0, maximum-scale=1.0');
        setTimeout(() => {
            vp.setAttribute('content', original);
        }, 250);
    });

    // Non-blocking progress bar on internal link clicks (lets native View Transition run immediately!)
    document.addEventListener('click', (e) => {
        if (e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) {
            return;
        }
        const link = e.target.closest('a[href]');
        if (!link || link.target === '_blank' || link.hasAttribute('download')) {
            return;
        }
        const rawHref = link.getAttribute('href') || '';
        if (!rawHref || rawHref.startsWith('#') || rawHref.startsWith('javascript:') || rawHref.startsWith('mailto:') || rawHref.startsWith('tel:')) {
            return;
        }
        try {
            const url = new URL(link.href, window.location.href);
            if (url.origin !== window.location.origin || url.href === window.location.href) {
                return;
            }
            if (/\/(pdf|cetak|kartu-identitas|download|media)\b/i.test(url.pathname)) {
                return;
            }
            const bar = document.getElementById('page-progress-bar');
            if (bar) {
                bar.classList.add('is-active');
            }
        } catch {
            // ignore invalid URLs
        }
    });
});

// Helper to render QR onto canvas
window.renderQrCanvas = async (canvasId, text) => {
    const canvas = document.getElementById(canvasId);
    if (!canvas || !text) {
        return;
    }
    try {
        await QRCode.toCanvas(canvas, text, {
            width: 220,
            margin: 2,
            color: {
                dark: '#111111',
                light: '#FFFFFF',
            },
        });
    } catch (e) {
        console.error('QR render error:', e);
    }
};

// Helper to download branded QRIS card as PNG (ready for Bank / E-Wallet QRIS import on mobile)
window.downloadQrCanvas = (canvasId, meta = {}) => {
    const qrCanvas = document.getElementById(canvasId);
    if (!qrCanvas) {
        return;
    }

    const W = 640;
    const H = 820;
    const out = document.createElement('canvas');
    out.width = W;
    out.height = H;
    const ctx = out.getContext('2d');

    // Background cream
    ctx.fillStyle = '#FFFBF0';
    ctx.fillRect(0, 0, W, H);

    // Outer border
    ctx.strokeStyle = '#111111';
    ctx.lineWidth = 8;
    ctx.strokeRect(16, 16, W - 32, H - 32);

    // Top yellow header bar
    ctx.fillStyle = '#FFC400';
    ctx.fillRect(20, 20, W - 40, 108);
    ctx.fillStyle = '#111111';
    ctx.fillRect(20, 124, W - 40, 6);

    ctx.fillStyle = '#111111';
    ctx.textAlign = 'center';
    ctx.font = 'bold 34px "Space Grotesk", Arial, sans-serif';
    ctx.fillText('LIFEUP FITNESS', W / 2, 72);
    ctx.font = 'bold 18px "Plus Jakarta Sans", Arial, sans-serif';
    ctx.fillText('PEMBAYARAN QRIS RESMI', W / 2, 104);

    // Label & Nominal
    const label = (meta.label || 'Pembayaran Gym').toString();
    const nominal = (meta.nominal || '').toString();
    const orderId = (meta.orderId || 'LIFEUP').toString();

    ctx.fillStyle = '#333333';
    ctx.font = 'bold 20px "Plus Jakarta Sans", Arial, sans-serif';
    ctx.fillText(label.length > 42 ? label.slice(0, 42) + '…' : label, W / 2, 178);

    ctx.fillStyle = '#111111';
    ctx.font = 'bold 38px "Space Grotesk", Arial, sans-serif';
    ctx.fillText(nominal, W / 2, 226);

    // QR white box with shadow
    const boxSize = 420;
    const boxX = (W - boxSize) / 2;
    const boxY = 256;

    ctx.fillStyle = '#FFC400';
    ctx.fillRect(boxX + 10, boxY + 10, boxSize, boxSize);

    ctx.fillStyle = '#FFFFFF';
    ctx.fillRect(boxX, boxY, boxSize, boxSize);
    ctx.strokeStyle = '#111111';
    ctx.lineWidth = 6;
    ctx.strokeRect(boxX, boxY, boxSize, boxSize);

    // Draw crisp QR
    ctx.imageSmoothingEnabled = false;
    ctx.drawImage(qrCanvas, boxX + 24, boxY + 24, boxSize - 48, boxSize - 48);

    // Order ID & footer
    ctx.fillStyle = '#111111';
    ctx.font = 'bold 18px "Plus Jakarta Sans", Arial, sans-serif';
    ctx.fillText(`Order ID: ${orderId}`, W / 2, 726);

    ctx.fillStyle = '#555555';
    ctx.font = '600 15px "Plus Jakarta Sans", Arial, sans-serif';
    ctx.fillText('Pindai atau unggah gambar ini di aplikasi Bank / E-Wallet Anda', W / 2, 762);

    const safeOrder = orderId.replace(/[^a-zA-Z0-9_-]/g, '');
    const fileName = `QRIS-LifeupFitness-${safeOrder || 'Bayar'}.png`;

    if (out.toBlob) {
        out.toBlob((blob) => {
            if (!blob) return;
            const url = URL.createObjectURL(blob);
            const a = document.createElement('a');
            a.href = url;
            a.download = fileName;
            document.body.appendChild(a);
            a.click();
            a.remove();
            setTimeout(() => URL.revokeObjectURL(url), 1500);
        }, 'image/png');
    } else {
        const a = document.createElement('a');
        a.href = out.toDataURL('image/png');
        a.download = fileName;
        a.click();
    }
};

Alpine.start();

// Register lightweight PWA Service Worker (enables Add to Home Screen / Install App)
if ('serviceWorker' in navigator) {
    window.addEventListener('load', () => {
        navigator.serviceWorker.register('/sw.js').catch(() => {});
    });
}
