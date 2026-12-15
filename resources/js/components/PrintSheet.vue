<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import { useI18n } from 'vue-i18n';
import { Button } from '@/components/ui/button';
import type { Locale } from '@/i18n';

/** The paper a quotation or a contract is printed on. Its language is chosen here. */
export type Issuer = {
    name: { ar: string | null; en: string | null };
    address: { ar: string | null; en: string | null };
    email: string | null;
    phone: string | null;
    logo: string;
};

export type Recipient = {
    name: string | null;
    company: string | null;
    phone: string | null;
    email: string | null;
    address: string | null;
};

const props = defineProps<{
    issuer: Issuer;
    client: Recipient;
    heading: string;
    code: string;
    back: string;
    stamp?: string | null;
    defaultLanguage?: Locale;
    readonly?: boolean;
}>();

const { t, locale } = useI18n();
const language = ref(props.defaultLanguage ?? (locale.value as Locale));
const tag = computed(() => (language.value === 'ar' ? 'ar-EG' : 'en-GB'));
const tr = (key: string) => t(key, {}, { locale: language.value });
const number = (value: string) =>
    new Intl.NumberFormat(tag.value).format(Number(value));
const date = (value: string) =>
    new Intl.DateTimeFormat(tag.value, {
        dateStyle: 'medium',
        timeZone: 'UTC',
    }).format(new Date(`${value}T00:00:00Z`));

const page = usePage();
const issuerName = computed(
    () => props.issuer.name[language.value] ?? page.props.name,
);
const print = () => window.print();
</script>

<template>
    <div class="min-h-svh bg-neutral-200 py-6 print:bg-white print:py-0">
        <div
            class="mx-auto mb-4 flex max-w-[210mm] flex-wrap items-center justify-center gap-3 px-4 text-sm text-black print:hidden"
        >
            <label class="flex items-center gap-2">
                {{ $t('invoices.print.language') }}
                <select
                    v-model="language"
                    class="h-9 rounded-md border bg-white px-3"
                >
                    <option value="ar">العربية</option>
                    <option value="en">English</option>
                </select>
            </label>
            <Button v-if="!readonly" class="bg-black text-white" @click="print">
                {{ $t('invoices.print.button') }}
            </Button>
            <Link :href="back" class="underline">
                {{ $t('invoices.print.back') }}
            </Link>
        </div>

        <article
            :dir="language === 'ar' ? 'rtl' : 'ltr'"
            :lang="language"
            class="sheet relative mx-auto max-w-[210mm] space-y-8 bg-white p-10 text-black shadow-lg print:shadow-none"
            :class="readonly && 'print:hidden'"
        >
            <p
                v-if="stamp"
                class="absolute inset-x-0 top-1/3 -rotate-12 text-center text-7xl font-bold text-red-600/25"
            >
                {{ tr(stamp) }}
            </p>

            <header
                class="flex items-start justify-between gap-6 rounded-xl bg-linear-to-r from-indigo-600 via-violet-600 to-fuchsia-600 p-6 text-white"
            >
                <div class="flex items-center gap-3">
                    <img
                        :src="issuer.logo"
                        alt=""
                        class="size-16 rounded-full bg-white object-contain"
                    />
                    <div>
                        <p class="text-lg font-bold">{{ issuerName }}</p>
                        <p v-if="issuer.address[language]" class="text-sm">
                            {{ issuer.address[language] }}
                        </p>
                        <p class="text-sm">
                            <bdi v-if="issuer.phone">{{ issuer.phone }}</bdi>
                            <template v-if="issuer.phone && issuer.email">
                                ·
                            </template>
                            <bdi v-if="issuer.email">{{ issuer.email }}</bdi>
                        </p>
                    </div>
                </div>
                <div class="text-end">
                    <p class="text-2xl font-bold">{{ tr(heading) }}</p>
                    <p><bdi>{{ code }}</bdi></p>
                    <slot name="dates" :tr="tr" :date="date" />
                </div>
            </header>

            <section>
                <p class="text-sm text-neutral-500">
                    {{ tr('documents.for') }}
                </p>
                <p class="font-bold">{{ client.name }}</p>
                <p v-if="client.company">{{ client.company }}</p>
                <p v-if="client.address" class="text-sm">
                    {{ client.address }}
                </p>
                <p class="text-sm">
                    <bdi v-if="client.phone">{{ client.phone }}</bdi>
                    <template v-if="client.phone && client.email"> · </template>
                    <bdi v-if="client.email">{{ client.email }}</bdi>
                </p>
            </section>

            <slot :tr="tr" :date="date" :number="number" />
        </article>
    </div>
</template>
