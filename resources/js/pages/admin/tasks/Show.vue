<script setup lang="ts">
import DeleteButton from '@/components/DeleteButton.vue';
import { destroy as destroyComment } from '@/routes/admin/tasks/comments';
import { destroy as destroyFile } from '@/routes/admin/tasks/files';
import { destroy as destroyTime } from '@/routes/admin/tasks/time';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { Download, Pencil, Trash2 } from '@lucide/vue';
import { ref } from 'vue';
import ConfirmDialog from '@/components/ConfirmDialog.vue';
import InputError from '@/components/InputError.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { localDateTime, useFormat } from '@/composables/useFormat';
import { show as showProject } from '@/routes/admin/projects';
import { destroy, edit, index, move, show } from '@/routes/admin/tasks';
import { store as storeComment } from '@/routes/admin/tasks/comments';
import { download, store as storeFile } from '@/routes/admin/tasks/files';
import { store as storeTime } from '@/routes/admin/tasks/time';

type Summary = { id: number; title: string; status: string };

const props = defineProps<{
    task: Summary &
        Record<string, any> & {
            project: { id: number; name: string };
            parent: { id: number; title: string } | null;
            dependencies: Summary[];
            subtasks: Summary[];
        };
    statuses: string[];
    abilities: { manage: boolean; work: boolean };
    comments: {
        id: number;
        body: string;
        user: string | null;
        created_at: string;
        can_delete: boolean;
    }[];
    entries: {
        id: number;
        hours: string;
        worked_on: string;
        note: string | null;
        user: string | null;
        can_delete: boolean;
    }[];
    files: { id: number; name: string }[];
}>();

defineOptions({
    layout: { breadcrumbs: [{ title: 'nav.tasks', href: index() }] },
});

const { date, dateTime } = useFormat();
const confirming = ref(false);

const changeStatus = (event: Event) =>
    router.patch(
        move.url(props.task.id),
        { status: (event.target as HTMLSelectElement).value },
        { preserveScroll: true },
    );

const comment = useForm({ body: '' });
const sendComment = () =>
    comment.post(storeComment.url(props.task.id), {
        preserveScroll: true,
        onSuccess: () => comment.reset(),
    });

const time = useForm({
    hours: '',
    worked_on: localDateTime().slice(0, 10),
    note: '',
});
const logTime = () =>
    time.post(storeTime.url(props.task.id), {
        preserveScroll: true,
        onSuccess: () => time.reset('hours', 'note'),
    });

const upload = useForm<{ file: File | null }>({ file: null });
const fileKey = ref(0);
const chooseFile = (event: Event) => {
    upload.file = (event.target as HTMLInputElement).files?.[0] ?? null;
};
const sendFile = () =>
    upload.post(storeFile.url(props.task.id), {
        preserveScroll: true,
        onSuccess: () => {
            upload.reset();
            fileKey.value++;
        },
    });

const remove = () => router.delete(destroy.url(props.task.id));
</script>

