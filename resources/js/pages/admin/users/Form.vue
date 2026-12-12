<script setup lang="ts">
import PermissionGrid from '@/components/PermissionGrid.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';
import ConfirmDialog from '@/components/ConfirmDialog.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { index, store, update } from '@/routes/admin/users';

const props = defineProps<{
    user: {
        id: number;
        name: string;
        email: string;
        is_active: boolean;
        roles: string[];
        permissions: string[];
    } | null;
    roles: string[];
    permissions: string[];
    rolePermissions: Record<string, string[]>;
    requires: Record<string, string[]>;
}>();

defineOptions({
    layout: { breadcrumbs: [{ title: 'nav.users', href: index() }] },
});

const form = useForm({
    name: props.user?.name ?? '',
    email: props.user?.email ?? '',
    roles: [...(props.user?.roles ?? [])],
    is_active: props.user?.is_active ?? true,
    permissions: [...(props.user?.permissions ?? [])],
});

// The grid is hidden for clients; leftover ticks would be refused with nowhere to show why.
watch(
    () => form.roles.includes('Client'),
    (isClient) => {
        if (isClient) {
            form.permissions = [];
        }
    },
);

const inherited = computed(() =>
    form.roles.flatMap((role) => props.rolePermissions[role] ?? []),
);

const confirming = ref(false);

const toggleRole = (role: string, checked: boolean) => {
    form.roles = checked
        ? [...form.roles, role]
        : form.roles.filter((name) => name !== role);
};

const save = () => {
    if (props.user) {
        form.put(update.url(props.user.id), { preserveScroll: true });
    } else {
        form.post(store.url(), { preserveScroll: true });
    }
};

const submit = () => {
    if (props.user?.is_active && !form.is_active) {
        confirming.value = true;

        return;
    }

    save();
};
</script>

<template>
    <Head :title="user ? $t('users.edit') : $t('users.new')" />

    <form
        class="flex max-w-2xl flex-col gap-6 p-4 md:p-6"
        @submit.prevent="submit"
    >
        <h1 class="text-2xl font-semibold tracking-tight">
            {{ user ? $t('users.edit') : $t('users.new') }}
        </h1>

        <div class="grid gap-2">
            <Label for="name">{{ $t('users.name') }}</Label>
            <Input id="name" v-model="form.name" required />
            <InputError :message="form.errors.name" />
        </div>

        <div class="grid gap-2">
            <Label for="email">{{ $t('users.email') }}</Label>
            <Input
                id="email"
                v-model="form.email"
                type="email"
                dir="ltr"
                required
            />
            <InputError :message="form.errors.email" />
            <p v-if="!user" class="text-xs text-muted-foreground">
                {{ $t('users.invite_hint') }}
            </p>
        </div>

        <fieldset class="grid gap-3">
            <legend class="mb-2 text-sm font-medium">
                {{ $t('users.roles') }}
            </legend>
            <div class="grid gap-3 sm:grid-cols-2">
                <Label
                    v-for="role in roles"
                    :key="role"
                    class="flex items-center gap-2 font-normal"
                >
                    <Checkbox
                        :model-value="form.roles.includes(role)"
                        @update:model-value="
                            (value) => toggleRole(role, value === true)
                        "
                    />
                    {{
                        $te(`roles.names.${role}`)
                            ? $t(`roles.names.${role}`)
                            : role
                    }}
                </Label>
            </div>
            <InputError :message="form.errors.roles" />
        </fieldset>

        <div v-if="!form.roles.includes('Client')" class="grid gap-2">
            <p class="text-sm font-medium">
                {{ $t('users.extra_permissions') }}
            </p>
            <p class="text-xs text-muted-foreground">
                {{ $t('users.extra_hint') }}
            </p>
            <PermissionGrid
                v-model="form.permissions"
                :permissions="permissions"
                :inherited="inherited"
                :requires="requires"
            />
            <InputError :message="form.errors.permissions" />
        </div>

        <div class="grid gap-1">
            <Label class="flex items-center gap-2">
                <Checkbox v-model="form.is_active" />
                {{ $t('users.account_active') }}
            </Label>
            <p class="text-xs text-muted-foreground">
                {{ $t('users.active_hint') }}
            </p>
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

    <ConfirmDialog
        v-model:open="confirming"
        :title="$t('users.deactivate_title')"
        :description="$t('users.deactivate_description')"
        @confirm="save"
    />
</template>
