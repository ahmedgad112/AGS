<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { Plus } from '@lucide/vue';
import { useDebounceFn } from '@vueuse/core';
import { reactive } from 'vue';
import DataPagination from '@/components/DataPagination.vue';
import DocumentStatusBadge from '@/components/DocumentStatusBadge.vue';
import EmptyState from '@/components/EmptyState.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { useCan } from '@/composables/useCan';
import { useFormat } from '@/composables/useFormat';
import { create, index, show } from '@/routes/admin/quotations';
import type { Paginated } from '@/types';

const props = defineProps<{
    quotations: Paginated<{
        id: number;
        code: string;
        title: string;
        client: string | null;
        total: string;
        currency: string;
        valid_until: string | null;
        status: string;
    }>;
    statuses: string[];
    filters: { search: string; status: string };
}>();

defineOptions({
    layout: { breadcrumbs: [{ title: 'nav.quotations', href: index() }] },
});

const can = useCan();
const { date, number } = useFormat();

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
</script>

<template>
    <Head :title="$t('quotations.title')" />

    <div class="flex flex-col gap-4 p-4 md:p-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h1 class="text-2xl font-semibold tracking-tight">
                {{ $t('quotations.title') }}
            </h1>
            <Button v-if="can('quotations.manage')" as-child>
                <Link :href="create()">
                    <Plus class="size-4" />{{ $t('quotations.new') }}
                </Link>
            </Button>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <Input
                v-model="filters.search"
                type="search"
                class="max-w-sm"
                :placeholder="$t('documents.search')"
                :aria-label="$t('documents.search')"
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
                    {{ $t(`documents.statuses.${value}`) }}
                </option>
            </select>
        </div>

        <ul v-if="quotations.data.length" class="divide-y rounded-lg border">
            <li v-for="quotation in quotations.data" :key="quotation.id">
                <Link
                    :href="show(quotation.id)"
                    class="flex flex-wrap items-center justify-between gap-3 p-4 hover:bg-muted"
                >
                    <span class="min-w-0">
                        <span class="block font-medium">
                            <bdi>{{ quotation.code }}</bdi> ·
                            {{ quotation.title }}
                        </span>
                        <span class="text-sm text-muted-foreground">
                            {{ quotation.client }}
                            <template v-if="quotation.valid_until">
                                · {{ date(quotation.valid_until) }}
                            </template>
                        </span>
                    </span>
                    <span class="flex items-center gap-3 text-sm tabular-nums">
                        <span>
                            {{ number(Number(quotation.total)) }}
                            {{ quotation.currency }}
                        </span>
                        <DocumentStatusBadge :status="quotation.status" />
                    </span>
                </Link>
            </li>
        </ul>
        <EmptyState v-else :title="$t('quotations.empty')" />
        <DataPagination :page="quotations" />
    </div>
</template>
