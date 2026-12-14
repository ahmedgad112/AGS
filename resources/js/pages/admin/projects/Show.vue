<script setup lang="ts">
import DeleteButton from '@/components/DeleteButton.vue';
import { destroy as destroyFile } from '@/routes/admin/projects/files';
import {
    destroy as destroyUpdate,
    update as saveUpdateRoute,
} from '@/routes/admin/projects/updates';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { Archive, Download, Pencil, Plus } from '@lucide/vue';
import { computed, ref } from 'vue';
import { useI18n } from 'vue-i18n';
import ConfirmDialog from '@/components/ConfirmDialog.vue';
import InputError from '@/components/InputError.vue';
import ProjectMoney from '@/components/ProjectMoney.vue';
import ProjectProfit from '@/components/ProjectProfit.vue';
import QuickInvoiceButton from '@/components/QuickInvoiceButton.vue';
import type { Money } from '@/components/ProjectMoney.vue';
import SelectBox from '@/components/SelectBox.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { useCan } from '@/composables/useCan';
import { useFormat } from '@/composables/useFormat';
import {
    destroy,
    edit,
    index,
    portfolio,
    progress as progressRoute,
} from '@/routes/admin/projects';
import { download, store as storeFile } from '@/routes/admin/projects/files';
import {
    destroy as destroyMilestone,
    store as storeMilestone,
    update as updateMilestone,
} from '@/routes/admin/projects/milestones';
import { store as storeUpdate } from '@/routes/admin/projects/updates';
import { create as createTask, show as showTask } from '@/routes/admin/tasks';

type Milestone = {
    id: number;
    title: string;
    description: string | null;
    due_on: string | null;
    weight: number;
    progress: number;
    has_tasks: boolean;
    responsible_id: number | null;
    responsible: string | null;
    client_visible: boolean;
};

const props = defineProps<{
    project: Record<string, any> & { id: number; progress: number };
    abilities: {
        update: boolean;
        delete: boolean;
        progress: boolean;
        tasks: boolean;
        publish: boolean;
    };
    milestones: Milestone[];
    tasks: {
        id: number;
        title: string;
        status: string;
        priority: string;
        due_on: string | null;
        assignees: string[];
    }[];
    money: Money | null;
    profit: {
        value: string;
        share: string;
        expenses: string;
        profit: string;
    } | null;
    team: { id: number; name: string }[];
    updates: {
        id: number;
        title: string;
        body: string;
        client_visible: boolean;
        user: string | null;
        created_at: string;
    }[];
    history: {
        id: number;
        from: string | null;
        to: string;
        note: string | null;
        user: string | null;
        created_at: string;
    }[];
    files: { id: number; name: string; client_visible: boolean }[];
    activity: {
        id: number;
        event: string;
        user: string | null;
        created_at: string;
    }[];
}>();

defineOptions({
    layout: { breadcrumbs: [{ title: 'nav.projects', href: index() }] },
});

const { t } = useI18n();
const can = useCan();
const { date, dateTime, number } = useFormat();

const tabs = [
    'overview',
    ...(props.money || props.profit ? (['money'] as const) : []),
    'milestones',
    'tasks',
    'team',
    'timeline',
    'files',
    'activity',
] as const;
const tab = ref<(typeof tabs)[number]>('overview');
const confirming = ref(false);

const facts = computed(() =>
    [
        { key: 'client_id', value: props.project.client },
        { key: 'project_category_id', value: props.project.category },
        { key: 'manager_id', value: props.project.manager },
        {
            key: 'start_on',
            value: props.project.start_on && date(props.project.start_on),
        },
        {
            key: 'due_on',
            value: props.project.due_on && date(props.project.due_on),
        },
        {
            key: 'delivered_on',
            value:
                props.project.delivered_on && date(props.project.delivered_on),
        },
        {
            key: 'contract_value',
            value:
                props.project.contract_value &&
                `${number(Number(props.project.contract_value))} ${props.project.currency}`,
        },
        {
            key: 'source',
            value: props.project.partner ?? t('projects.source.mine'),
        },
        // Present only when the server decided this viewer may see it.
        {
            key: 'partner_commission_percent',
            value:
                props.project.partner_commission_percent &&
                `${number(Number(props.project.partner_commission_percent))}%`,
        },
        ...(['commission_amount', 'net_amount'] as const).map((key) => ({
            key,
            value:
                props.project[key] &&
                `${number(Number(props.project[key]))} ${props.project.currency}`,
        })),
        {
            key: 'internal_cost',
            value:
                props.project.internal_cost &&
                `${number(Number(props.project.internal_cost))} ${props.project.currency}`,
        },
    ].filter((row) => row.value),
);

