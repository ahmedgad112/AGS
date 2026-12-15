<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { Plus } from '@lucide/vue';
import { useDebounceFn } from '@vueuse/core';
import { reactive } from 'vue';
import DataPagination from '@/components/DataPagination.vue';
import EmptyState from '@/components/EmptyState.vue';
import InvoiceStatusBadge from '@/components/InvoiceStatusBadge.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { useCan } from '@/composables/useCan';
import { useFormat } from '@/composables/useFormat';
import { create, index, show } from '@/routes/admin/invoices';
import { show as showProject } from '@/routes/admin/projects';
import type { Paginated } from '@/types';

type Row = {
    id: number;
    code: string;
    project: string | null;
    client: string | null;
    amount: string;
    paid: string;
    remaining: string;
    currency: string;
    due_on: string | null;
    status: string;
    published: boolean;
};

const props = defineProps<{
    invoices: Paginated<Row>;
    statuses: string[];
    filters: { search: string; status: string };
    totals: {
        currency: string;
        total: string;
        paid: string;
        remaining: string;
    }[];
    shares: {
        project_id: number;
        project: string;
        partner: string;
        currency: string;
        total: string;
        paid: string;
        remaining: string;
    }[];
}>();

defineOptions({
    layout: { breadcrumbs: [{ title: 'nav.invoices', href: index() }] },
});

const can = useCan();
const { date, number } = useFormat();
const money = (value: string, currency: string) =>
    `${number(Number(value))} ${currency}`;

const filters = reactive({ ...props.filters });

const apply = () =>
    router.get(
        index.url(),
        {
            ...(filters.search ? { search: filters.search } : {}),
            ...(filters.status ? { status: filters.status } : {}),
        },
        { preserveState: true, replace: true },
    );

const applySoon = useDebounceFn(apply, 300);

const cards = [
    {
        key: 'total',
        tone: 'border-indigo-500/30 bg-indigo-500/10 text-indigo-700 dark:text-indigo-300',
    },
    {
        key: 'paid',
        tone: 'border-emerald-500/30 bg-emerald-500/10 text-emerald-700 dark:text-emerald-300',
    },
    {
        key: 'remaining',
        tone: 'border-amber-500/30 bg-amber-500/10 text-amber-700 dark:text-amber-300',
    },
] as const;
</script>

<template>
    <Head :title="$t('invoices.title')" />

    <div class="flex flex-col gap-4 p-4 md:p-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h1 class="text-2xl font-semibold tracking-tight">
                {{ $t('invoices.title') }}
            </h1>
            <Button v-if="can('invoices.manage')" as-child>
                <Link :href="create()">
                    <Plus class="size-4" />{{ $t('invoices.new') }}
                </Link>
            </Button>
        </div>

        <dl
            v-for="row in totals"
            :key="row.currency"
            class="grid gap-3 sm:grid-cols-3"
        >
            <div
                v-for="card in cards"
                :key="card.key"
                class="rounded-lg border p-4"
                :class="card.tone"
            >
                <dt class="text-sm">{{ $t(`invoices.${card.key}`) }}</dt>
                <dd class="text-2xl font-semibold tabular-nums">
                    {{ money(row[card.key], row.currency) }}
                </dd>
            </div>
        </dl>

        <div class="flex flex-wrap items-center gap-2">
            <Input
                v-model="filters.search"
                type="search"
                class="max-w-sm"
                :placeholder="$t('invoices.search')"
                :aria-label="$t('invoices.search')"
                @update:model-value="applySoon"
            />
            <select
                v-model="filters.status"
                class="h-9 rounded-md border bg-background px-3 text-sm"
                :aria-label="$t('common.status')"
                @change="apply"
            >
                <option value="">{{ $t('invoices.all') }}</option>
                <option v-for="value in statuses" :key="value" :value="value">
                    {{ $t(`invoices.statuses.${value}`) }}
                </option>
            </select>
        </div>

        <ul v-if="invoices.data.length" class="cards">
            <li v-for="invoice in invoices.data" :key="invoice.id">
                <Link
                    :href="show(invoice.id)"
                    class="flex flex-wrap items-center justify-between gap-3 p-4 hover:bg-muted"
                >
                    <span class="min-w-0">
                        <span class="block font-medium">
                            <bdi>{{ invoice.code }}</bdi> ·
                            {{ invoice.project }}
                        </span>
                        <span class="text-sm text-muted-foreground">
                            {{ invoice.client }}
                            <template v-if="invoice.due_on">
                                · {{ date(invoice.due_on) }}
                            </template>
                        </span>
                    </span>
                    <span
                        class="flex flex-wrap items-center gap-3 text-sm tabular-nums"
                    >
                        <span>{{
                            money(invoice.amount, invoice.currency)
                        }}</span>
                        <span class="text-muted-foreground">
                            {{ $t('invoices.paid') }}:
                            {{ money(invoice.paid, invoice.currency) }}
                        </span>
                        <Badge v-if="invoice.published" variant="secondary">
                            {{ $t('invoices.published') }}
                        </Badge>
                        <InvoiceStatusBadge :status="invoice.status" />
                    </span>
                </Link>
            </li>
        </ul>
        <EmptyState v-else :title="$t('invoices.empty')" />
        <DataPagination :page="invoices" />

        <section v-if="shares.length" class="space-y-2">
            <h2 class="font-medium">{{ $t('invoices.shares_due') }}</h2>
            <ul class="cards">
                <li v-for="share in shares" :key="share.project_id">
                    <Link
                        :href="showProject(share.project_id)"
                        class="flex flex-wrap items-center justify-between gap-3 p-4 hover:bg-muted"
                    >
                        <span class="font-medium">
                            {{ share.partner }} · {{ share.project }}
                        </span>
                        <span class="text-sm tabular-nums">
                            {{ $t('invoices.paid') }}:
                            {{ money(share.paid, share.currency) }} ·
                            {{ $t('invoices.remaining') }}:
                            {{ money(share.remaining, share.currency) }}
                        </span>
                    </Link>
                </li>
            </ul>
        </section>
    </div>
</template>
