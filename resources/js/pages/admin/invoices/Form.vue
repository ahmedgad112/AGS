<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import { computed, watch } from 'vue';
import SelectBox from '@/components/SelectBox.vue';
import FormField from '@/components/site/FormField.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { index, store } from '@/routes/admin/invoices';

const props = defineProps<{
    projects: {
        id: number;
        name: string;
        currency: string;
        remaining: string;
    }[];
    today: string;
}>();

defineOptions({
    layout: { breadcrumbs: [{ title: 'nav.invoices', href: index() }] },
});

const only = props.projects.length === 1 ? props.projects[0] : null;
const suggested = (remaining?: string) =>
    remaining && Number(remaining) > 0 ? remaining : '';

const form = useForm({
    project_id: (only?.id ?? '') as number | '',
    amount: suggested(only?.remaining),
    issued_on: props.today,
    due_on: '',
    notes: '',
});

const project = computed(() =>
    props.projects.find((item) => item.id === form.project_id),
);

// Choosing a project brings what is left of its contract value.
watch(project, (value) => (form.amount = suggested(value?.remaining)));
</script>

<template>
    <Head :title="$t('invoices.new')" />

    <form
        class="grid max-w-3xl content-start gap-4 p-4 sm:grid-cols-2 md:p-6"
        @submit.prevent="form.post(store.url())"
    >
        <h1 class="text-2xl font-semibold tracking-tight sm:col-span-2">
            {{ $t('invoices.new') }}
        </h1>
        <FormField
            id="project_id"
            :label="$t('invoices.fields.project_id')"
            :error="form.errors.project_id"
            class="sm:col-span-2"
        >
            <SelectBox
                id="project_id"
                v-model="form.project_id"
                required
                :options="
                    projects.map((item) => ({
                        value: item.id,
                        label: item.name,
                    }))
                "
                :placeholder="$t('form.choose')"
            />
        </FormField>
        <FormField
            id="amount"
            :label="`${$t('invoices.fields.amount')} ${project?.currency ?? ''}`"
            :error="form.errors.amount"
        >
            <Input
                id="amount"
                v-model="form.amount"
                type="number"
                step="0.01"
                min="0.01"
                required
            />
        </FormField>
        <FormField
            id="issued_on"
            :label="$t('invoices.fields.issued_on')"
            :error="form.errors.issued_on"
        >
            <Input
                id="issued_on"
                v-model="form.issued_on"
                type="date"
                required
            />
        </FormField>
        <FormField
            id="due_on"
            :label="$t('invoices.fields.due_on')"
            :error="form.errors.due_on"
        >
            <Input id="due_on" v-model="form.due_on" type="date" />
        </FormField>
        <FormField
            id="notes"
            :label="$t('invoices.fields.note')"
            :error="form.errors.notes"
        >
            <Input id="notes" v-model="form.notes" />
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
