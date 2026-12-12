import { router } from '@inertiajs/vue3';
import { createI18n } from 'vue-i18n';
import ar from './ar.json';
import en from './en.json';

export type Locale = 'en' | 'ar';

const initialLocale = (): Locale =>
    typeof document !== 'undefined' && document.documentElement.lang === 'ar'
        ? 'ar'
        : 'en';

export const i18n = createI18n({
    legacy: false,
    locale: initialLocale(),
    fallbackLocale: 'en',
    messages: { en, ar },
});

/** Follow the server's language after a visit: text, `lang` and direction. */
export function initializeLocale(): void {
    router.on('success', (event) => {
        const locale = event.detail.page.props.locale as Locale;

        i18n.global.locale.value = locale;
        document.documentElement.lang = locale;
        document.documentElement.dir = locale === 'ar' ? 'rtl' : 'ltr';
    });
}
