<script setup lang="ts">
import PermissionGrid from '@/components/PermissionGrid.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { index, store, update } from '@/routes/admin/roles';

const props = defineProps<{
    role: {
        id: number;
        name: string;
        permissions: string[];
        is_default: boolean;
    } | null;
    permissions: string[];
}>();

defineOptions({
    layout: { breadcrumbs: [{ title: 'nav.roles', href: index() }] },
});

const form = useForm({
    name: props.role?.name ?? '',
    permissions: [...(props.role?.permissions ?? [])],
});

const submit = () => {
    if (props.role) {
        form.put(update.url(props.role.id), { preserveScroll: true });
    } else {
        form.post(store.url(), { preserveScroll: true });
    }
};
</script>

<template>
    <Head :title="role ? $t('roles.edit') : $t('roles.new')" />

    <form
        class="flex max-w-2xl flex-col gap-6 p-4 md:p-6"
        @submit.prevent="submit"
    >
        <h1 class="text-2xl font-semibold tracking-tight">
            {{ role ? $t('roles.edit') : $t('roles.new') }}
        </h1>

        <div class="grid gap-2">
            <Label for="name">{{ $t('roles.name') }}</Label>
            <Input
                id="name"
                v-model="form.name"
                :readonly="role?.is_default"
                required
            />
            <InputError :message="form.errors.name" />
        </div>

        <div class="grid gap-4">
            <p class="text-sm font-medium">{{ $t('roles.permissions') }}</p>
            <PermissionGrid
                v-model="form.permissions"
                :permissions="permissions"
            />
            <InputError :message="form.errors.permissions" />
        </div>

        <div class="flex gap-2">
            <Button type="submit" :disabled="form.processing">{{
                $t('common.save')
            }}</Button>
            <Button variant="ghost" as-child>
                <Link :href="index()">{{ $t('common.cancel') }}</Link>
            </Button>
        </div>
    </form>
</template>
