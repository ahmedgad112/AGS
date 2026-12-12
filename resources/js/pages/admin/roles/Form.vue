<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import { computed } from 'vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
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

const groups = computed(() => {
    const result: Record<string, { name: string; ability: string }[]> = {};

    for (const name of props.permissions) {
        const [resource, ability] = name.split('.');
        (result[resource] ??= []).push({ name, ability });
    }

    return result;
});

const toggle = (permission: string, checked: boolean) => {
    form.permissions = checked
        ? [...form.permissions, permission]
        : form.permissions.filter((name) => name !== permission);
};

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
            <fieldset
                v-for="(items, resource) in groups"
                :key="resource"
                class="rounded-lg border p-4"
            >
                <legend class="px-1 text-sm font-medium">
                    {{ $t(`permissions.groups.${resource}`) }}
                </legend>
                <div class="flex flex-wrap gap-4">
                    <Label
                        v-for="item in items"
                        :key="item.name"
                        class="flex items-center gap-2 font-normal"
                    >
                        <Checkbox
                            :model-value="form.permissions.includes(item.name)"
                            @update:model-value="
                                (value) => toggle(item.name, value === true)
                            "
                        />
                        {{ $t(`permissions.abilities.${item.ability}`) }}
                    </Label>
                </div>
            </fieldset>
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
