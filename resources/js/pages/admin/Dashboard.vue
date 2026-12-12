<script setup lang="ts">
import { Head, Link, usePage } from '@inertiajs/vue3';
import { Contact, ShieldCheck, UserCheck, Users } from '@lucide/vue';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { useFormat } from '@/composables/useFormat';
import { show as showProject } from '@/routes/admin/projects';
import { dashboard } from '@/routes/admin';

const props = defineProps<{
    stats: { users: number; activeUsers: number; roles: number };
    clients: { total: number; active: number } | null;
    projects: {
        total: number;
        active: number;
        completed: number;
        pending: number;
        overdue: number;
        cancelled: number;
        deadlines: { id: number; name: string; due_on: string }[];
    } | null;
}>();

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'nav.dashboard', href: dashboard() }],
    },
});

const page = usePage();
const { number, date } = useFormat();

const projectCounts = [
    'total',
    'active',
    'completed',
    'pending',
    'overdue',
    'cancelled',
] as const;

// Full class names, so Tailwind can find them.
const tones = {
    indigo: 'border-indigo-500/30 bg-indigo-500/10 text-indigo-700 dark:text-indigo-300',
    emerald:
        'border-emerald-500/30 bg-emerald-500/10 text-emerald-700 dark:text-emerald-300',
    sky: 'border-sky-500/30 bg-sky-500/10 text-sky-700 dark:text-sky-300',
    violet: 'border-violet-500/30 bg-violet-500/10 text-violet-700 dark:text-violet-300',
    amber: 'border-amber-500/30 bg-amber-500/10 text-amber-700 dark:text-amber-300',
    rose: 'border-rose-500/30 bg-rose-500/10 text-rose-700 dark:text-rose-300',
    slate: 'border-slate-500/30 bg-slate-500/10 text-slate-700 dark:text-slate-300',
};

const projectTones: Record<(typeof projectCounts)[number], string> = {
    total: tones.indigo,
    active: tones.sky,
    completed: tones.emerald,
    pending: tones.amber,
    overdue: tones.rose,
    cancelled: tones.slate,
};

const cards = [
    ...(props.clients
        ? [
              {
                  key: 'clients',
                  icon: Contact,
                  tone: tones.indigo,
                  value: () => props.clients!.total,
              },
              {
                  key: 'active_clients',
                  icon: Contact,
                  tone: tones.emerald,
                  value: () => props.clients!.active,
              },
          ]
        : []),
    {
        key: 'users',
        icon: Users,
        tone: tones.sky,
        value: () => props.stats.users,
    },
    {
        key: 'active_users',
        icon: UserCheck,
        tone: tones.violet,
        value: () => props.stats.activeUsers,
    },
    {
        key: 'roles',
        icon: ShieldCheck,
        tone: tones.amber,
        value: () => props.stats.roles,
    },
];
</script>

<template>
    <Head :title="$t('dashboard.title')" />

    <div class="flex flex-col gap-6 p-4 md:p-6">
        <h1
            class="rounded-xl bg-linear-to-r from-indigo-600 via-violet-600 to-fuchsia-600 p-6 text-2xl font-semibold tracking-tight text-white"
        >
            {{ $t('dashboard.welcome', { name: page.props.auth.user.name }) }}
        </h1>
        <div class="grid gap-4 sm:grid-cols-3 lg:grid-cols-5">
            <Card v-for="card in cards" :key="card.key" :class="card.tone">
                <CardHeader class="flex flex-row items-center justify-between">
                    <CardTitle class="text-sm font-medium">
                        {{ $t(`dashboard.${card.key}`) }}
                    </CardTitle>
                    <component :is="card.icon" class="size-5" />
                </CardHeader>
                <CardContent class="text-3xl font-semibold tabular-nums">
                    {{ number(card.value()) }}
                </CardContent>
            </Card>
        </div>
        <template v-if="projects">
            <dl class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-6">
                <div
                    v-for="key in projectCounts"
                    :key="key"
                    class="rounded-lg border p-4"
                    :class="projectTones[key]"
                >
                    <dt class="text-sm">
                        {{ $t(`dashboard.${key}_projects`) }}
                    </dt>
                    <dd class="text-2xl font-semibold tabular-nums">
                        {{ number(projects[key]) }}
                    </dd>
                </div>
            </dl>
            <section
                v-if="projects.deadlines.length"
                class="rounded-lg border border-s-4 border-s-violet-500 p-5"
            >
                <h2 class="mb-2 font-medium">
                    {{ $t('dashboard.deadlines') }}
                </h2>
                <ul class="space-y-1">
                    <li
                        v-for="item in projects.deadlines"
                        :key="item.id"
                        class="flex justify-between gap-3"
                    >
                        <Link
                            :href="showProject(item.id)"
                            class="text-indigo-700 underline dark:text-indigo-300"
                        >
                            {{ item.name }}
                        </Link>
                        <span class="text-sm text-muted-foreground">
                            {{ date(item.due_on) }}
                        </span>
                    </li>
                </ul>
            </section>
        </template>
    </div>
</template>
