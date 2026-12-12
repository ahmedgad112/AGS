<script setup lang="ts">
import { impersonate } from '@/routes/admin/users';
import { Head, Link, router } from '@inertiajs/vue3';
import { LogIn, Pencil, Plus } from '@lucide/vue';
import { useDebounceFn } from '@vueuse/core';
import { ref } from 'vue';
import DataPagination from '@/components/DataPagination.vue';
import EmptyState from '@/components/EmptyState.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { useCan } from '@/composables/useCan';
import { create, edit, index } from '@/routes/admin/users';
import type { Paginated } from '@/types';

type Row = {
    id: number;
    name: string;
    email: string;
    is_active: boolean;
    roles: string[];
    can_edit: boolean;
    can_impersonate: boolean;
};

const props = defineProps<{
    users: Paginated<Row>;
    filters: { search: string };
}>();

defineOptions({
    layout: { breadcrumbs: [{ title: 'nav.users', href: index() }] },
});

const can = useCan();
const search = ref(props.filters.search);

const applySearch = useDebounceFn(() => {
    router.get(index.url(), search.value ? { search: search.value } : {}, {
        preserveState: true,
        replace: true,
    });
}, 300);
</script>

<template>
    <Head :title="$t('users.title')" />

    <div class="flex flex-col gap-4 p-4 md:p-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-2xl font-semibold tracking-tight">
                    {{ $t('users.title') }}
                </h1>
                <p class="text-sm text-muted-foreground">
                    {{ $t('users.description') }}
                </p>
            </div>
            <Button v-if="can('users.create')" as-child>
                <Link :href="create()">
                    <Plus class="size-4" />{{ $t('users.new') }}
                </Link>
            </Button>
        </div>

        <Input
            v-model="search"
            type="search"
            class="max-w-sm"
            :placeholder="$t('common.search')"
            :aria-label="$t('common.search')"
            @update:model-value="applySearch"
        />

        <div class="overflow-x-auto rounded-lg border">
            <table v-if="users.data.length" class="w-full text-sm">
                <thead class="border-b bg-muted/50 text-muted-foreground">
                    <tr class="text-start">
                        <th class="p-3 text-start font-medium">
                            {{ $t('users.name') }}
                        </th>
                        <th class="p-3 text-start font-medium">
                            {{ $t('users.email') }}
                        </th>
                        <th class="p-3 text-start font-medium">
                            {{ $t('users.roles') }}
                        </th>
                        <th class="p-3 text-start font-medium">
                            {{ $t('common.status') }}
                        </th>
                        <th class="p-3">
                            <span class="sr-only">{{
                                $t('common.actions')
                            }}</span>
                        </th>
                    </tr>
                </thead>
                <tbody>
                    <tr
                        v-for="user in users.data"
                        :key="user.id"
                        class="border-b last:border-b-0"
                    >
                        <td class="p-3 font-medium">{{ user.name }}</td>
                        <td class="p-3"><bdi>{{ user.email }}</bdi></td>
                        <td class="p-3">
                            <div class="flex flex-wrap gap-1">
                                <Badge
                                    v-for="role in user.roles"
                                    :key="role"
                                    variant="secondary"
                                >
                                    {{
                                        $te(`roles.names.${role}`)
                                            ? $t(`roles.names.${role}`)
                                            : role
                                    }}
                                </Badge>
                            </div>
                        </td>
                        <td class="p-3">
                            <Badge
                                :variant="
                                    user.is_active ? 'default' : 'outline'
                                "
                            >
                                {{
                                    user.is_active
                                        ? $t('common.active')
                                        : $t('common.inactive')
                                }}
                            </Badge>
                        </td>
                        <td class="p-3 text-end">
                            <Button
                                v-if="user.can_impersonate"
                                variant="ghost"
                                size="icon"
                                :aria-label="$t('impersonation.start')"
                                :title="$t('impersonation.start')"
                                @click="router.post(impersonate.url(user.id))"
                            >
                                <LogIn class="size-4" />
                            </Button>
                            <Button
                                v-if="can('users.update') && user.can_edit"
                                variant="ghost"
                                size="icon"
                                as-child
                            >
                                <Link
                                    :href="edit(user.id)"
                                    :aria-label="$t('common.edit')"
                                >
                                    <Pencil class="size-4" />
                                </Link>
                            </Button>
                        </td>
                    </tr>
                </tbody>
            </table>
            <EmptyState
                v-else
                :title="$t('users.empty')"
                :hint="$t('users.empty_hint')"
            />
        </div>

        <DataPagination :page="users" />
    </div>
</template>