<template>
    <Head :title="task.title" />

    <div class="flex max-w-4xl flex-col gap-5 p-4 md:p-6">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <p class="text-sm text-muted-foreground">
                    <Link
                        :href="showProject(task.project.id)"
                        class="underline"
                    >
                        {{ task.project.name }}
                    </Link>
                    <template v-if="task.parent">
                        ·
                        <Link :href="show(task.parent.id)" class="underline">
                            {{ task.parent.title }}
                        </Link>
                    </template>
                </p>
                <h1 class="text-2xl font-semibold tracking-tight">
                    {{ task.title }}
                </h1>
            </div>
            <div class="flex flex-wrap gap-2">
                <select
                    :value="task.status"
                    :disabled="!abilities.work"
                    class="h-9 rounded-md border bg-background px-3 text-sm"
                    :aria-label="$t('common.status')"
                    @change="changeStatus"
                >
                    <option
                        v-for="value in statuses"
                        :key="value"
                        :value="value"
                    >
                        {{ $t(`tasks.statuses.${value}`) }}
                    </option>
                </select>
                <Button v-if="abilities.manage" variant="outline" as-child>
                    <Link :href="edit(task.id)">
                        <Pencil class="size-4" />{{ $t('common.edit') }}
                    </Link>
                </Button>
                <Button
                    v-if="abilities.manage"
                    variant="ghost"
                    :aria-label="$t('common.delete')"
                    @click="confirming = true"
                >
                    <Trash2 class="size-4" />
                </Button>
            </div>
        </div>
        <InputError
            :message="($page.props.errors as Record<string, string>)?.status"
        />

        <dl class="grid gap-4 rounded-lg border p-5 sm:grid-cols-3">
            <div>
                <dt class="text-sm text-muted-foreground">
                    {{ $t('tasks.fields.priority') }}
                </dt>
                <dd>{{ $t(`priorities.${task.priority}`) }}</dd>
            </div>
            <div>
                <dt class="text-sm text-muted-foreground">
                    {{ $t('tasks.fields.progress') }}
                </dt>
                <dd>{{ task.progress }}%</dd>
            </div>
            <div>
                <dt class="text-sm text-muted-foreground">
                    {{ $t('tasks.fields.assignees') }}
                </dt>
                <dd>{{ task.assignees.join('، ') || '—' }}</dd>
            </div>
            <div v-if="task.due_on">
                <dt class="text-sm text-muted-foreground">
                    {{ $t('tasks.fields.due_on') }}
                </dt>
                <dd>{{ date(task.due_on) }}</dd>
            </div>
            <div v-if="task.milestone">
                <dt class="text-sm text-muted-foreground">
                    {{ $t('tasks.fields.milestone_id') }}
                </dt>
                <dd>{{ task.milestone }}</dd>
            </div>
            <div>
                <dt class="text-sm text-muted-foreground">
                    {{ $t('tasks.hours') }}
                </dt>
                <dd>
                    <bdi>{{ task.actual_hours }}</bdi>
                    <template v-if="task.estimated_hours">
                        / <bdi>{{ task.estimated_hours }}</bdi>
                    </template>
                </dd>
            </div>
        </dl>

        <p
            v-if="task.description"
            class="rounded-lg border p-5 whitespace-pre-line"
            dir="auto"
        >
            {{ task.description }}
        </p>

        <template
            v-for="group in [
                { key: 'dependencies', list: task.dependencies },
                { key: 'subtasks', list: task.subtasks },
            ]"
            :key="group.key"
        >
            <section v-if="group.list.length" class="rounded-lg border p-5">
                <h2 class="mb-2 font-medium">
                    {{ $t(`tasks.fields.${group.key}`) }}
                </h2>
                <ul class="space-y-1">
                    <li
                        v-for="item in group.list"
                        :key="item.id"
                        class="flex items-center justify-between gap-2"
                    >
                        <Link :href="show(item.id)" class="underline">
                            {{ item.title }}
                        </Link>
                        <Badge variant="secondary">
                            {{ $t(`tasks.statuses.${item.status}`) }}
                        </Badge>
                    </li>
                </ul>
            </section>
        </template>

        <section class="space-y-3 rounded-lg border p-5">
            <h2 class="font-medium">{{ $t('tasks.time') }}</h2>
            <form
                v-if="abilities.work"
                class="flex flex-wrap gap-2"
                @submit.prevent="logTime"
            >
                <Input
                    v-model="time.hours"
                    type="number"
                    step="0.25"
                    min="0.25"
                    max="24"
                    required
                    class="w-28"
                    :placeholder="$t('tasks.hours')"
                />
                <Input
                    v-model="time.worked_on"
                    type="date"
                    class="w-44"
                    :aria-label="$t('tasks.worked_on')"
                />
                <Input
                    v-model="time.note"
                    class="max-w-xs flex-1"
                    :placeholder="$t('tasks.note')"
                />
                <Button type="submit" variant="outline">
                    {{ $t('tasks.log') }}
                </Button>
                <InputError
                    class="w-full"
                    :message="time.errors.hours ?? time.errors.worked_on"
                />
            </form>
            <ul class="space-y-1 text-sm">
                <li v-for="entry in entries" :key="entry.id">
                    <bdi>{{ entry.hours }}</bdi> · {{ entry.user }} ·
                    {{ date(entry.worked_on) }}
                    <template v-if="entry.note">· {{ entry.note }}</template>
                    <DeleteButton
                        v-if="entry.can_delete"
                        :url="
                            destroyTime.url({ task: task.id, entry: entry.id })
                        "
                    />
                </li>
            </ul>
        </section>

        <section class="space-y-3 rounded-lg border p-5">
            <h2 class="font-medium">{{ $t('projects.tabs.files') }}</h2>
            <ul class="space-y-2">
                <li v-for="file in files" :key="file.id">
                    <a
                        :href="
                            download.url({ task: task.id, attachment: file.id })
                        "
                        class="flex items-center gap-2 underline"
                    >
                        <Download class="size-4" /><bdi>{{ file.name }}</bdi>
                    </a>
                    <DeleteButton
                        v-if="abilities.work"
                        :url="
                            destroyFile.url({
                                task: task.id,
                                attachment: file.id,
                            })
                        "
                        :name="file.name"
                    />
                </li>
            </ul>
            <form
                v-if="abilities.work"
                class="flex flex-wrap gap-2"
                @submit.prevent="sendFile"
            >
                <Input
                    :key="fileKey"
                    type="file"
                    class="max-w-sm"
                    accept=".pdf,.doc,.docx,.xlsx,.png,.jpg,.jpeg,.zip"
                    :aria-label="$t('projects.tabs.files')"
                    @change="chooseFile"
                />
                <Button
                    type="submit"
                    variant="outline"
                    :disabled="!upload.file || upload.processing"
                >
                    {{ $t('clients.upload') }}
                </Button>
                <InputError class="w-full" :message="upload.errors.file" />
            </form>
        </section>

        <section class="space-y-3 rounded-lg border p-5">
            <h2 class="font-medium">{{ $t('tasks.comments') }}</h2>
            <article
                v-for="item in comments"
                :key="item.id"
                class="relative pe-10"
            >
                <DeleteButton
                    v-if="item.can_delete"
                    class="absolute end-0 top-0"
                    :url="
                        destroyComment.url({ task: task.id, comment: item.id })
                    "
                />
                <p class="text-sm text-muted-foreground">
                    {{ item.user }} · {{ dateTime(item.created_at) }}
                </p>
                <p class="whitespace-pre-line" dir="auto">{{ item.body }}</p>
            </article>
            <form class="grid gap-2" @submit.prevent="sendComment">
                <textarea
                    v-model="comment.body"
                    rows="3"
                    required
                    class="rounded-md border bg-transparent p-3 text-sm"
                    :placeholder="$t('tasks.write_comment')"
                />
                <Button
                    type="submit"
                    variant="outline"
                    class="justify-self-start"
                    :disabled="comment.processing"
                >
                    {{ $t('form.send') }}
                </Button>
            </form>
        </section>
    </div>

    <ConfirmDialog
        v-model:open="confirming"
        :title="$t('tasks.delete_title')"
        :description="$t('tasks.delete_description')"
        @confirm="remove"
    />
</template>