const links = computed(() =>
    ['live_url', 'staging_url', 'repository_url'].filter(
        (key) => props.project[key],
    ),
);

const override = useForm({
    progress_override: props.project.progress_override ?? '',
    reason: '',
});

const saveProgress = () =>
    override
        .transform((data) => ({
            ...data,
            progress_override:
                data.progress_override === '' ? null : data.progress_override,
        }))
        .put(progressRoute.url(props.project.id), {
            preserveScroll: true,
            onSuccess: () => override.reset('reason'),
        });

const milestone = useForm({
    title: '',
    due_on: '',
    weight: 1,
    percent: 0,
    responsible_id: '' as number | '',
    client_visible: false,
});
const editing = ref<number | null>(null);

const editMilestone = (item: Milestone) => {
    editing.value = item.id;
    milestone.title = item.title;
    milestone.due_on = item.due_on ?? '';
    milestone.weight = item.weight;
    milestone.percent = item.progress;
    milestone.responsible_id = item.responsible_id ?? '';
    milestone.client_visible = item.client_visible;
};

const clearMilestone = () => {
    editing.value = null;
    milestone.reset();
    milestone.clearErrors();
};

const saveMilestone = () => {
    const options = { preserveScroll: true, onSuccess: clearMilestone };
    milestone.transform(({ percent, ...data }) => ({
        ...data,
        progress: percent,
    }));

    if (editing.value === null) {
        milestone.post(storeMilestone.url(props.project.id), options);
    } else {
        milestone.put(
            updateMilestone.url({
                project: props.project.id,
                milestone: editing.value,
            }),
            options,
        );
    }
};

const note = useForm({ title: '', body: '', client_visible: false });
const editingUpdate = ref<number | null>(null);

const stopEditingUpdate = () => {
    editingUpdate.value = null;
    note.reset();
    note.clearErrors();
};

const editUpdate = (item: {
    id: number;
    title: string;
    body: string;
    client_visible: boolean;
}) => {
    editingUpdate.value = item.id;
    note.title = item.title;
    note.body = item.body;
    note.client_visible = item.client_visible;
};

const postUpdate = () => {
    const options = { preserveScroll: true, onSuccess: stopEditingUpdate };

    if (editingUpdate.value === null) {
        note.post(storeUpdate.url(props.project.id), options);
    } else {
        note.put(
            saveUpdateRoute.url({
                project: props.project.id,
                update: editingUpdate.value,
            }),
            options,
        );
    }
};

const upload = useForm<{ file: File | null; client_visible: boolean }>({
    file: null,
    client_visible: false,
});
const fileKey = ref(0);
const chooseFile = (event: Event) => {
    upload.file = (event.target as HTMLInputElement).files?.[0] ?? null;
};
const sendFile = () =>
    upload.post(storeFile.url(props.project.id), {
        preserveScroll: true,
        onSuccess: () => {
            upload.reset();
            fileKey.value++;
        },
    });

const archive = () => router.delete(destroy.url(props.project.id));
const publish = () => router.post(portfolio.url(props.project.id));
</script>

