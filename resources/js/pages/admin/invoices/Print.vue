<script setup lang="ts">
import { Head, Link, usePage } from '@inertiajs/vue3';
import { useStorage } from '@vueuse/core';
import { computed, ref } from 'vue';
import { useI18n } from 'vue-i18n';
import { Button } from '@/components/ui/button';
import type { Locale } from '@/i18n';
import { show } from '@/routes/admin/invoices';

type Bilingual = { ar: string | null; en: string | null };

const props = defineProps<{
    invoice: {
        id: number;
        code: string;
        project: string | null;
        amount: string;
        paid: string;
        remaining: string;
        currency: string;
        issued_on: string;
        due_on: string | null;
        status: string;
        notes: string | null;
    };
    client: {
        name: string | null;
        company: string | null;
        phone: string | null;
        email: string | null;
        address: string | null;
    };
    payments: { id: number; amount: string; paid_on: string; method: string }[];
    issuer: {
        name: Bilingual;
        address: Bilingual;
        email: string | null;
        phone: string | null;
        logo: string;
    };
    back?: string;
}>();

const templates = ['classic', 'colorful', 'compact'] as const;
const template = useStorage<(typeof templates)[number]>(
    'invoice-template',
    'colorful',
);

// What the paper shows. The hidden parts are remembered, so a new part starts visible.
const parts = [
    'logo',
    'contact',
    'client_details',
    'due_on',
    'notes',
    'payments',
    'balance',
    'thanks',
] as const;
type Part = (typeof parts)[number];
const hidden = useStorage<Part[]>('invoice-hidden-parts', []);
const shows = (part: Part) => !hidden.value.includes(part);
const toggle = (part: Part) => {
    hidden.value = shows(part)
        ? [...hidden.value, part]
        : hidden.value.filter((item) => item !== part);
};

// The paper's language is chosen here, whatever language the screen is in.
const { t, locale } = useI18n();
const language = ref(locale.value as Locale);
const tr = (key: string) => t(key, {}, { locale: language.value });
const format = computed(
    () => new Intl.NumberFormat(language.value === 'ar' ? 'ar-EG' : 'en-US'),
);
const money = (value: string) =>
    `${format.value.format(Number(value))} ${props.invoice.currency}`;
const date = (value: string) =>
    new Intl.DateTimeFormat(language.value === 'ar' ? 'ar-EG' : 'en-GB', {
        dateStyle: 'medium',
        timeZone: 'UTC',
    }).format(new Date(`${value}T00:00:00Z`));

const page = usePage();
const issuerName = computed(
    () => props.issuer.name[language.value] ?? page.props.name,
);

const print = () => window.print();

const colorful = computed(() => template.value === 'colorful');
const compact = computed(() => template.value === 'compact');
</script>

