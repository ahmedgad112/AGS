<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import SelectBox from '@/components/SelectBox.vue';
import FormField from '@/components/site/FormField.vue';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { useCan } from '@/composables/useCan';
import { index, store, update } from '@/routes/admin/projects';

type Option = { id: number; name: string };
type Company = Option & { percent?: string };

const props = defineProps<{
    project: (Record<string, any> & { id: number }) | null;
    financial: boolean;
    canSeeCost: boolean;
    defaultCurrency: string;
    options: {
        statuses: string[];
        priorities: string[];
        clients: Option[];
        partners: Company[];
        staff: Option[];
        categories: Option[];
        technologies: Option[];
    };
}>();

defineOptions({
    layout: { breadcrumbs: [{ title: 'nav.projects', href: index() }] },
});

const textFields = [
    'name',
    'live_url',
    'staging_url',
    'repository_url',
] as const;
const dateFields = ['start_on', 'due_on', 'delivered_on'] as const;
const areas = [
    'description',
    'requirements',
    'client_notes',
    'internal_notes',
] as const;

const initial: Record<string, any> = {
    ...Object.fromEntries(
        [...textFields, ...dateFields, ...areas].map((name) => [
            name,
            props.project?.[name] ?? '',
        ]),
    ),
    client_id: props.project?.client_id ?? '',
    partner_id: props.project?.partner_id ?? null,
    partner_commission_percent: props.project?.partner_commission_percent ?? '',
    project_category_id: props.project?.project_category_id ?? '',
    manager_id: props.project?.manager_id ?? '',
    status: props.project?.status ?? 'new',
    status_note: '',
    priority: props.project?.priority ?? 'medium',
    contract_value: props.project?.contract_value ?? '',
    currency: props.project?.currency ?? props.defaultCurrency,
    internal_cost: props.project?.internal_cost ?? '',
    members: props.project?.members ?? [],
    technologies: props.project?.technologies ?? [],
};

const can = useCan();
const form = useForm<Record<string, any>>(initial);
const errors = computed(
    () => form.errors as Record<string, string | undefined>,
);

const choices = (list: Option[]) =>
    list.map((item) => ({ value: item.id, label: item.name }));

const toggle = (key: string, id: number, checked: boolean) => {
    form[key] = checked
        ? [...form[key], id]
        : form[key].filter((item: number) => item !== id);
};

const byCompany = ref(initial.partner_id !== null);

const chooseSource = (company: boolean) => {
    byCompany.value = company;

    if (!company) {
        form.partner_id = null;
        form.partner_commission_percent = '';
    }
};

// A newly chosen company brings its usual percentage with it.
const chooseCompany = (id: number | string | null) => {
    const company = props.options.partners.find((item) => item.id === id);
    form.partner_id = company?.id ?? null;
    form.partner_commission_percent = company?.percent ?? '';
};

const submit = () => {
    if (props.project) {
        form.put(update.url(props.project.id), { preserveScroll: true });
    } else {
        form.post(store.url(), { preserveScroll: true });
    }
};
</script>

