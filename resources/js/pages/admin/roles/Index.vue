<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { Pencil, Plus, Trash2 } from '@lucide/vue';
import { ref } from 'vue';
import ConfirmDialog from '@/components/ConfirmDialog.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { useCan } from '@/composables/useCan';
import { create, destroy, edit, index } from '@/routes/admin/roles';

type Row = {
    id: number;
    name: string;
    permissions: string[];
    users_count: number;
    is_default: boolean;
    is_locked: boolean;
    can_manage: boolean;
};

defineProps<{ roles: Row[] }>();

defineOptions({
    layout: { breadcrumbs: [{ title: 'nav.roles', href: index() }] },
});

const can = useCan();
const confirming = ref(false);
const selected = ref<Row | null>(null);

const askToDelete = (role: Row) => {
    selected.value = role;
    confirming.value = true;
};

const remove = () => {
    if (selected.value) {
        router.delete(destroy.url(selected.value.id), { preserveScroll: true });
    }
};
</script>

<template>
    <Head :title="$t('roles.title')" />

    <div class="flex flex-col gap-4 p-4 md:p-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-2xl font-semibold tracking-tight">
                    {{ $t('roles.title') }}
                </h1>
                <p class="text-sm text-muted-foreground">
                    {{ $t('roles.description') }}
                </p>
            </div>
            <Button v-if="can('roles.create')" as-child>
                <Link :href="create()"
                    ><Plus class="size-4" />{{ $t('roles.new') }}</Link
                >
            </Button>
        </div>

        <ul class="divide-y rounded-lg border">
            <li
                v-for="role in roles"
                :key="role.id"
                class="flex flex-wrap items-center justify-between gap-3 p-4"
            >
                <div>
                    <p class="flex items-center gap-2 font-medium">
                        {{
                            $te(`roles.names.${role.name}`)
                                ? $t(`roles.names.${role.name}`)
                                : role.name
                        }}
                        <Badge v-if="role.is_default" variant="outline">{{
                            $t('roles.default')
                        }}</Badge>
                    </p>
                    <p class="text-sm text-muted-foreground">
                        {{
                            $t('roles.users_count', { count: role.users_count })
                        }}
                        ·
                        {{
                            role.is_locked
                                ? $t('roles.full_access')
                                : $t('roles.permissions_count', {
                                      count: role.permissions.length,
                                  })
                        }}
                    </p>
                </div>
                <div
                    v-if="!role.is_locked && role.can_manage"
                    class="flex gap-1"
                >
                    <Button
                        v-if="can('roles.update')"
                        variant="ghost"
                        size="icon"
                        as-child
                    >
                        <Link
                            :href="edit(role.id)"
                            :aria-label="$t('common.edit')"
                            ><Pencil class="size-4"
                        /></Link>
                    </Button>
                    <Button
                        v-if="can('roles.delete') && !role.is_default"
                        variant="ghost"
                        size="icon"
                        :aria-label="$t('common.delete')"
                        @click="askToDelete(role)"
                    >
                        <Trash2 class="size-4" />
                    </Button>
                </div>
            </li>
        </ul>
    </div>

    <ConfirmDialog
        v-model:open="confirming"
        :title="$t('roles.delete_title')"
        :description="
            $t('roles.delete_description', { name: selected?.name ?? '' })
        "
        @confirm="remove"
    />
</template>
