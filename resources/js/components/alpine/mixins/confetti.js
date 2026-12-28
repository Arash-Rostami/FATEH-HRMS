export function loadConfetti(ready = () => {}) {
    if (window.confetti) return ready();

    const script = document.createElement('script');
    script.src = '/js/lib/confetti.browser.min.js';
    script.onload = ready;
    document.head.appendChild(script);
}
