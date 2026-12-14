<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { Plus, Upload } from '@lucide/vue';
import { useDebounceFn } from '@vueuse/core';
import { reactive } from 'vue';
import DataPagination from '@/components/DataPagination.vue';
import DocumentStatusBadge from '@/components/DocumentStatusBadge.vue';
import EmptyState from '@/components/EmptyState.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { useCan } from '@/composables/useCan';
import { useFormat } from '@/composables/useFormat';
import { create, index, show } from '@/routes/admin/contracts';
import type { Paginated } from '@/types';

const props = defineProps<{
    contracts: Paginated<{
        id: number;
        code: string;
        title: string;
        client: string | null;
        party_type: string;
        status: string;
        issued_on: string;
    }>;
    statuses: string[];
    filters: { search: string; status: string };
}>();

defineOptions({
    layout: { breadcrumbs: [{ title: 'nav.contracts', href: index() }] },
});

const can = useCan();
const { date } = useFormat();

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
    <Head :title="$t('contracts.title')" />

    <div class="flex flex-col gap-4 p-4 md:p-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h1 class="text-2xl font-semibold tracking-tight">
                {{ $t('contracts.title') }}
            </h1>
            <div v-if="can('contracts.manage')" class="flex flex-wrap gap-2">
                <Button variant="outline" as-child>
                    <Link :href="create({ query: { upload: 1 } })">
                        <Upload class="size-4" />{{ $t('contracts.upload') }}
                    </Link>
                </Button>
                <Button as-child>
                    <Link :href="create()">
                        <Plus class="size-4" />{{ $t('contracts.new') }}
                    </Link>
                </Button>
            </div>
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

        <ul v-if="contracts.data.length" class="divide-y rounded-lg border">
            <li v-for="contract in contracts.data" :key="contract.id">
                <Link
                    :href="show(contract.id)"
                    class="flex flex-wrap items-center justify-between gap-3 p-4 hover:bg-muted"
                >
                    <span class="min-w-0">
                        <span class="block font-medium">
                            <bdi>{{ contract.code }}</bdi> ·
                            {{ contract.title }}
                        </span>
                        <span class="text-sm text-muted-foreground">
                            {{ contract.client }} ·
                            {{ $t(`contracts.parties.${contract.party_type}`) }}
                            ·
                            {{ date(contract.issued_on) }}
                        </span>
                    </span>
                    <DocumentStatusBadge :status="contract.status" />
                </Link>
            </li>
        </ul>
        <EmptyState v-else :title="$t('contracts.empty')" />
        <DataPagination :page="contracts" />
    </div>
</template>
