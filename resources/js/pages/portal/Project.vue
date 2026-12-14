<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { Paperclip } from '@lucide/vue';
import { Badge } from '@/components/ui/badge';
import { useFormat } from '@/composables/useFormat';
import { dashboard } from '@/routes';
import { files as projectFile } from '@/routes/portal/projects';

defineProps<{
    project: {
        id: number;
        code: string;
        name: string;
        status: string;
        progress: number;
        start_on: string | null;
        due_on: string | null;
        notes: string | null;
    };
    milestones: {
        id: number;
        title: string;
        description: string | null;
        due_on: string | null;
        progress: number;
    }[];
    updates: {
        id: number;
        title: string;
        body: string;
        created_at: string;
    }[];
    files: { id: number; name: string }[];
}>();

defineOptions({
    layout: { breadcrumbs: [{ title: 'nav.dashboard', href: dashboard() }] },
});

const { date, number } = useFormat();
</script>

<template>
    <Head :title="project.name" />

    <div class="flex max-w-4xl flex-col gap-6 p-4 md:p-6">
        <div class="space-y-2">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <h1 class="text-2xl font-semibold tracking-tight">
                    {{ project.name }}
                </h1>
                <Badge variant="outline">
                    {{ $t(`projects.statuses.${project.status}`) }}
                </Badge>
            </div>
            <div class="flex items-center gap-3 text-sm">
                <div class="h-2 flex-1 overflow-hidden rounded-full bg-muted">
                    <div
                        class="h-full rounded-full bg-emerald-500"
                        :style="{ width: `${project.progress}%` }"
                    />
                </div>
                <span class="tabular-nums"
                    >{{ number(project.progress) }}%</span
                >
            </div>
            <p class="text-sm text-muted-foreground">
                <template v-if="project.start_on">
                    {{ $t('projects.fields.start_on') }}:
                    {{ date(project.start_on) }}
                </template>
                <template v-if="project.due_on">
                    · {{ $t('projects.fields.due_on') }}:
                    {{ date(project.due_on) }}
                </template>
            </p>
        </div>

        <p
            v-if="project.notes"
            class="rounded-lg border p-5 whitespace-pre-line"
            dir="auto"
        >
            {{ project.notes }}
        </p>

        <section v-if="milestones.length" class="space-y-2">
            <h2 class="font-medium">{{ $t('projects.tabs.milestones') }}</h2>
            <ul class="divide-y rounded-lg border">
                <li v-for="item in milestones" :key="item.id" class="p-4">
                    <div class="flex justify-between gap-3">
                        <span class="font-medium">{{ item.title }}</span>
                        <span class="text-sm tabular-nums"
                            >{{ number(item.progress) }}%</span
                        >
                    </div>
                    <p
                        v-if="item.description"
                        class="text-sm text-muted-foreground"
                        dir="auto"
                    >
                        {{ item.description }}
                    </p>
                    <p v-if="item.due_on" class="text-sm text-muted-foreground">
                        {{ date(item.due_on) }}
                    </p>
                </li>
            </ul>
        </section>

        <section v-if="updates.length" class="space-y-2">
            <h2 class="font-medium">{{ $t('portal.updates') }}</h2>
            <ul class="divide-y rounded-lg border">
                <li v-for="update in updates" :key="update.id" class="p-4">
                    <p class="font-medium">{{ update.title }}</p>
                    <p class="text-sm whitespace-pre-line" dir="auto">
                        {{ update.body }}
                    </p>
                    <p class="text-xs text-muted-foreground">
                        {{ date(update.created_at) }}
                    </p>
                </li>
            </ul>
        </section>

        <section v-if="files.length" class="space-y-2">
            <h2 class="font-medium">{{ $t('projects.tabs.files') }}</h2>
            <ul class="divide-y rounded-lg border">
                <li v-for="file in files" :key="file.id" class="p-3">
                    <a
                        :href="
                            projectFile.url({
                                project: project.id,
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
    </div>
</template>
