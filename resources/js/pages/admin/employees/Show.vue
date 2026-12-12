<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { impersonate as impersonateUser } from '@/routes/admin/users';
import { Head, Link } from '@inertiajs/vue3';
import { Pencil } from '@lucide/vue';
import { computed } from 'vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { useCan } from '@/composables/useCan';
import { useFormat } from '@/composables/useFormat';
import { avatar, edit, index } from '@/routes/admin/employees';

const props = defineProps<{
    impersonate: number | null;
    employee: Record<string, any> & { id: number };
    canManage: boolean;
    workload: Record<string, number | string>;
}>();

defineOptions({
    layout: { breadcrumbs: [{ title: 'nav.employees', href: index() }] },
});

const can = useCan();
const { date, number } = useFormat();

const rows = computed(() =>
    [
        { key: 'email', value: props.employee.email },
        { key: 'phone', value: props.employee.phone },
        { key: 'job_title', value: props.employee.job_title },
        { key: 'department_id', value: props.employee.department },
        { key: 'specialization', value: props.employee.specialization },
        {
            key: 'joined_on',
            value: props.employee.joined_on
                ? date(props.employee.joined_on)
                : null,
        },
        // Present only when the server decided this viewer may see it.
        {
            key: 'salary',
            value: props.employee.salary
                ? number(Number(props.employee.salary))
                : null,
        },
    ].filter((row) => row.value),
);
</script>

<template>
    <Head :title="employee.name" />

    <div class="flex max-w-3xl flex-col gap-6 p-4 md:p-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="flex items-center gap-4">
                <img
                    v-if="employee.has_avatar"
                    :src="avatar.url(employee.id)"
                    alt=""
                    class="size-16 rounded-full object-cover"
                />
                <div>
                    <h1 class="text-2xl font-semibold tracking-tight">
                        {{ employee.name }}
                    </h1>
                    <p class="flex flex-wrap items-center gap-2 text-sm">
                        <bdi class="text-muted-foreground">{{
                            employee.code
                        }}</bdi>
                        <Badge variant="outline">
                            {{
                                $t(
                                    `employees.types.${employee.employment_type}`,
                                )
                            }}
                        </Badge>
                        <Badge v-if="employee.role" variant="secondary">
                            {{
                                $te(`roles.names.${employee.role}`)
                                    ? $t(`roles.names.${employee.role}`)
                                    : employee.role
                            }}
                        </Badge>
                        <Badge v-if="!employee.is_active">
                            {{ $t('common.inactive') }}
                        </Badge>
                    </p>
                </div>
            </div>
            <Button
                v-if="impersonate"
                variant="outline"
                @click="router.post(impersonateUser.url(impersonate))"
            >
                {{ $t('impersonation.start') }}
            </Button>
            <Button
                v-if="can('employees.update') && canManage"
                variant="outline"
                as-child
            >
                <Link :href="edit(employee.id)">
                    <Pencil class="size-4" />{{ $t('common.edit') }}
                </Link>
            </Button>
        </div>

        <dl class="grid gap-4 rounded-lg border p-5 sm:grid-cols-2">
            <div v-for="row in rows" :key="row.key">
                <dt class="text-sm text-muted-foreground">
                    {{ $t(`employees.fields.${row.key}`) }}
                </dt>
                <dd><bdi>{{ row.value }}</bdi></dd>
            </div>
        </dl>
        <dl class="grid grid-cols-2 gap-3 sm:grid-cols-3">
            <div
                v-for="(value, key) in workload"
                :key="key"
                class="rounded-lg border p-4"
            >
                <dt class="text-sm text-muted-foreground">
                    {{ $t(`employees.workload.${key}`) }}
                </dt>
                <dd class="text-xl font-semibold tabular-nums">{{ value }}</dd>
            </div>
        </dl>
    </div>
</template>
