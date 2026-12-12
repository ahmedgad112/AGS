import type { Directive } from 'vue';

/** Fade an element up the first time it scrolls into view. */
export const reveal: Directive<HTMLElement> = {
    mounted(element) {
        if (
            !('IntersectionObserver' in window) ||
            window.matchMedia('(prefers-reduced-motion: reduce)').matches
        ) {
            return;
        }

        element.classList.add('reveal');

        const observer = new IntersectionObserver(([entry]) => {
            if (entry?.isIntersecting) {
                element.classList.add('reveal-in');
                observer.disconnect();
            }
        });

        observer.observe(element);
    },
};
