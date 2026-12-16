export default function initTouchTitles() {
    document.addEventListener('touchstart', (e) => {
        for (let node = e.target; node && node !== document.body; node = node.parentElement) {
            const title = node.getAttribute?.('title')
            if (!title) continue
            if (!node.hasAttribute('aria-label')) node.setAttribute('aria-label', title)
            node.removeAttribute('title')
        }
    }, { capture: true, passive: true })
}
