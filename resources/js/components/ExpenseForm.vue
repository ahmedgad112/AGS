<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { computed, useId } from 'vue';
import FileDrop from '@/components/FileDrop.vue';
import SelectBox from '@/components/SelectBox.vue';
import FormField from '@/components/site/FormField.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';

export type Expense = {
    project_id: number | null;
    amount: string;
    currency: string;
    spent_on: string;
    category: string;
    description: string;
};

/** Records money the company spent, or corrects a record. */
const props = defineProps<{
    url: string;
    projects: { id: number; name: string; currency: string }[];
    categories: string[];
    today: string;
    expense?: Expense;
}>();
const emit = defineEmits<{ saved: [] }>();

// The add dialog and an edit dialog can both be in the page, so ids must differ.
const id = useId();

const form = useForm({
    project_id: (props.expense?.project_id ?? '') as number | '',
    amount: props.expense?.amount ?? '',
    currency: props.expense?.currency ?? 'EGP',
    spent_on: props.expense?.spent_on ?? props.today,
    category: props.expense?.category ?? 'other',
    description: props.expense?.description ?? '',
    receipt: null as File | null,
});

const project = computed(() =>
    props.projects.find((item) => item.id === form.project_id),
);

const save = () =>
    form.post(props.url, {
        preserveScroll: true,
        onSuccess: () => {
            form.reset();
            emit('saved');
        },
    });
</script>

<template>
    <form
        class="grid min-w-0 gap-3 *:min-w-0 sm:grid-cols-2"
        @submit.prevent="save"
    >
        <FormField
            :id="`${id}-amount`"
            :label="$t('invoices.fields.amount')"
            :error="form.errors.amount"
        >
            <Input
                :id="`${id}-amount`"
                v-model="form.amount"
                type="number"
                step="0.01"
                min="0.01"
                required
            />
        </FormField>
        <FormField
            :id="`${id}-currency`"
            :label="$t('expenses.fields.currency')"
            :error="form.errors.currency"
        >
            <!-- A project's expense is always in the project's currency. -->
            <Input
                :id="`${id}-currency`"
                :model-value="project?.currency ?? form.currency"
                :disabled="!!project"
                maxlength="3"
                required
                @update:model-value="
                    form.currency = String($event).toUpperCase()
                "
            />
        </FormField>
        <FormField
            :id="`${id}-spent_on`"
            :label="$t('expenses.fields.spent_on')"
            :error="form.errors.spent_on"
        >
            <Input
                :id="`${id}-spent_on`"
                v-model="form.spent_on"
                type="date"
                :max="today"
                required
            />
        </FormField>
        <FormField
            :id="`${id}-category`"
            :label="$t('expenses.fields.category')"
            :error="form.errors.category"
        >
            <SelectBox
                :id="`${id}-category`"
                v-model="form.category"
                :options="
                    categories.map((value) => ({
                        value,
                        label: $t(`expenses.categories.${value}`),
                    }))
                "
            />
        </FormField>
        <FormField
            :id="`${id}-description`"
            :label="$t('expenses.fields.description')"
            :error="form.errors.description"
            class="sm:col-span-2"
        >
            <Input
                :id="`${id}-description`"
                v-model="form.description"
                maxlength="500"
                required
            />
        </FormField>
        <FormField
            :id="`${id}-project`"
            :label="$t('invoices.fields.project_id')"
            :error="form.errors.project_id"
        >
            <SelectBox
                :id="`${id}-project`"
                v-model="form.project_id"
                class="w-full"
                :options="
                    projects.map((item) => ({
                        value: item.id,
                        label: item.name,
                    }))
                "
                :placeholder="$t('expenses.no_project')"
            />
        </FormField>
        <FormField
            :id="`${id}-receipt`"
            :label="$t('expenses.fields.receipt')"
            :error="form.errors.receipt"
            class="sm:col-span-2"
        >
            <FileDrop
                :id="`${id}-receipt`"
                v-model="form.receipt"
                accept=".pdf,.png,.jpg,.jpeg,.webp"
            />
        </FormField>
        <div class="sm:col-span-2">
            <Button type="submit" :disabled="form.processing">
                {{ $t('common.save') }}
            </Button>
        </div>
    </form>
</template>
