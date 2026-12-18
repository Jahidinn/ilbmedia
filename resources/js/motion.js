const motionAllowed = window.matchMedia('(prefers-reduced-motion: no-preference)')
const easing = 'cubic-bezier(.22, 1, .36, 1)'

export function animateIn(element, delay = 0) {
    if (!motionAllowed.matches || !element?.animate) return

    element.animate(
        [{ opacity: .35, transform: 'translateY(8px)' }, { opacity: 1, transform: 'translateY(0)' }],
        { duration: 300, delay, easing, fill: 'backwards' },
    )
}

export function revealOnScroll(root) {
    if (!motionAllowed.matches || !('IntersectionObserver' in window)) return

    const elements = root.querySelectorAll('.landing-heading, .landing-pricing > *, .landing-process > li')
    const observer = new IntersectionObserver(entries => {
        let visibleIndex = 0
        for (const entry of entries) {
            if (!entry.isIntersecting) continue
            observer.unobserve(entry.target)
            // Content visible on load keeps its original rendering.
            if (window.scrollY > 0) animateIn(entry.target, Math.min(visibleIndex++ * 35, 105))
        }
    }, { threshold: .05 })

    elements.forEach(element => observer.observe(element))
}
