<script setup lang="ts">
import { Head, Link, usePage } from '@inertiajs/vue3';
import {
    Eye,
    FileSignature,
    FileText,
    FolderKanban,
    Paperclip,
    Receipt,
    Wallet,
} from '@lucide/vue';
import { computed } from 'vue';
import DocumentStatusBadge from '@/components/DocumentStatusBadge.vue';
import InvoiceStatusBadge from '@/components/InvoiceStatusBadge.vue';
import { Badge } from '@/components/ui/badge';
import { useFormat } from '@/composables/useFormat';
import { dashboard } from '@/routes';
import { print as openContract, files } from '@/routes/portal/contracts';
import { print as openInvoice } from '@/routes/portal/invoices';
import { show as showProject } from '@/routes/portal/projects';
import { print as openQuotation } from '@/routes/portal/quotations';

const props = defineProps<{
    projects: {
        id: number;
        code: string;
        name: string;
        status: string;
        progress: number;
        due_on: string | null;
    }[];
    invoices: {
        id: number;
        code: string;
        project: string | null;
        amount: string;
        paid: string;
        remaining: string;
        currency: string;
        due_on: string | null;
        status: string;
    }[];
    quotations: {
        id: number;
        code: string;
        title: string;
        total: string;
        currency: string;
        status: string;
    }[];
    contracts: {
        id: number;
        code: string;
        title: string;
        status: string;
        files: { id: number; name: string }[];
    }[];
}>();

defineOptions({
    layout: { breadcrumbs: [{ title: 'nav.dashboard', href: dashboard() }] },
});

const page = usePage();
const { date, number } = useFormat();
const money = (value: string | number, currency: string) =>
    `${number(Number(value))} ${currency}`;

// What is still to be paid, one figure per currency.
const due = computed(() => {
    const totals = new Map<string, number>();

    for (const invoice of props.invoices) {
        totals.set(
            invoice.currency,
            (totals.get(invoice.currency) ?? 0) + Number(invoice.remaining),
        );
    }

    return [...totals].map(([currency, total]) => money(total, currency));
});

const stats = computed(() => [
    {
        key: 'portal.projects',
        value: number(props.projects.length),
        icon: FolderKanban,
        tone: 'bg-sky-500/10 text-sky-600 dark:text-sky-300',
    },
    {
        key: 'portal.due',
        value: due.value.join(' · ') || number(0),
        icon: Wallet,
        tone: 'bg-amber-500/10 text-amber-600 dark:text-amber-300',
    },
    {
        key: 'contracts.title',
        value: number(props.contracts.length),
        icon: FileSignature,
        tone: 'bg-violet-500/10 text-violet-600 dark:text-violet-300',
    },
]);

const paidShare = (amount: string, paid: string) =>
    Number(amount) > 0
        ? Math.min(100, (Number(paid) / Number(amount)) * 100)
        : 0;
</script>

