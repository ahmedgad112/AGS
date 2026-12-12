<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import { computed } from 'vue';
import FormField from '@/components/site/FormField.vue';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { useCan } from '@/composables/useCan';
import { index, store, update } from '@/routes/admin/employees';

const props = defineProps<{
    employee: (Record<string, any> & { id: number }) | null;
    departments: { id: number; name: string }[];
    roles: string[];
    employmentTypes: string[];
}>();

defineOptions({
    layout: { breadcrumbs: [{ title: 'nav.employees', href: index() }] },
});

const can = useCan();

const textFields = computed(() => [
    { name: 'name', type: 'text', required: true },
    { name: 'email', type: 'email', required: true },
    { name: 'phone', type: 'tel', required: false },
    { name: 'job_title', type: 'text', required: false },
    { name: 'specialization', type: 'text', required: false },
    { name: 'joined_on', type: 'date', required: false },
    ...(can('employees.financials')
        ? [{ name: 'salary', type: 'number', required: false }]
        : []),
]);

const form = useForm<Record<string, any>>({
    ...Object.fromEntries(
        textFields.value.map((field) => [
            field.name,
            props.employee?.[field.name] ?? '',
        ]),
    ),
    department_id: props.employee?.department_id ?? '',
    employment_type: props.employee?.employment_type ?? 'full_time',
    role: props.employee?.role ?? '',
    is_active: props.employee?.is_active ?? true,
    avatar: null,
});
const errors = computed(
    () => form.errors as Record<string, string | undefined>,
);

const chooseAvatar = (event: Event) => {
    form.avatar = (event.target as HTMLInputElement).files?.[0] ?? null;
};

const submit = () => {
    const employee = props.employee;

    // PHP only reads uploaded files from POST requests, so the method is spoofed.
    form.transform((data) =>
        employee ? { ...data, _method: 'put' } : data,
    ).post(employee ? update.url(employee.id) : store.url(), {
        preserveScroll: true,
        forceFormData: true,
    });
};
</script>

<template>
    <Head :title="employee ? $t('employees.edit') : $t('employees.new')" />

    <form
        class="grid max-w-3xl content-start gap-4 p-4 sm:grid-cols-2 md:p-6"
        @submit.prevent="submit"
    >
        <div class="sm:col-span-2">
            <h1 class="text-2xl font-semibold tracking-tight">
                {{ employee ? $t('employees.edit') : $t('employees.new') }}
            </h1>
            <p v-if="!employee" class="text-sm text-muted-foreground">
                {{ $t('employees.link_hint') }}
            </p>
        </div>

        <FormField
            v-for="field in textFields"
            :id="field.name"
            :key="field.name"
            :label="$t(`employees.fields.${field.name}`)"
            :error="errors[field.name]"
        >
            <Input
                :id="field.name"
                v-model="form[field.name]"
                :type="field.type"
                :required="field.required"
                :step="field.name === 'salary' ? '0.01' : undefined"
            />
        </FormField>

        <FormField
            id="department_id"
            :label="$t('employees.fields.department_id')"
            :error="errors.department_id"
        >
            <select
                id="department_id"
                v-model="form.department_id"
                class="h-9 rounded-md border bg-background px-3 text-sm"
            >
                <option value="">{{ $t('form.choose') }}</option>
                <option
                    v-for="item in departments"
                    :key="item.id"
                    :value="item.id"
                >
                    {{ item.name }}
                </option>
            </select>
        </FormField>

        <FormField
            id="employment_type"
            :label="$t('employees.fields.employment_type')"
            :error="errors.employment_type"
        >
            <select
                id="employment_type"
                v-model="form.employment_type"
                class="h-9 rounded-md border bg-background px-3 text-sm"
            >
                <option
                    v-for="type in employmentTypes"
                    :key="type"
                    :value="type"
                >
                    {{ $t(`employees.types.${type}`) }}
                </option>
            </select>
        </FormField>

        <FormField
            id="role"
            :label="$t('employees.fields.role')"
            :error="errors.role"
        >
            <select
                id="role"
                v-model="form.role"
                class="h-9 rounded-md border bg-background px-3 text-sm"
            >
                <option value="">{{ $t('employees.no_role') }}</option>
                <option v-for="role in roles" :key="role" :value="role">
                    {{
                        $te(`roles.names.${role}`)
                            ? $t(`roles.names.${role}`)
                            : role
                    }}
                </option>
            </select>
        </FormField>

        <FormField
            id="avatar"
            :label="$t('employees.fields.avatar')"
            :error="errors.avatar"
        >
            <Input
                id="avatar"
                type="file"
                accept="image/png,image/jpeg,image/webp"
                @change="chooseAvatar"
            />
        </FormField>

        <Label class="flex items-center gap-2 sm:col-span-2">
            <Checkbox v-model="form.is_active" />
            {{ $t('users.account_active') }}
        </Label>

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