<template>
    <Head :title="project ? $t('projects.edit') : $t('projects.new')" />

    <form
        class="grid max-w-3xl content-start gap-4 p-4 sm:grid-cols-2 md:p-6"
        @submit.prevent="submit"
    >
        <h1 class="text-2xl font-semibold tracking-tight sm:col-span-2">
            {{ project ? $t('projects.edit') : $t('projects.new') }}
        </h1>

        <FormField
            id="name"
            :label="$t('projects.fields.name')"
            :error="errors.name"
        >
            <Input id="name" v-model="form.name" required />
        </FormField>
        <FormField
            id="client_id"
            :label="$t('projects.fields.client_id')"
            :error="errors.client_id"
        >
            <SelectBox
                id="client_id"
                v-model="form.client_id"
                :options="choices(options.clients)"
                :placeholder="$t('form.choose')"
            />
        </FormField>
        <fieldset class="flex flex-wrap items-center gap-4 sm:col-span-2">
            <legend class="mb-2 text-sm font-medium">
                {{ $t('projects.source.label') }}
            </legend>
            <label class="flex items-center gap-2 text-sm">
                <input
                    type="radio"
                    name="source"
                    :checked="!byCompany"
                    @change="chooseSource(false)"
                />
                {{ $t('projects.source.mine') }}
            </label>
            <label class="flex items-center gap-2 text-sm">
                <input
                    type="radio"
                    name="source"
                    :checked="byCompany"
                    @change="chooseSource(true)"
                />
                {{ $t('projects.source.company') }}
            </label>
        </fieldset>
        <template v-if="byCompany">
            <FormField
                id="partner_id"
                :label="$t('projects.fields.partner_id')"
                :error="errors.partner_id"
            >
                <SelectBox
                    id="partner_id"
                    :model-value="form.partner_id ?? ''"
                    :options="choices(options.partners)"
                    :placeholder="$t('form.choose')"
                    @update:model-value="chooseCompany"
                />
            </FormField>
            <FormField
                v-if="canSeeCost || (!project && can('projects.financials'))"
                id="partner_commission_percent"
                :label="$t('projects.fields.partner_commission_percent')"
                :error="errors.partner_commission_percent"
            >
                <Input
                    id="partner_commission_percent"
                    v-model="form.partner_commission_percent"
                    type="number"
                    step="0.01"
                    min="0"
                    max="100"
                />
            </FormField>
        </template>
        <FormField
            id="status"
            :label="$t('common.status')"
            :error="errors.status"
        >
            <SelectBox
                id="status"
                v-model="form.status"
                :options="
                    options.statuses.map((value) => ({
                        value,
                        label: $t(`projects.statuses.${value}`),
                    }))
                "
            />
        </FormField>
        <FormField
            v-if="project"
            id="status_note"
            :label="$t('projects.fields.status_note')"
            :error="errors.status_note"
        >
            <Input id="status_note" v-model="form.status_note" />
        </FormField>
        <FormField
            id="priority"
            :label="$t('projects.fields.priority')"
            :error="errors.priority"
        >
            <SelectBox
                id="priority"
                v-model="form.priority"
                :options="
                    options.priorities.map((value) => ({
                        value,
                        label: $t(`priorities.${value}`),
                    }))
                "
            />
        </FormField>
        <FormField
            id="project_category_id"
            :label="$t('projects.fields.project_category_id')"
            :error="errors.project_category_id"
        >
            <SelectBox
                id="project_category_id"
                v-model="form.project_category_id"
                :options="choices(options.categories)"
                :placeholder="$t('form.choose')"
            />
        </FormField>
        <FormField
            id="manager_id"
            :label="$t('projects.fields.manager_id')"
            :error="errors.manager_id"
        >
            <SelectBox
                id="manager_id"
                v-model="form.manager_id"
                :options="choices(options.staff)"
                :placeholder="$t('form.choose')"
            />
        </FormField>

        <FormField
            v-for="name in dateFields"
            :id="name"
            :key="name"
            :label="$t(`projects.fields.${name}`)"
            :error="errors[name]"
        >
            <Input :id="name" v-model="form[name]" type="date" />
        </FormField>

        <template v-if="financial">
            <FormField
                id="contract_value"
                :label="$t('projects.fields.contract_value')"
                :error="errors.contract_value"
            >
                <Input
                    id="contract_value"
                    v-model="form.contract_value"
                    type="number"
                    step="0.01"
                    min="0"
                />
            </FormField>
            <FormField
                id="currency"
                :label="$t('projects.fields.currency')"
                :error="errors.currency"
            >
                <Input
                    id="currency"
                    v-model="form.currency"
                    dir="ltr"
                    maxlength="3"
                />
            </FormField>
        </template>
        <FormField
            v-if="canSeeCost"
            id="internal_cost"
            :label="$t('projects.fields.internal_cost')"
            :error="errors.internal_cost"
        >
            <Input
                id="internal_cost"
                v-model="form.internal_cost"
                type="number"
                step="0.01"
                min="0"
            />
        </FormField>

        <FormField
            v-for="name in ['live_url', 'staging_url', 'repository_url']"
            :id="name"
            :key="name"
            :label="$t(`projects.fields.${name}`)"
            :error="errors[name]"
        >
            <Input :id="name" v-model="form[name]" type="url" dir="ltr" />
        </FormField>

        <fieldset
            v-for="group in [
                { key: 'members', list: options.staff },
                { key: 'technologies', list: options.technologies },
            ]"
            :key="group.key"
            class="rounded-lg border p-4 sm:col-span-2"
        >
            <legend class="px-1 text-sm font-medium">
                {{ $t(`projects.fields.${group.key}`) }}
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
                    {{ item.name }}
                </Label>
            </div>
            <p class="text-sm text-destructive">{{ errors[group.key] }}</p>
        </fieldset>

        <FormField
            v-for="name in areas"
            :id="name"
            :key="name"
            :label="$t(`projects.fields.${name}`)"
            :error="errors[name]"
            class="sm:col-span-2"
        >
            <textarea
                :id="name"
                v-model="form[name]"
                rows="3"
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
    </form>
</template>
