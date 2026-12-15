<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { Mail, Pencil, Plus } from '@lucide/vue';
import { useDebounceFn } from '@vueuse/core';
import { ref } from 'vue';
import DataPagination from '@/components/DataPagination.vue';
import EmptyState from '@/components/EmptyState.vue';
import { Badge } from '@/components/ui/badge';
import LoginAsButton from '@/components/LoginAsButton.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { useCan } from '@/composables/useCan';
import { create, edit, index } from '@/routes/admin/users';
import { create as emailUser } from '@/routes/admin/users/email';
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

        <ul v-if="users.data.length" class="cards">
            <li v-for="user in users.data" :key="user.id">
                <div class="space-y-3 p-4">
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0">
                            <p class="truncate font-semibold">
                                {{ user.name }}
                            </p>
                            <p class="truncate text-sm text-muted-foreground">
                                <bdi>{{ user.email }}</bdi>
                            </p>
                        </div>
                        <Badge
                            :variant="user.is_active ? 'default' : 'outline'"
                        >
                            {{
                                user.is_active
                                    ? $t('common.active')
                                    : $t('common.inactive')
                            }}
                        </Badge>
                    </div>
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
                </div>
                <div class="flex flex-wrap items-center gap-2 border-t p-3">
                    <LoginAsButton
                        v-if="user.can_impersonate"
                        :user-id="user.id"
                    />
                    <template v-if="can('users.update') && user.can_edit">
                        <Button variant="outline" size="sm" as-child>
                            <Link :href="emailUser(user.id)">
                                <Mail class="size-4" />{{ $t('emails.button') }}
                            </Link>
                        </Button>
                        <Button variant="ghost" size="sm" as-child>
                            <Link :href="edit(user.id)">
                                <Pencil class="size-4" />{{ $t('common.edit') }}
                            </Link>
                        </Button>
                    </template>
                </div>
            </li>
        </ul>
        <EmptyState
            v-else
            :title="$t('users.empty')"
            :hint="$t('users.empty_hint')"
        />

        <DataPagination :page="users" />
    </div>
</template>
