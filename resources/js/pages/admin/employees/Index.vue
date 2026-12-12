<script setup lang="ts">
import DeleteButton from '@/components/DeleteButton.vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { Pencil, Plus } from '@lucide/vue';
import { useDebounceFn } from '@vueuse/core';
import { reactive, ref } from 'vue';
import DataPagination from '@/components/DataPagination.vue';
import EmptyState from '@/components/EmptyState.vue';
import InputError from '@/components/InputError.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { useCan } from '@/composables/useCan';
import { destroy, store, update } from '@/routes/admin/departments';
import { create, index, show } from '@/routes/admin/employees';
import type { Paginated } from '@/types';

type Row = {
    id: number;
    code: string;
    name: string;
    email: string;
    job_title: string | null;
    department: string | null;
    is_active: boolean;
};

const props = defineProps<{
    employees: Paginated<Row>;
    filters: { search: string; department: number | '' };
    departments: {
        id: number;
        name: string;
        name_en: string;
        name_ar: string;
    }[];
}>();

defineOptions({
    layout: { breadcrumbs: [{ title: 'nav.employees', href: index() }] },
});

const can = useCan();
const filters = reactive({ ...props.filters });
const department = useForm({ name_en: '', name_ar: '' });

const apply = () =>
    router.get(
        index.url(),
        {
            ...(filters.search ? { search: filters.search } : {}),
            ...(filters.department ? { department: filters.department } : {}),
        },
        { preserveState: true, replace: true },
    );

const applySoon = useDebounceFn(apply, 300);

const editing = ref<number | null>(null);

const stopEditing = () => {
    editing.value = null;
    department.reset();
    department.clearErrors();
};

const rename = (item: { id: number; name_en: string; name_ar: string }) => {
    editing.value = item.id;
    department.name_en = item.name_en;
    department.name_ar = item.name_ar;
};

const saveDepartment = () => {
    const options = { preserveScroll: true, onSuccess: stopEditing };

    if (editing.value === null) {
        department.post(store.url(), options);
    } else {
        department.put(update.url(editing.value), options);
    }
};
</script>

<template>
    <Head :title="$t('employees.title')" />

    <div class="flex flex-col gap-4 p-4 md:p-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h1 class="text-2xl font-semibold tracking-tight">
                {{ $t('employees.title') }}
            </h1>
            <Button v-if="can('employees.create')" as-child>
                <Link :href="create()">
                    <Plus class="size-4" />{{ $t('employees.new') }}
                </Link>
            </Button>
        </div>

        <div class="flex flex-wrap gap-2">
            <Input
                v-model="filters.search"
                type="search"
                class="max-w-sm"
                :placeholder="$t('employees.search')"
                :aria-label="$t('employees.search')"
                @update:model-value="applySoon"
            />
            <select
                v-model="filters.department"
                class="h-9 rounded-md border bg-background px-3 text-sm"
                :aria-label="$t('employees.departments')"
                @change="apply"
            >
                <option value="">{{ $t('employees.all_departments') }}</option>
                <option
                    v-for="item in departments"
                    :key="item.id"
                    :value="item.id"
                >
                    {{ item.name }}
                </option>
            </select>
        </div>

        <ul v-if="employees.data.length" class="divide-y rounded-lg border">
            <li v-for="employee in employees.data" :key="employee.id">
                <Link
                    :href="show(employee.id)"
                    class="flex flex-wrap items-center justify-between gap-3 p-4 hover:bg-muted"
                >
                    <span>
                        <span class="block font-medium">{{
                            employee.name
                        }}</span>
                        <span class="text-sm text-muted-foreground">
                            <bdi>{{ employee.code }}</bdi> ·
                            <bdi>{{ employee.email }}</bdi>
                            <template v-if="employee.job_title">
                                · {{ employee.job_title }}
                            </template>
                            <template v-if="employee.department">
                                · {{ employee.department }}
                            </template>
                        </span>
                    </span>
                    <Badge
                        :variant="employee.is_active ? 'default' : 'outline'"
                    >
                        {{
                            employee.is_active
                                ? $t('common.active')
                                : $t('common.inactive')
                        }}
                    </Badge>
                </Link>
            </li>
        </ul>
        <EmptyState v-else :title="$t('employees.empty')" />
        <DataPagination :page="employees" />

        <section
            v-if="can('employees.update')"
            class="space-y-3 rounded-lg border p-5"
        >
            <h2 class="font-medium">{{ $t('employees.departments') }}</h2>
            <ul class="flex flex-wrap gap-2">
                <li
                    v-for="item in departments"
                    :key="item.id"
                    class="flex items-center gap-1 rounded-full border ps-3 text-sm"
                >
                    {{ item.name }}
                    <Button
                        variant="ghost"
                        size="icon"
                        :aria-label="$t('common.edit')"
                        @click="rename(item)"
                    >
                        <Pencil class="size-4" />
                    </Button>
                    <DeleteButton
                        :url="destroy.url(item.id)"
                        :name="item.name"
                    />
                </li>
            </ul>
            <form class="flex flex-wrap gap-2" @submit.prevent="saveDepartment">
                <Input
                    v-model="department.name_en"
                    dir="ltr"
                    class="max-w-60"
                    required
                    :placeholder="$t('employees.fields.name_en')"
                />
                <Input
                    v-model="department.name_ar"
                    dir="rtl"
                    class="max-w-60"
                    required
                    :placeholder="$t('employees.fields.name_ar')"
                />
                <Button type="submit" variant="outline">
                    {{
                        editing === null
                            ? $t('employees.add_department')
                            : $t('common.save')
                    }}
                </Button>
                <Button
                    v-if="editing !== null"
                    type="button"
                    variant="ghost"
                    @click="stopEditing"
                >
                    {{ $t('common.cancel') }}
                </Button>
                <InputError
                    class="w-full"
                    :message="department.errors.name_en"
                />
            </form>
        </section>
    </div>
</template>
