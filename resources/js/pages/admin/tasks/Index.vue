<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { ChevronLeft, ChevronRight, Plus } from '@lucide/vue';
import { useDebounceFn, useStorage } from '@vueuse/core';
import { computed, reactive, ref } from 'vue';
import { useI18n } from 'vue-i18n';
import { toast } from 'vue-sonner';
import EmptyState from '@/components/EmptyState.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { useFormat } from '@/composables/useFormat';
import { create, index, move, show } from '@/routes/admin/tasks';

type Card = {
    id: number;
    title: string;
    project: string;
    status: string;
    priority: string;
    progress: number;
    position: number;
    due_on: string | null;
    assignees: string[];
    movable: boolean;
};

const props = defineProps<{
    tasks: Card[];
    statuses: string[];
    priorities: string[];
    projects: { id: number; name: string }[];
    filters: {
        search: string;
        project: number | '';
        priority: string;
        mine: boolean;
    };
    canCreate: boolean;
}>();

defineOptions({
    layout: { breadcrumbs: [{ title: 'nav.tasks', href: index() }] },
});

const { locale } = useI18n();
const { date } = useFormat();
const view = useStorage<'board' | 'list' | 'calendar'>('tasks-view', 'board');
const filters = reactive({ ...props.filters });

const apply = () =>
    router.get(
        index.url(),
        {
            ...(filters.search ? { search: filters.search } : {}),
            ...(filters.project ? { project: filters.project } : {}),
            ...(filters.priority ? { priority: filters.priority } : {}),
            ...(filters.mine ? { mine: '1' } : {}),
        },
        { preserveState: true, preserveScroll: true, replace: true },
    );

const applySoon = useDebounceFn(apply, 300);

const columns = computed(() =>
    props.statuses.map((status) => ({
        status,
        cards: props.tasks.filter((task) => task.status === status),
    })),
);

const dragged = ref<Card | null>(null);

// The server is the authority: the page reloads with whatever it accepted.
const moveTo = (card: Card, status: string) => {
    if (!card.movable || card.status === status) {
        return;
    }

    router.patch(
        move.url(card.id),
        { status },
        {
            preserveScroll: true,
            onError: (errors) => toast.error(Object.values(errors)[0]),
        },
    );
};

const drop = (status: string) => {
    if (dragged.value) {
        moveTo(dragged.value, status);
    }

    dragged.value = null;
};

const month = ref(new Date(new Date().getFullYear(), new Date().getMonth(), 1));

const shiftMonth = (by: number) => {
    month.value = new Date(
        month.value.getFullYear(),
        month.value.getMonth() + by,
        1,
    );
};

const monthName = computed(() =>
    new Intl.DateTimeFormat(locale.value === 'ar' ? 'ar-EG' : 'en-GB', {
        month: 'long',
        year: 'numeric',
    }).format(month.value),
);

const days = computed(() => {
    const year = month.value.getFullYear();
    const current = month.value.getMonth();
    const length = new Date(year, current + 1, 0).getDate();
    const pad = (value: number) => String(value).padStart(2, '0');

    return Array.from({ length }, (_, i) => {
        const key = `${year}-${pad(current + 1)}-${pad(i + 1)}`;

        return {
            day: i + 1,
            key,
            tasks: props.tasks.filter((task) => task.due_on === key),
        };
    });
});

// Weeks start on Saturday.
const leading = computed(() => (month.value.getDay() + 1) % 7);
</script>

