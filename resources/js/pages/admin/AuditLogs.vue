<script setup lang="ts">
import { Deferred, Head } from '@inertiajs/vue3';
import DataPagination from '@/components/DataPagination.vue';
import EmptyState from '@/components/EmptyState.vue';
import { Skeleton } from '@/components/ui/skeleton';
import { useFormat } from '@/composables/useFormat';
import { index } from '@/routes/admin/audit-logs';
import type { Paginated } from '@/types';

type Entry = {
    id: number;
    user: string | null;
    event: string;
    subject: string;
    subject_id: number | null;
    old: Record<string, unknown> | null;
    new: Record<string, unknown> | null;
    ip_address: string | null;
    created_at: string;
};

defineProps<{ logs?: Paginated<Entry> }>();

defineOptions({
    layout: { breadcrumbs: [{ title: 'nav.audit_log', href: index() }] },
});

const { dateTime } = useFormat();
</script>

<template>
    <Head :title="$t('audit.title')" />

    <div class="flex flex-col gap-4 p-4 md:p-6">
        <div>
            <h1 class="text-2xl font-semibold tracking-tight">
                {{ $t('audit.title') }}
            </h1>
            <p class="text-sm text-muted-foreground">
                {{ $t('audit.description') }}
            </p>
        </div>

        <Deferred data="logs">
            <template #fallback>
                <div class="space-y-3">
                    <Skeleton v-for="n in 6" :key="n" class="h-12 w-full" />
                </div>
            </template>

            <template v-if="logs">
                <ul v-if="logs.data.length" class="divide-y rounded-lg border">
                    <li
                        v-for="entry in logs.data"
                        :key="entry.id"
                        class="p-4 text-sm"
                    >
                        <p
                            class="flex flex-wrap items-center justify-between gap-2"
                        >
                            <span class="font-medium">
                                {{ entry.user ?? $t('audit.system') }} ·
                                {{ $t(`audit.events.${entry.event}`) }} ·
                                {{ $t(`audit.subjects.${entry.subject}`) }} #{{
                                    entry.subject_id
                                }}
                            </span>
                            <time
                                class="text-muted-foreground"
                                :datetime="entry.created_at"
                            >
                                {{ dateTime(entry.created_at) }}
                            </time>
                        </p>
                        <details v-if="entry.old || entry.new" class="mt-2">
                            <summary
                                class="cursor-pointer text-muted-foreground"
                            >
                                {{ $t('audit.details') }}
                            </summary>
                            <div class="mt-2 grid gap-2 sm:grid-cols-2">
                                <div v-if="entry.old">
                                    <p class="text-muted-foreground">
                                        {{ $t('audit.before') }}
                                    </p>
                                    <pre
                                        dir="ltr"
                                        class="overflow-x-auto rounded-md bg-muted p-2 text-xs"
                                        >{{ entry.old }}</pre>
                                </div>
                                <div v-if="entry.new">
                                    <p class="text-muted-foreground">
                                        {{ $t('audit.after') }}
                                    </p>
                                    <pre
                                        dir="ltr"
                                        class="overflow-x-auto rounded-md bg-muted p-2 text-xs"
                                        >{{ entry.new }}</pre>
                                </div>
                            </div>
                            <p
                                v-if="entry.ip_address"
                                class="mt-2 text-muted-foreground"
                            >
                                {{ $t('audit.ip') }}:
                                <bdi>{{ entry.ip_address }}</bdi>
                            </p>
                        </details>
                    </li>
                </ul>
                <EmptyState
                    v-else
                    :title="$t('audit.empty')"
                    :hint="$t('audit.empty_hint')"
                />
                <DataPagination :page="logs" class="mt-4" />
            </template>
        </Deferred>
    </div>
</template>
