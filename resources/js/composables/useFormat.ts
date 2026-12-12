import { useI18n } from 'vue-i18n';

/** Locale-aware dates and numbers. */
export function useFormat() {
    const { locale } = useI18n();
    const tag = () => (locale.value === 'ar' ? 'ar-EG' : 'en-GB');

    return {
        dateTime: (value: string) =>
            new Intl.DateTimeFormat(tag(), {
                dateStyle: 'medium',
                timeStyle: 'short',
            }).format(new Date(value)),
        date: (value: string) =>
            new Intl.DateTimeFormat(tag(), { dateStyle: 'medium' }).format(
                new Date(value),
            ),
        number: (value: number) => new Intl.NumberFormat(tag()).format(value),
    };
}