<template>
    <Head :title="invoice.code" />

    <div class="min-h-svh bg-neutral-200 py-6 print:bg-white print:py-0">
        <div
            class="mx-auto mb-4 flex max-w-[210mm] flex-wrap items-center justify-center gap-3 px-4 text-sm text-black print:hidden"
        >
            <label class="flex items-center gap-2">
                {{ $t('invoices.print.template') }}
                <select
                    v-model="template"
                    class="h-9 rounded-md border bg-white px-3"
                >
                    <option v-for="key in templates" :key="key" :value="key">
                        {{ $t(`invoices.print.templates.${key}`) }}
                    </option>
                </select>
            </label>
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
            <Button class="bg-black text-white" @click="print">
                {{ $t('invoices.print.button') }}
            </Button>
            <Link :href="back ?? show(invoice.id)" class="underline">
                {{ $t('invoices.print.back') }}
            </Link>
        </div>

        <fieldset
            class="mx-auto mb-4 flex max-w-[210mm] flex-wrap justify-center gap-x-4 gap-y-2 px-4 text-sm text-black print:hidden"
        >
            <legend class="sr-only">{{ $t('invoices.print.parts') }}</legend>
            <label
                v-for="part in parts"
                :key="part"
                class="flex items-center gap-1"
            >
                <input
                    type="checkbox"
                    :checked="shows(part)"
                    @change="toggle(part)"
                />
                {{ $t(`invoices.print.part_names.${part}`) }}
            </label>
        </fieldset>

        <article
            :dir="language === 'ar' ? 'rtl' : 'ltr'"
            :lang="language"
            class="sheet relative mx-auto bg-white text-black shadow-lg print:shadow-none"
            :class="
                compact
                    ? 'max-w-[120mm] space-y-4 p-6 text-sm'
                    : 'max-w-[210mm] space-y-8 p-10'
            "
        >
            <p
                v-if="invoice.status === 'cancelled'"
                class="absolute inset-x-0 top-1/3 -rotate-12 text-center text-7xl font-bold text-red-600/25"
            >
                {{ tr('invoices.statuses.cancelled') }}
            </p>

            <header
                class="flex justify-between gap-6"
                :class="[
                    colorful &&
                        'rounded-xl bg-linear-to-r from-indigo-600 via-violet-600 to-fuchsia-600 p-6 text-white',
                    template === 'classic' && 'border-b-2 border-black pb-6',
                    compact
                        ? 'flex-col items-center text-center'
                        : 'items-start',
                ]"
            >
                <div
                    class="flex items-center gap-3"
                    :class="compact && 'flex-col'"
                >
                    <img
                        v-if="shows('logo')"
                        :src="issuer.logo"
                        alt=""
                        class="size-16 rounded-full bg-white object-contain"
                        :class="template === 'classic' && 'grayscale'"
                    />
                    <div>
                        <p class="text-lg font-bold">{{ issuerName }}</p>
                        <p
                            v-if="shows('contact') && issuer.address[language]"
                            class="text-sm"
                        >
                            {{ issuer.address[language] }}
                        </p>
                        <p v-if="shows('contact')" class="text-sm">
                            <bdi v-if="issuer.phone">{{ issuer.phone }}</bdi>
                            <template v-if="issuer.phone && issuer.email">
                                ·
                            </template>
                            <bdi v-if="issuer.email">{{ issuer.email }}</bdi>
                        </p>
                    </div>
                </div>
                <div :class="compact ? 'text-center' : 'text-end'">
                    <p class="text-2xl font-bold">
                        {{ tr('invoices.print.invoice') }}
                    </p>
                    <p><bdi>{{ invoice.code }}</bdi></p>
                    <p class="text-sm">
                        {{ tr('invoices.fields.issued_on') }}:
                        {{ date(invoice.issued_on) }}
                    </p>
                    <p v-if="shows('due_on') && invoice.due_on" class="text-sm">
                        {{ tr('invoices.fields.due_on') }}:
                        {{ date(invoice.due_on) }}
                    </p>
                </div>
            </header>

            <section>
                <p class="text-sm text-neutral-500">
                    {{ tr('invoices.print.to') }}
                </p>
                <p class="font-bold">{{ client.name }}</p>
                <template v-if="shows('client_details')">
                    <p v-if="client.company">{{ client.company }}</p>
                    <p v-if="client.address" class="text-sm">
                        {{ client.address }}
                    </p>
                    <p class="text-sm">
                        <bdi v-if="client.phone">{{ client.phone }}</bdi>
                        <template v-if="client.phone && client.email">
                            ·
                        </template>
                        <bdi v-if="client.email">{{ client.email }}</bdi>
                    </p>
                </template>
            </section>

            <table class="w-full">
                <thead>
                    <tr
                        class="border-b-2"
                        :class="colorful ? 'border-violet-600' : 'border-black'"
                    >
                        <th class="py-2 text-start">
                            {{ tr('invoices.print.item') }}
                        </th>
                        <th class="py-2 text-end">
                            {{ tr('invoices.fields.amount') }}
                        </th>
                    </tr>
                </thead>
                <tbody>
                    <tr class="border-b">
                        <td class="py-3">
                            {{ invoice.project }}
                            <span
                                v-if="shows('notes') && invoice.notes"
                                class="block text-sm text-neutral-600"
                            >
                                {{ invoice.notes }}
                            </span>
                        </td>
                        <td class="py-3 text-end tabular-nums">
                            {{ money(invoice.amount) }}
                        </td>
                    </tr>
                </tbody>
            </table>

            <section v-if="shows('payments') && payments.length">
                <p class="mb-1 font-bold">{{ tr('invoices.payments') }}</p>
                <table class="w-full text-sm">
                    <tbody>
                        <tr
                            v-for="payment in payments"
                            :key="payment.id"
                            class="border-b"
                        >
                            <td class="py-1">{{ date(payment.paid_on) }}</td>
                            <td class="py-1">
                                {{ tr(`invoices.methods.${payment.method}`) }}
                            </td>
                            <td class="py-1 text-end tabular-nums">
                                {{ money(payment.amount) }}
                            </td>
                        </tr>
                    </tbody>
                </table>
            </section>

            <dl
                class="gap-3"
                :class="
                    colorful
                        ? ['grid', shows('balance') && 'grid-cols-3']
                        : 'ms-auto max-w-72'
                "
            >
                <div
                    :class="
                        colorful
                            ? 'rounded-lg bg-indigo-100 p-3'
                            : 'flex justify-between py-1'
                    "
                >
                    <dt>{{ tr('invoices.total') }}</dt>
                    <dd class="font-bold tabular-nums">
                        {{ money(invoice.amount) }}
                    </dd>
                </div>
                <template v-if="shows('balance')">
                    <div
                        :class="
                            colorful
                                ? 'rounded-lg bg-emerald-100 p-3'
                                : 'flex justify-between py-1'
                        "
                    >
                        <dt>{{ tr('invoices.paid') }}</dt>
                        <dd class="font-bold tabular-nums">
                            {{ money(invoice.paid) }}
                        </dd>
                    </div>
                    <div
                        :class="
                            colorful
                                ? 'rounded-lg bg-amber-100 p-3'
                                : 'flex justify-between border-t-2 border-black py-2 text-lg'
                        "
                    >
                        <dt>{{ tr('invoices.remaining') }}</dt>
                        <dd class="font-bold tabular-nums">
                            {{ money(invoice.remaining) }}
                        </dd>
                    </div>
                </template>
            </dl>

            <footer
                v-if="shows('thanks')"
                class="border-t pt-4 text-center text-sm text-neutral-500"
            >
                {{ tr('invoices.print.thanks') }}
            </footer>
        </article>
    </div>
</template>

<style scoped>
.sheet {
    -webkit-print-color-adjust: exact;
    print-color-adjust: exact;
}

@media print {
    @page {
        size: A4;
        margin: 10mm;
    }
}
</style>