<template>
    <Head :title="$t('dashboard.title')" />

    <div class="mx-auto flex w-full max-w-5xl flex-col gap-8 p-4 md:p-8">
        <header
            class="rounded-2xl bg-linear-to-r from-indigo-600 via-violet-600 to-fuchsia-600 p-6 text-white md:p-8"
        >
            <h1 class="text-2xl font-bold md:text-3xl">
                {{
                    $t('dashboard.welcome', {
                        name:
                            page.props.previewing ?? page.props.auth.user.name,
                    })
                }}
            </h1>
            <p class="mt-1 text-sm text-white/85">{{ $t('portal.intro') }}</p>
        </header>

        <dl class="grid gap-3 sm:grid-cols-3">
            <div
                v-for="stat in stats"
                :key="stat.key"
                class="flex items-center gap-3 rounded-xl border bg-card p-4"
            >
                <span class="rounded-lg p-3" :class="stat.tone">
                    <component :is="stat.icon" class="size-5" />
                </span>
                <div class="min-w-0">
                    <dt class="text-sm text-muted-foreground">
                        {{ $t(stat.key) }}
                    </dt>
                    <dd class="text-xl font-semibold tabular-nums">
                        {{ stat.value }}
                    </dd>
                </div>
            </div>
        </dl>

        <section v-if="projects.length" class="space-y-3">
            <h2 class="flex items-center gap-2 text-lg font-semibold">
                <FolderKanban class="size-5" />{{ $t('portal.projects') }}
            </h2>
            <ul class="grid gap-3 md:grid-cols-2">
                <li v-for="project in projects" :key="project.id">
                    <Link
                        :href="showProject(project.id)"
                        class="block h-full space-y-3 rounded-xl border bg-card p-5 transition-colors hover:border-primary/40"
                    >
                        <span class="flex items-start justify-between gap-2">
                            <span class="font-semibold">{{
                                project.name
                            }}</span>
                            <Badge variant="outline">
                                {{ $t(`projects.statuses.${project.status}`) }}
                            </Badge>
                        </span>
                        <span class="flex items-center gap-3 text-sm">
                            <span
                                class="h-2 flex-1 overflow-hidden rounded-full bg-muted"
                            >
                                <span
                                    class="block h-full rounded-full bg-emerald-500"
                                    :style="{ width: `${project.progress}%` }"
                                />
                            </span>
                            <span class="tabular-nums"
                                >{{ number(project.progress) }}%</span
                            >
                        </span>
                        <span
                            v-if="project.due_on"
                            class="block text-sm text-muted-foreground"
                        >
                            {{ $t('projects.fields.due_on') }}:
                            {{ date(project.due_on) }}
                        </span>
                    </Link>
                </li>
            </ul>
        </section>

        <section v-if="invoices.length" class="space-y-3">
            <h2 class="flex items-center gap-2 text-lg font-semibold">
                <Receipt class="size-5" />{{ $t('invoices.title') }}
            </h2>
            <ul class="grid gap-3">
                <li v-for="invoice in invoices" :key="invoice.id">
                    <Link
                        :href="openInvoice(invoice.id)"
                        class="block space-y-3 rounded-xl border bg-card p-5 transition-colors hover:border-primary/40"
                    >
                        <span
                            class="flex flex-wrap items-center justify-between gap-2"
                        >
                            <span class="font-semibold">
                                {{ invoice.project }}
                                <bdi
                                    class="text-sm font-normal text-muted-foreground"
                                    >{{ invoice.code }}</bdi
                                >
                            </span>
                            <span class="flex items-center gap-3">
                                <InvoiceStatusBadge :status="invoice.status" />
                                <Eye class="size-4 text-muted-foreground" />
                            </span>
                        </span>
                        <span
                            class="block h-2 overflow-hidden rounded-full bg-muted"
                        >
                            <span
                                class="block h-full rounded-full bg-emerald-500"
                                :style="{
                                    width: `${paidShare(invoice.amount, invoice.paid)}%`,
                                }"
                            />
                        </span>
                        <span
                            class="flex flex-wrap justify-between gap-2 text-sm tabular-nums"
                        >
                            <span>
                                {{ $t('invoices.total') }}:
                                {{ money(invoice.amount, invoice.currency) }}
                            </span>
                            <span class="text-emerald-600">
                                {{ $t('invoices.paid') }}:
                                {{ money(invoice.paid, invoice.currency) }}
                            </span>
                            <span class="font-semibold">
                                {{ $t('invoices.remaining') }}:
                                {{ money(invoice.remaining, invoice.currency) }}
                            </span>
                        </span>
                    </Link>
                </li>
            </ul>
        </section>

        <section v-if="quotations.length" class="space-y-3">
            <h2 class="flex items-center gap-2 text-lg font-semibold">
                <FileText class="size-5" />{{ $t('quotations.title') }}
            </h2>
            <ul class="grid gap-3">
                <li v-for="quotation in quotations" :key="quotation.id">
                    <Link
                        :href="openQuotation(quotation.id)"
                        class="flex flex-wrap items-center justify-between gap-3 rounded-xl border bg-card p-5 transition-colors hover:border-primary/40"
                    >
                        <span class="font-semibold">
                            {{ quotation.title }}
                            <bdi
                                class="text-sm font-normal text-muted-foreground"
                                >{{ quotation.code }}</bdi
                            >
                        </span>
                        <span class="flex items-center gap-3 text-sm">
                            <span class="tabular-nums">{{
                                money(quotation.total, quotation.currency)
                            }}</span>
                            <DocumentStatusBadge :status="quotation.status" />
                            <Eye class="size-4 text-muted-foreground" />
                        </span>
                    </Link>
                </li>
            </ul>
        </section>

        <section v-if="contracts.length" class="space-y-3">
            <h2 class="flex items-center gap-2 text-lg font-semibold">
                <FileSignature class="size-5" />{{ $t('contracts.title') }}
            </h2>
            <ul class="grid gap-3">
                <li
                    v-for="contract in contracts"
                    :key="contract.id"
                    class="space-y-2 rounded-xl border bg-card p-5"
                >
                    <Link
                        :href="openContract(contract.id)"
                        class="flex flex-wrap items-center justify-between gap-3 hover:underline"
                    >
                        <span class="font-semibold">
                            {{ contract.title }}
                            <bdi
                                class="text-sm font-normal text-muted-foreground"
                                >{{ contract.code }}</bdi
                            >
                        </span>
                        <span class="flex items-center gap-3">
                            <DocumentStatusBadge :status="contract.status" />
                            <Eye class="size-4 text-muted-foreground" />
                        </span>
                    </Link>
                    <a
                        v-for="file in contract.files"
                        :key="file.id"
                        :href="
                            files.url({
                                contract: contract.id,
                                attachment: file.id,
                            })
                        "
                        class="flex items-center gap-2 text-sm underline"
                    >
                        <Paperclip class="size-4" /><bdi>{{ file.name }}</bdi>
                    </a>
                </li>
            </ul>
        </section>

        <p
            v-if="
                !projects.length &&
                !invoices.length &&
                !quotations.length &&
                !contracts.length
            "
            class="rounded-xl border border-dashed p-10 text-center text-muted-foreground"
        >
            {{ $t('portal.nothing') }}
        </p>
    </div>
</template>
