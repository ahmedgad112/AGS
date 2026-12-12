<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { Eye, Pencil, Plus, Trash2 } from '@lucide/vue';
import { ref } from 'vue';
import ConfirmDialog from '@/components/ConfirmDialog.vue';
import DataPagination from '@/components/DataPagination.vue';
import EmptyState from '@/components/EmptyState.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { useCan } from '@/composables/useCan';
import { create, destroy, edit, index } from '@/routes/admin/content';
import type { Paginated } from '@/types';

type Row = {
    id: number;
    title: string;
    is_published: boolean;
    preview: string | null;
    can_delete: boolean;
};

const props = defineProps<{
    type: string;
    types: string[];
    records: Paginated<Row>;
}>();

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'nav.content', href: index('services') }],
    },
});

const can = useCan();
const confirming = ref(false);
const selected = ref<Row | null>(null);

const askToDelete = (row: Row) => {
    selected.value = row;
    confirming.value = true;
};

const remove = () => {
    if (selected.value) {
        router.delete(
            destroy.url({ type: props.type, id: selected.value.id }),
            { preserveScroll: true },
        );
    }
};
</script>

<template>
    <Head :title="$t(`content.types.${type}`)" />

    <div class="flex flex-col gap-4 p-4 md:p-6">
        <nav class="flex flex-wrap gap-2" :aria-label="$t('content.title')">
            <Button
                v-for="item in types"
                :key="item"
                size="sm"
                :variant="item === type ? 'default' : 'outline'"
                as-child
            >
                <Link :href="index(item)">{{
                    $t(`content.types.${item}`)
                }}</Link>
            </Button>
        </nav>

        <div class="flex flex-wrap items-center justify-between gap-3">
            <h1 class="text-2xl font-semibold tracking-tight">
                {{ $t(`content.types.${type}`) }}
            </h1>
            <Button v-if="can('content.create')" as-child>
                <Link :href="create(type)">
                    <Plus class="size-4" />{{ $t('content.new') }}
                </Link>
            </Button>
        </div>

        <ul v-if="records.data.length" class="divide-y rounded-lg border">
            <li
                v-for="row in records.data"
                :key="row.id"
                class="flex flex-wrap items-center justify-between gap-3 p-4"
            >
                <div class="flex items-center gap-3">
                    <span class="font-medium">{{ row.title }}</span>
                    <Badge :variant="row.is_published ? 'default' : 'outline'">
                        {{
                            row.is_published
                                ? $t('content.published')
                                : $t('content.draft')
                        }}
                    </Badge>
                </div>
                <div class="flex gap-1">
                    <Button
                        v-if="row.preview"
                        variant="ghost"
                        size="icon"
                        as-child
                    >
                        <a
                            :href="row.preview"
                            target="_blank"
                            rel="noopener"
                            :aria-label="$t('content.preview')"
                        >
                            <Eye class="size-4" />
                        </a>
                    </Button>
                    <Button
                        v-if="can('content.update')"
                        variant="ghost"
                        size="icon"
                        as-child
                    >
                        <Link
                            :href="edit({ type, id: row.id })"
                            :aria-label="$t('common.edit')"
                        >
                            <Pencil class="size-4" />
                        </Link>
                    </Button>
                    <Button
                        v-if="can('content.delete') && row.can_delete"
                        variant="ghost"
                        size="icon"
                        :aria-label="$t('common.delete')"
                        @click="askToDelete(row)"
                    >
                        <Trash2 class="size-4" />
                    </Button>
                </div>
            </li>
        </ul>
        <EmptyState v-else :title="$t('content.empty')" />
        <DataPagination :page="records" />
    </div>

    <ConfirmDialog
        v-model:open="confirming"
        :title="$t('content.delete_title')"
        :description="
            $t('content.delete_description', { name: selected?.title ?? '' })
        "
        @confirm="remove"
    />
</template>
