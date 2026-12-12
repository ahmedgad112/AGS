<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { Plus } from '@lucide/vue';
import { useDebounceFn } from '@vueuse/core';
import { reactive } from 'vue';
import DataPagination from '@/components/DataPagination.vue';
import EmptyState from '@/components/EmptyState.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { useCan } from '@/composables/useCan';
import { useFormat } from '@/composables/useFormat';
import { create, index, restore, show } from '@/routes/admin/projects';
import type { Paginated } from '@/types';

type Row = {
    id: number;
    code: string;
    name: string;
    client: string | null;
    manager: string | null;
    partner: string | null;
    status: string;
    priority: string;
    progress: number;
    due_on: string | null;
};

const props = defineProps<{
    projects: Paginated<Row>;
    statuses: string[];
    partners: { id: number; name: string }[];
    filters: {
        search: string;
        status: string;
        overdue: boolean;
        archived: boolean;
        source: string;
    };
}>();

defineOptions({
    layout: { breadcrumbs: [{ title: 'nav.projects', href: index() }] },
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
            ...(filters.overdue ? { overdue: '1' } : {}),
            ...(filters.archived ? { archived: '1' } : {}),
            ...(filters.source ? { source: filters.source } : {}),
        },
        { preserveState: true, replace: true },
    );

const applySoon = useDebounceFn(apply, 300);
</script>

<template>
    <Head :title="$t('projects.title')" />

    <div class="flex flex-col gap-4 p-4 md:p-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h1 class="text-2xl font-semibold tracking-tight">
                {{ $t('projects.title') }}
            </h1>
            <Button v-if="can('projects.create')" as-child>
                <Link :href="create()">
                    <Plus class="size-4" />{{ $t('projects.new') }}
                </Link>
            </Button>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <Input
                v-model="filters.search"
                type="search"
                class="max-w-sm"
                :placeholder="$t('projects.search')"
                :aria-label="$t('projects.search')"
                @update:model-value="applySoon"
            />
            <select
                v-model="filters.status"
                class="h-9 rounded-md border bg-background px-3 text-sm"
                :aria-label="$t('common.status')"
                @change="apply"
            >
                <option value="">{{ $t('projects.all_statuses') }}</option>
                <option v-for="value in statuses" :key="value" :value="value">
                    {{ $t(`projects.statuses.${value}`) }}
                </option>
            </select>
            <select
                v-model="filters.source"
                class="h-9 rounded-md border bg-background px-3 text-sm"
                :aria-label="$t('projects.source.label')"
                @change="apply"
            >
                <option value="">{{ $t('projects.source.all') }}</option>
                <option value="mine">{{ $t('projects.source.mine') }}</option>
                <option
                    v-for="partner in partners"
                    :key="partner.id"
                    :value="String(partner.id)"
                >
                    {{ partner.name }}
                </option>
            </select>
            <label class="flex items-center gap-2 text-sm">
                <input
                    v-model="filters.overdue"
                    type="checkbox"
                    @change="apply"
                />
                {{ $t('projects.overdue_only') }}
            </label>
            <label
                v-if="can('projects.delete')"
                class="flex items-center gap-2 text-sm"
            >
                <input
                    v-model="filters.archived"
                    type="checkbox"
                    @change="apply"
                />
                {{ $t('projects.show_archived') }}
            </label>
        </div>

        <ul v-if="projects.data.length" class="divide-y rounded-lg border">
            <li v-for="project in projects.data" :key="project.id">
                <div
                    v-if="filters.archived"
                    class="flex flex-wrap items-center justify-between gap-3 p-4"
                >
                    <span
                        ><span class="font-medium">{{
                            project.name
                        }}</span> <bdi class="text-sm text-muted-foreground">{{
                            project.code
                        }}</bdi></span
                    >
                    <Button
                        variant="outline"
                        size="sm"
                        @click="router.put(restore.url(project.id))"
                    >
                        {{ $t('clients.restore') }}
                    </Button>
                </div>
                <Link
                    v-else
                    :href="show(project.id)"
                    class="flex flex-wrap items-center justify-between gap-3 p-4 hover:bg-muted"
                >
                    <span class="min-w-0">
                        <span class="block font-medium">{{
                            project.name
                        }}</span>
                        <span class="text-sm text-muted-foreground">
                            <bdi>{{ project.code }}</bdi> · {{ project.client }}
                            <template v-if="project.manager">
                                · {{ project.manager }}
                            </template>
                            <template v-if="project.due_on">
                                · {{ date(project.due_on) }}
                            </template>
                        </span>
                    </span>
                    <span class="flex items-center gap-2">
                        <Badge
                            :variant="project.partner ? 'default' : 'outline'"
                        >
                            {{ project.partner ?? $t('projects.source.mine') }}
                        </Badge>
                        <span class="text-sm tabular-nums">
                            {{ project.progress }}%
                        </span>
                        <Badge variant="outline">
                            {{ $t(`priorities.${project.priority}`) }}
                        </Badge>
                        <Badge variant="secondary">
                            {{ $t(`projects.statuses.${project.status}`) }}
                        </Badge>
                    </span>
                </Link>
            </li>
        </ul>
        <EmptyState v-else :title="$t('projects.empty')" />
        <DataPagination :page="projects" />
    </div>
</template>
