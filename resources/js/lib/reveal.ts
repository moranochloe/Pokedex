import type { Directive } from 'vue';

const observers = new WeakMap<HTMLElement, IntersectionObserver>();

/**
 * `v-reveal`: mark an element visible the first time it scrolls into view, so the
 * `reveal` utility can fade it in. Falls back to visible when IntersectionObserver
 * is missing, so content never stays hidden.
 */
export const vReveal: Directive<HTMLElement> = {
    mounted(el) {
        if (typeof IntersectionObserver === 'undefined') {
            el.dataset.visible = 'true';

            return;
        }

        const observer = new IntersectionObserver(
            (entries) => {
                if (entries.some((entry) => entry.isIntersecting)) {
                    el.dataset.visible = 'true';
                    observer.disconnect();
                    observers.delete(el);
                }
            },
            { rootMargin: '0px 0px -8% 0px', threshold: 0.08 },
        );

        observers.set(el, observer);
        observer.observe(el);
    },
    unmounted(el) {
        observers.get(el)?.disconnect();
        observers.delete(el);
    },
};