<template>
    <Head :title="$t('tasks.title')" />

    <div class="flex flex-col gap-4 p-4 md:p-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h1 class="text-2xl font-semibold tracking-tight">
                {{ $t('tasks.title') }}
            </h1>
            <div class="flex flex-wrap gap-2">
                <Button
                    v-for="item in ['board', 'list', 'calendar'] as const"
                    :key="item"
                    size="sm"
                    :variant="view === item ? 'default' : 'outline'"
                    :aria-pressed="view === item"
                    @click="view = item"
                >
                    {{ $t(`tasks.views.${item}`) }}
                </Button>
                <Button v-if="canCreate" size="sm" as-child>
                    <Link
                        :href="
                            create(
                                filters.project
                                    ? { query: { project: filters.project } }
                                    : undefined,
                            )
                        "
                    >
                        <Plus class="size-4" />{{ $t('tasks.new') }}
                    </Link>
                </Button>
            </div>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <Input
                v-model="filters.search"
                type="search"
                class="max-w-xs"
                :placeholder="$t('common.search')"
                :aria-label="$t('common.search')"
                @update:model-value="applySoon"
            />
            <select
                v-model="filters.project"
                class="h-9 rounded-md border bg-background px-3 text-sm"
                :aria-label="$t('tasks.fields.project_id')"
                @change="apply"
            >
                <option value="">{{ $t('tasks.all_projects') }}</option>
                <option
                    v-for="item in projects"
                    :key="item.id"
                    :value="item.id"
                >
                    {{ item.name }}
                </option>
            </select>
            <select
                v-model="filters.priority"
                class="h-9 rounded-md border bg-background px-3 text-sm"
                :aria-label="$t('tasks.fields.priority')"
                @change="apply"
            >
                <option value="">{{ $t('tasks.all_priorities') }}</option>
                <option v-for="value in priorities" :key="value" :value="value">
                    {{ $t(`priorities.${value}`) }}
                </option>
            </select>
            <label class="flex items-center gap-2 text-sm">
                <input v-model="filters.mine" type="checkbox" @change="apply" />
                {{ $t('tasks.mine') }}
            </label>
        </div>

        <div v-if="view === 'board'" class="flex gap-3 overflow-x-auto pb-2">
            <section
                v-for="column in columns"
                :key="column.status"
                class="flex w-64 shrink-0 flex-col gap-2 rounded-lg bg-muted p-2"
                :aria-label="$t(`tasks.statuses.${column.status}`)"
                @dragover.prevent
                @drop="drop(column.status)"
            >
                <h2 class="flex justify-between px-1 text-sm font-medium">
                    {{ $t(`tasks.statuses.${column.status}`) }}
                    <span class="text-muted-foreground">
                        {{ column.cards.length }}
                    </span>
                </h2>
                <article
                    v-for="card in column.cards"
                    :key="card.id"
                    :draggable="card.movable"
                    class="space-y-2 rounded-md border bg-card p-3"
                    :class="card.movable ? 'cursor-grab' : ''"
                    @dragstart="dragged = card"
                    @dragend="dragged = null"
                >
                    <Link :href="show(card.id)" class="font-medium">
                        {{ card.title }}
                    </Link>
                    <p class="text-xs text-muted-foreground">
                        {{ card.project }}
                        <template v-if="card.due_on">
                            · {{ date(card.due_on) }}
                        </template>
                    </p>
                    <p v-if="card.assignees.length" class="text-xs">
                        {{ card.assignees.join('، ') }}
                    </p>
                    <div class="flex items-center justify-between gap-2">
                        <Badge variant="outline">
                            {{ $t(`priorities.${card.priority}`) }}
                        </Badge>
                        <!-- For touch and keyboard, where dragging is not possible. -->
                        <select
                            v-if="card.movable"
                            :value="card.status"
                            class="rounded border bg-background p-1 text-xs"
                            :aria-label="$t('common.status')"
                            @change="
                                moveTo(
                                    card,
                                    ($event.target as HTMLSelectElement).value,
                                )
                            "
                        >
                            <option
                                v-for="value in statuses"
                                :key="value"
                                :value="value"
                            >
                                {{ $t(`tasks.statuses.${value}`) }}
                            </option>
                        </select>
                    </div>
                </article>
            </section>
        </div>

        <template v-else-if="view === 'list'">
            <ul v-if="tasks.length" class="divide-y rounded-lg border">
                <li v-for="task in tasks" :key="task.id">
                    <Link
                        :href="show(task.id)"
                        class="flex flex-wrap items-center justify-between gap-2 p-4 hover:bg-muted"
                    >
                        <span>
                            <span class="font-medium">{{ task.title }}</span>
                            <span class="block text-sm text-muted-foreground">
                                {{ task.project }}
                                <template v-if="task.due_on">
                                    · {{ date(task.due_on) }}
                                </template>
                            </span>
                        </span>
                        <Badge variant="secondary">
                            {{ $t(`tasks.statuses.${task.status}`) }}
                        </Badge>
                    </Link>
                </li>
            </ul>
            <EmptyState v-else :title="$t('tasks.empty')" />
        </template>

        <div v-else class="space-y-3">
            <div class="flex items-center gap-2">
                <Button
                    variant="outline"
                    size="icon"
                    :aria-label="$t('common.previous')"
                    @click="shiftMonth(-1)"
                >
                    <ChevronLeft class="size-4 rtl:rotate-180" />
                </Button>
                <h2 class="min-w-40 text-center font-medium">
                    {{ monthName }}
                </h2>
                <Button
                    variant="outline"
                    size="icon"
                    :aria-label="$t('common.next')"
                    @click="shiftMonth(1)"
                >
                    <ChevronRight class="size-4 rtl:rotate-180" />
                </Button>
            </div>
            <div class="grid gap-1 sm:grid-cols-7">
                <div
                    v-for="blank in leading"
                    :key="`blank-${blank}`"
                    class="hidden sm:block"
                />
                <div
                    v-for="cell in days"
                    :key="cell.key"
                    class="min-h-20 rounded-md border p-1 text-xs"
                    :class="cell.tasks.length ? '' : 'hidden sm:block'"
                >
                    <p class="text-muted-foreground">{{ cell.day }}</p>
                    <Link
                        v-for="task in cell.tasks"
                        :key="task.id"
                        :href="show(task.id)"
                        class="mt-1 block truncate rounded bg-muted px-1 py-0.5"
                        :class="
                            task.status === 'completed' ? 'line-through' : ''
                        "
                    >
                        {{ task.title }}
                    </Link>
                </div>
            </div>
        </div>
    </div>
</template>