<template>
    <Head :title="project.name" />

    <div class="flex max-w-5xl flex-col gap-5 p-4 md:p-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-2xl font-semibold tracking-tight">
                    {{ project.name }}
                </h1>
                <p class="flex flex-wrap items-center gap-2 text-sm">
                    <bdi class="text-muted-foreground">{{ project.code }}</bdi>
                    <Badge variant="secondary">
                        {{ $t(`projects.statuses.${project.status}`) }}
                    </Badge>
                    <Badge variant="outline">
                        {{ $t(`priorities.${project.priority}`) }}
                    </Badge>
                </p>
            </div>
            <div class="flex flex-wrap gap-2">
                <QuickInvoiceButton
                    v-if="money && can('invoices.manage')"
                    :project-id="project.id"
                    :currency="project.currency"
                    :contract-value="project.contract_value"
                    :unbilled="money.unbilled"
                    :today="money.today"
                />
                <Button
                    v-if="abilities.publish"
                    variant="outline"
                    @click="publish"
                >
                    {{ $t('projects.publish') }}
                </Button>
                <Button v-if="abilities.update" variant="outline" as-child>
                    <Link :href="edit(project.id)">
                        <Pencil class="size-4" />{{ $t('common.edit') }}
                    </Link>
                </Button>
                <Button
                    v-if="abilities.delete"
                    variant="ghost"
                    @click="confirming = true"
                >
                    <Archive class="size-4" />{{ $t('projects.archive') }}
                </Button>
            </div>
        </div>

        <div>
            <div class="mb-1 flex justify-between text-sm">
                <span>{{ $t('projects.progress') }}</span>
                <span class="tabular-nums">{{ project.progress }}%</span>
            </div>
            <div class="h-2 overflow-hidden rounded-full bg-muted">
                <div
                    class="h-full bg-primary"
                    :style="{ width: `${project.progress}%` }"
                />
            </div>
        </div>

        <nav class="flex flex-wrap gap-2" role="tablist">
            <Button
                v-for="item in tabs"
                :key="item"
                size="sm"
                role="tab"
                :aria-selected="tab === item"
                :variant="tab === item ? 'default' : 'outline'"
                @click="tab = item"
            >
                {{ $t(`projects.tabs.${item}`) }}
            </Button>
        </nav>

        <template v-if="tab === 'overview'">
            <dl class="grid gap-4 rounded-lg border p-5 sm:grid-cols-2">
                <div v-for="row in facts" :key="row.key">
                    <dt class="text-sm text-muted-foreground">
                        {{ $t(`projects.fields.${row.key}`) }}
                    </dt>
                    <dd><bdi>{{ row.value }}</bdi></dd>
                </div>
                <div v-if="project.technology_names.length">
                    <dt class="text-sm text-muted-foreground">
                        {{ $t('projects.fields.technologies') }}
                    </dt>
                    <dd class="flex flex-wrap gap-1">
                        <Badge
                            v-for="name in project.technology_names"
                            :key="name"
                            variant="secondary"
                        >
                            {{ name }}
                        </Badge>
                    </dd>
                </div>
                <div v-for="key in links" :key="key">
                    <dt class="text-sm text-muted-foreground">
                        {{ $t(`projects.fields.${key}`) }}
                    </dt>
                    <dd>
                        <a
                            :href="project[key]"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="underline"
                        >
                            <bdi>{{ project[key] }}</bdi>
                        </a>
                    </dd>
                </div>
            </dl>

            <template
                v-for="key in [
                    'description',
                    'requirements',
                    'client_notes',
                    'internal_notes',
                ]"
                :key="key"
            >
                <section v-if="project[key]" class="rounded-lg border p-5">
                    <h2 class="mb-2 font-medium">
                        {{ $t(`projects.fields.${key}`) }}
                    </h2>
                    <p class="whitespace-pre-line" dir="auto">
                        {{ project[key] }}
                    </p>
                </section>
            </template>

            <form
                v-if="abilities.progress"
                class="flex flex-wrap items-start gap-2 rounded-lg border p-5"
                @submit.prevent="saveProgress"
            >
                <p class="w-full text-sm font-medium">
                    {{ $t('projects.override') }}
                </p>
                <Input
                    v-model="override.progress_override"
                    type="number"
                    min="0"
                    max="100"
                    class="w-28"
                    :placeholder="$t('projects.automatic')"
                    :aria-label="$t('projects.progress')"
                />
                <Input
                    v-model="override.reason"
                    required
                    class="max-w-sm flex-1"
                    :placeholder="$t('projects.reason')"
                />
                <Button type="submit" variant="outline">
                    {{ $t('common.save') }}
                </Button>
                <InputError class="w-full" :message="override.errors.reason" />
            </form>
        </template>

        <div v-if="tab === 'money'" class="space-y-4">
            <ProjectProfit
                v-if="profit"
                :project-id="project.id"
                :currency="project.currency"
                :profit="profit"
            />
            <ProjectMoney
                v-if="money"
                :project-id="project.id"
                :currency="project.currency"
                :money="money"
            />
        </div>

        <template v-else-if="tab === 'milestones'">
            <ul v-if="milestones.length" class="divide-y rounded-lg border">
                <li
                    v-for="item in milestones"
                    :key="item.id"
                    class="flex flex-wrap items-center justify-between gap-3 p-4"
                >
                    <div>
                        <p class="font-medium">{{ item.title }}</p>
                        <p class="text-sm text-muted-foreground">
                            {{ item.progress }}% ·
                            {{ $t('projects.fields.weight') }}:
                            {{ item.weight }}
                            <template v-if="item.due_on">
                                · {{ date(item.due_on) }}
                            </template>
                            <template v-if="item.responsible">
                                · {{ item.responsible }}
                            </template>
                            <template v-if="item.client_visible">
                                · {{ $t('projects.client_visible') }}
                            </template>
                        </p>
                    </div>
                    <div v-if="abilities.update" class="flex gap-1">
                        <Button
                            variant="ghost"
                            size="icon"
                            :aria-label="$t('common.edit')"
                            @click="editMilestone(item)"
                        >
                            <Pencil class="size-4" />
                        </Button>
                        <DeleteButton
                            :url="
                                destroyMilestone.url({
                                    project: project.id,
                                    milestone: item.id,
                                })
                            "
                            :name="item.title"
                        />
                    </div>
                </li>
            </ul>
            <p v-else class="text-sm text-muted-foreground">
                {{ $t('projects.no_milestones') }}
            </p>

            <form
                v-if="abilities.update"
                class="grid gap-2 rounded-lg border p-5 sm:grid-cols-3"
                @submit.prevent="saveMilestone"
            >
                <Input
                    v-model="milestone.title"
                    required
                    class="sm:col-span-3"
                    :placeholder="$t('projects.fields.milestone_title')"
                />
                <label class="grid gap-1 text-sm">
                    {{ $t('projects.fields.due_on') }}
                    <Input v-model="milestone.due_on" type="date" />
                </label>
                <label class="grid gap-1 text-sm">
                    {{ $t('projects.fields.weight') }}
                    <Input v-model="milestone.weight" type="number" min="0" />
                </label>
                <label class="grid gap-1 text-sm">
                    {{ $t('projects.progress') }} %
                    <Input
                        v-model="milestone.percent"
                        type="number"
                        min="0"
                        max="100"
                    />
                </label>
                <SelectBox
                    v-model="milestone.responsible_id"
                    :options="team.map((m) => ({ value: m.id, label: m.name }))"
                    :placeholder="$t('projects.fields.responsible')"
                />
                <label class="flex items-center gap-2 text-sm">
                    <input v-model="milestone.client_visible" type="checkbox" />
                    {{ $t('projects.client_visible') }}
                </label>
                <div class="flex gap-2">
                    <Button type="submit" variant="outline">
                        {{
                            editing === null
                                ? $t('projects.add_milestone')
                                : $t('common.save')
                        }}
                    </Button>
                    <Button
                        v-if="editing !== null"
                        type="button"
                        variant="ghost"
                        @click="clearMilestone"
                    >
                        {{ $t('common.cancel') }}
                    </Button>
                </div>
                <InputError
                    class="sm:col-span-3"
                    :message="
                        Object.values(
                            milestone.errors as Record<string, string>,
                        )[0]
                    "
                />
            </form>
        </template>

        <template v-else-if="tab === 'tasks'">
            <Button v-if="abilities.tasks" as-child class="self-start">
                <Link :href="createTask({ query: { project: project.id } })">
                    <Plus class="size-4" />{{ $t('tasks.new') }}
                </Link>
            </Button>
            <ul v-if="tasks.length" class="divide-y rounded-lg border">
                <li v-for="task in tasks" :key="task.id">
                    <Link
                        :href="showTask(task.id)"
                        class="flex flex-wrap items-center justify-between gap-2 p-4 hover:bg-muted"
                    >
                        <span>
                            <span class="font-medium">{{ task.title }}</span>
                            <span class="block text-sm text-muted-foreground">
                                {{ task.assignees.join('، ') }}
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
            <p v-else class="text-sm text-muted-foreground">
                {{ $t('tasks.empty') }}
            </p>
        </template>

        <ul v-else-if="tab === 'team'" class="divide-y rounded-lg border">
            <li v-if="project.manager" class="p-4">
                <span class="font-medium">{{ project.manager }}</span>
                <Badge variant="outline" class="ms-2">
                    {{ $t('projects.fields.manager_id') }}
                </Badge>
            </li>
            <li v-for="member in team" :key="member.id" class="p-4">
                {{ member.name }}
            </li>
        </ul>

        <template v-else-if="tab === 'timeline'">
            <form
                v-if="abilities.update"
                class="grid gap-2 rounded-lg border p-5"
                @submit.prevent="postUpdate"
            >
                <Input
                    v-model="note.title"
                    required
                    :placeholder="$t('projects.fields.update_title')"
                />
                <textarea
                    v-model="note.body"
                    required
                    rows="3"
                    class="rounded-md border bg-transparent p-3 text-sm"
                    :placeholder="$t('projects.fields.update_body')"
                />
                <label class="flex items-center gap-2 text-sm">
                    <input v-model="note.client_visible" type="checkbox" />
                    {{ $t('projects.client_visible') }}
                </label>
                <Button
                    type="submit"
                    variant="outline"
                    class="justify-self-start"
                >
                    {{
                        editingUpdate === null
                            ? $t('projects.post_update')
                            : $t('common.save')
                    }}
                </Button>
                <Button
                    v-if="editingUpdate !== null"
                    type="button"
                    variant="ghost"
                    class="justify-self-start"
                    @click="stopEditingUpdate"
                >
                    {{ $t('common.cancel') }}
                </Button>
            </form>

            <article
                v-for="item in updates"
                :key="item.id"
                class="rounded-lg border p-5"
            >
                <div v-if="abilities.update" class="float-end flex">
                    <Button
                        variant="ghost"
                        size="icon"
                        :aria-label="$t('common.edit')"
                        @click="editUpdate(item)"
                    >
                        <Pencil class="size-4" />
                    </Button>
                    <DeleteButton
                        :url="
                            destroyUpdate.url({
                                project: project.id,
                                update: item.id,
                            })
                        "
                        :name="item.title"
                    />
                </div>
                <h2 class="font-medium">{{ item.title }}</h2>
                <p class="text-sm text-muted-foreground">
                    {{ item.user }} · {{ dateTime(item.created_at) }}
                </p>
                <p class="mt-2 whitespace-pre-line" dir="auto">
                    {{ item.body }}
                </p>
            </article>

            <ul class="space-y-2 rounded-lg border p-5 text-sm">
                <li v-for="entry in history" :key="entry.id">
                    <span class="font-medium">
                        {{ $t(`projects.statuses.${entry.to}`) }}
                    </span>
                    · {{ entry.user }} ·
                    <span class="text-muted-foreground">
                        {{ dateTime(entry.created_at) }}
                    </span>
                    <span v-if="entry.note" class="block">{{
                        entry.note
                    }}</span>
                </li>
            </ul>
        </template>

        <section
            v-else-if="tab === 'files'"
            class="space-y-3 rounded-lg border p-5"
        >
            <ul class="space-y-2">
                <li v-for="file in files" :key="file.id">
                    <a
                        :href="
                            download.url({
                                project: project.id,
                                attachment: file.id,
                            })
                        "
                        class="flex items-center gap-2 underline"
                    >
                        <Download class="size-4" /><bdi>{{ file.name }}</bdi>
                    </a>
                    <DeleteButton
                        v-if="abilities.update"
                        :url="
                            destroyFile.url({
                                project: project.id,
                                attachment: file.id,
                            })
                        "
                        :name="file.name"
                    />
                </li>
            </ul>
            <p v-if="!files.length" class="text-sm text-muted-foreground">
                {{ $t('projects.no_files') }}
            </p>
            <form
                v-if="abilities.update"
                class="flex flex-wrap items-center gap-2"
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
                <label class="flex items-center gap-2 text-sm">
                    <input v-model="upload.client_visible" type="checkbox" />
                    {{ $t('projects.client_visible') }}
                </label>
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

        <ul v-else class="space-y-1 rounded-lg border p-5 text-sm">
            <li v-for="entry in activity" :key="entry.id">
                {{ entry.user ?? $t('audit.system') }} ·
                {{ $t(`audit.events.${entry.event}`) }} ·
                <span class="text-muted-foreground">
                    {{ dateTime(entry.created_at) }}
                </span>
            </li>
        </ul>
    </div>

    <ConfirmDialog
        v-model:open="confirming"
        :title="$t('projects.archive_title')"
        :description="$t('projects.archive_description')"
        @confirm="archive"
    />
</template>
