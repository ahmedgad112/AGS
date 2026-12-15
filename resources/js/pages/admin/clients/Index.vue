<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { Download, Plus } from '@lucide/vue';
import { useDebounceFn } from '@vueuse/core';
import { computed, reactive } from 'vue';
import DataPagination from '@/components/DataPagination.vue';
import EmptyState from '@/components/EmptyState.vue';
import ViewAsClientButton from '@/components/ViewAsClientButton.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { useCan } from '@/composables/useCan';
import {
    create,
    exportMethod as exportClients,
    index,
    show,
} from '@/routes/admin/clients';
import type { Paginated } from '@/types';

type Row = {
    id: number;
    code: string;
    name: string;
    company: string | null;
    email: string | null;
    type: string;
    status: string;
};

const props = defineProps<{
    clients: Paginated<Row>;
    filters: {
        search: string;
        type: string;
        status: string;
        source: string;
        archived: boolean;
    };
    can_login_as: boolean;
    options: { types: string[]; statuses: string[]; sources: string[] };
}>();

defineOptions({
    layout: { breadcrumbs: [{ title: 'nav.clients', href: index() }] },
});

const can = useCan();
const filters = reactive({ ...props.filters });

const query = computed(() =>
    Object.fromEntries(
        Object.entries(filters)
            .filter(([, value]) => value !== '' && value !== false)
            .map(([key, value]) => [key, value === true ? '1' : value]),
    ),
);

const apply = () =>
    router.get(index.url(), query.value as Record<string, string>, {
        preserveState: true,
        replace: true,
    });

const applySoon = useDebounceFn(apply, 300);

const selects = [
    { key: 'type', all: 'clients.all_types', group: 'types' },
    { key: 'status', all: 'clients.all_statuses', group: 'statuses' },
    { key: 'source', all: 'clients.all_sources', group: 'sources' },
] as const;
</script>

<template>
    <Head :title="$t('clients.title')" />

    <div class="flex flex-col gap-4 p-4 md:p-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h1 class="text-2xl font-semibold tracking-tight">
                {{ $t('clients.title') }}
            </h1>
            <div class="flex gap-2">
                <Button v-if="can('clients.export')" variant="outline" as-child>
                    <a
                        :href="
                            exportClients.url({
                                query: query as Record<string, string>,
                            })
                        "
                    >
                        <Download class="size-4" />{{ $t('clients.export') }}
                    </a>
                </Button>
                <Button v-if="can('clients.create')" as-child>
                    <Link :href="create()">
                        <Plus class="size-4" />{{ $t('clients.new') }}
                    </Link>
                </Button>
            </div>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <Input
                v-model="filters.search"
                type="search"
                class="max-w-sm"
                :placeholder="$t('clients.search')"
                :aria-label="$t('clients.search')"
                @update:model-value="applySoon"
            />
            <select
                v-for="select in selects"
                :key="select.key"
                v-model="filters[select.key]"
                class="h-9 rounded-md border bg-background px-3 text-sm"
                :aria-label="$t(select.all)"
                @change="apply"
            >
                <option value="">{{ $t(select.all) }}</option>
                <option
                    v-for="value in options[select.group]"
                    :key="value"
                    :value="value"
                >
                    {{ $t(`clients.${select.group}.${value}`) }}
                </option>
            </select>
            <label
                v-if="can('clients.delete')"
                class="flex items-center gap-2 text-sm"
            >
                <input
                    v-model="filters.archived"
                    type="checkbox"
                    @change="apply"
                />
                {{ $t('clients.show_archived') }}
            </label>
        </div>

        <ul v-if="clients.data.length" class="cards">
            <li v-for="client in clients.data" :key="client.id">
                <Link
                    :href="show(client.id)"
                    class="flex flex-wrap items-center justify-between gap-3 p-4 hover:bg-muted"
                >
                    <span class="min-w-0">
                        <span class="block font-medium">
                            {{ client.name }}
                            <template v-if="client.company">
                                · {{ client.company }}
                            </template>
                        </span>
                        <span class="text-sm text-muted-foreground">
                            <bdi>{{ client.code }}</bdi>
                            <template v-if="client.email">
                                · <bdi>{{ client.email }}</bdi>
                            </template>
                        </span>
                    </span>
                    <span class="flex gap-2">
                        <Badge variant="outline">
                            {{ $t(`clients.types.${client.type}`) }}
                        </Badge>
                        <Badge
                            :variant="
                                client.status === 'active'
                                    ? 'default'
                                    : 'secondary'
                            "
                        >
                            {{ $t(`clients.statuses.${client.status}`) }}
                        </Badge>
                    </span>
                </Link>
                <div v-if="can_login_as" class="border-t p-3">
                    <ViewAsClientButton :client-id="client.id" />
                </div>
            </li>
        </ul>
        <EmptyState v-else :title="$t('clients.empty')" />
        <DataPagination :page="clients" />
    </div>
</template>
