<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import DataPagination from '@/components/DataPagination.vue';
import EmptyState from '@/components/EmptyState.vue';
import { Badge } from '@/components/ui/badge';
import { useFormat } from '@/composables/useFormat';
import { index, show } from '@/routes/admin/leads';
import type { Paginated } from '@/types';

defineProps<{
    leads: Paginated<{
        id: number;
        name: string;
        email: string;
        status: string;
        created_at: string;
    }>;
    statuses: string[];
    filters: { status: string };
}>();

defineOptions({
    layout: { breadcrumbs: [{ title: 'nav.leads', href: index() }] },
});

const { dateTime } = useFormat();

const filter = (event: Event) => {
    const status = (event.target as HTMLSelectElement).value;

    router.get(index.url(), status ? { status } : {}, {
        preserveState: true,
        replace: true,
    });
};
</script>

<template>
    <Head :title="$t('leads.title')" />

    <div class="flex flex-col gap-4 p-4 md:p-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h1 class="text-2xl font-semibold tracking-tight">
                {{ $t('leads.title') }}
            </h1>
            <select
                :value="filters.status"
                class="h-9 rounded-md border bg-background px-3 text-sm"
                :aria-label="$t('common.status')"
                @change="filter"
            >
                <option value="">{{ $t('leads.all') }}</option>
                <option
                    v-for="status in statuses"
                    :key="status"
                    :value="status"
                >
                    {{ $t(`leads.statuses.${status}`) }}
                </option>
            </select>
        </div>

        <ul v-if="leads.data.length" class="divide-y rounded-lg border">
            <li v-for="lead in leads.data" :key="lead.id">
                <Link
                    :href="show(lead.id)"
                    class="flex flex-wrap items-center justify-between gap-3 p-4 hover:bg-muted"
                >
                    <span>
                        <span class="font-medium">{{ lead.name }}</span> ·
                        <bdi class="text-muted-foreground">{{
                            lead.email
                        }}</bdi>
                    </span>
                    <span
                        class="flex items-center gap-3 text-sm text-muted-foreground"
                    >
                        {{ dateTime(lead.created_at) }}
                        <Badge variant="secondary">{{
                            $t(`leads.statuses.${lead.status}`)
                        }}</Badge>
                    </span>
                </Link>
            </li>
        </ul>
        <EmptyState v-else :title="$t('leads.empty')" />
        <DataPagination :page="leads" />
    </div>
</template>
