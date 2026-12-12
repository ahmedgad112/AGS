<script setup lang="ts">
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { computed } from 'vue';
import SelectBox from '@/components/SelectBox.vue';
import FormField from '@/components/site/FormField.vue';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { create, index, store, update } from '@/routes/admin/tasks';

const props = defineProps<{
    task: (Record<string, any> & { id: number }) | null;
    projectId: number | null;
    projects: { id: number; name: string }[];
    statuses: string[];
    priorities: string[];
    milestones: { id: number; title: string }[];
    team: { id: number; name: string }[];
    siblings: { id: number; title: string; top: boolean }[];
}>();

defineOptions({
    layout: { breadcrumbs: [{ title: 'nav.tasks', href: index() }] },
});

const form = useForm<Record<string, any>>({
    project_id: props.projectId ?? '',
    title: props.task?.title ?? '',
    description: props.task?.description ?? '',
    status: props.task?.status ?? 'todo',
    priority: props.task?.priority ?? 'medium',
    start_on: props.task?.start_on ?? '',
    due_on: props.task?.due_on ?? '',
    estimated_hours: props.task?.estimated_hours ?? '',
    percent: props.task?.progress ?? 0,
    milestone_id: props.task?.milestone_id ?? '',
    parent_id: props.task?.parent_id ?? '',
    assignees: props.task?.assignees ?? [],
    dependencies: props.task?.dependencies ?? [],
});
const errors = computed(
    () => form.errors as Record<string, string | undefined>,
);
const errorFor = (key: string) =>
    Object.entries(errors.value).find(([name]) => name.startsWith(key))?.[1];

// Milestones, people and other tasks depend on the project, so reload for it.
const chooseProject = () =>
    router.visit(create({ query: { project: form.project_id } }));

const toggle = (key: string, id: number, checked: boolean) => {
    form[key] = checked
        ? [...form[key], id]
        : form[key].filter((item: number) => item !== id);
};

const submit = () => {
    form.transform(({ percent, ...data }) => ({
        ...data,
        progress: percent,
    }));

    if (props.task) {
        form.put(update.url(props.task.id), { preserveScroll: true });
    } else {
        form.post(store.url(), { preserveScroll: true });
    }
};
</script>

<template>
    <Head :title="task ? $t('tasks.edit') : $t('tasks.new')" />

    <form
        class="grid max-w-3xl content-start gap-4 p-4 sm:grid-cols-2 md:p-6"
        @submit.prevent="submit"
    >
        <h1 class="text-2xl font-semibold tracking-tight sm:col-span-2">
            {{ task ? $t('tasks.edit') : $t('tasks.new') }}
        </h1>

        <FormField
            v-if="!task"
            id="project_id"
            :label="$t('tasks.fields.project_id')"
            :error="errors.project_id"
            class="sm:col-span-2"
        >
            <SelectBox
                id="project_id"
                v-model="form.project_id"
                :options="projects.map((p) => ({ value: p.id, label: p.name }))"
                :placeholder="$t('form.choose')"
                @change="chooseProject"
            />
        </FormField>

        <template v-if="form.project_id">
            <FormField
                id="title"
                :label="$t('tasks.fields.title')"
                :error="errors.title"
                class="sm:col-span-2"
            >
                <Input id="title" v-model="form.title" required />
            </FormField>
            <FormField
                id="status"
                :label="$t('common.status')"
                :error="errors.status"
            >
                <SelectBox
                    id="status"
                    v-model="form.status"
                    :options="
                        statuses.map((value) => ({
                            value,
                            label: $t(`tasks.statuses.${value}`),
                        }))
                    "
                />
            </FormField>
            <FormField
                id="priority"
                :label="$t('tasks.fields.priority')"
                :error="errors.priority"
            >
                <SelectBox
                    id="priority"
                    v-model="form.priority"
                    :options="
                        priorities.map((value) => ({
                            value,
                            label: $t(`priorities.${value}`),
                        }))
                    "
                />
            </FormField>
            <FormField
                id="start_on"
                :label="$t('tasks.fields.start_on')"
                :error="errors.start_on"
            >
                <Input id="start_on" v-model="form.start_on" type="date" />
            </FormField>
            <FormField
                id="due_on"
                :label="$t('tasks.fields.due_on')"
                :error="errors.due_on"
            >
                <Input id="due_on" v-model="form.due_on" type="date" />
            </FormField>
            <FormField
                id="estimated_hours"
                :label="$t('tasks.fields.estimated_hours')"
                :error="errors.estimated_hours"
            >
                <Input
                    id="estimated_hours"
                    v-model="form.estimated_hours"
                    type="number"
                    step="0.25"
                    min="0"
                />
            </FormField>
            <FormField
                id="progress"
                :label="$t('tasks.fields.progress')"
                :error="errors.progress"
            >
                <Input
                    id="progress"
                    v-model="form.percent"
                    type="number"
                    min="0"
                    max="100"
                />
            </FormField>
            <FormField
                id="milestone_id"
                :label="$t('tasks.fields.milestone_id')"
                :error="errors.milestone_id"
            >
                <SelectBox
                    id="milestone_id"
                    v-model="form.milestone_id"
                    :options="
                        milestones.map((m) => ({ value: m.id, label: m.title }))
                    "
                    :placeholder="$t('form.choose')"
                />
            </FormField>
            <FormField
                id="parent_id"
                :label="$t('tasks.fields.parent_id')"
                :error="errors.parent_id"
            >
                <SelectBox
                    id="parent_id"
                    v-model="form.parent_id"
                    :options="
                        siblings
                            .filter((s) => s.top)
                            .map((s) => ({ value: s.id, label: s.title }))
                    "
                    :placeholder="$t('form.choose')"
                />
            </FormField>

            <fieldset
                v-for="group in [
                    {
                        key: 'assignees',
                        list: team.map((t) => ({ id: t.id, label: t.name })),
                    },
                    {
                        key: 'dependencies',
                        list: siblings.map((s) => ({
                            id: s.id,
                            label: s.title,
                        })),
                    },
                ]"
                :key="group.key"
                class="rounded-lg border p-4 sm:col-span-2"
            >
                <legend class="px-1 text-sm font-medium">
                    {{ $t(`tasks.fields.${group.key}`) }}
                </legend>
                <div class="flex flex-wrap gap-4">
                    <Label
                        v-for="item in group.list"
                        :key="item.id"
                        class="flex items-center gap-2 font-normal"
                    >
                        <Checkbox
                            :model-value="form[group.key].includes(item.id)"
                            @update:model-value="
                                (value) =>
                                    toggle(group.key, item.id, value === true)
                            "
                        />
                        {{ item.label }}
                    </Label>
                </div>
                <p class="text-sm text-destructive">
                    {{ errorFor(group.key) }}
                </p>
            </fieldset>

            <FormField
                id="description"
                :label="$t('tasks.fields.description')"
                :error="errors.description"
                class="sm:col-span-2"
            >
                <textarea
                    id="description"
                    v-model="form.description"
                    rows="4"
                    class="rounded-md border bg-transparent p-3 text-sm"
                />
            </FormField>

            <div class="flex gap-2 sm:col-span-2">
                <Button type="submit" :disabled="form.processing">
                    {{ $t('common.save') }}
                </Button>
                <Button variant="ghost" as-child>
                    <Link :href="index()">{{ $t('common.cancel') }}</Link>
                </Button>
            </div>
        </template>
    </form>
</template>
