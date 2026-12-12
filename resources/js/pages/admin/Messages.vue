<script setup lang="ts">
import DeleteButton from '@/components/DeleteButton.vue';
import { Head, router } from '@inertiajs/vue3';
import DataPagination from '@/components/DataPagination.vue';
import EmptyState from '@/components/EmptyState.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { useCan } from '@/composables/useCan';
import { useFormat } from '@/composables/useFormat';
import { destroy, index, update } from '@/routes/admin/messages';
import type { Paginated } from '@/types';

defineProps<{
    messages: Paginated<{
        id: number;
        name: string;
        email: string;
        phone: string | null;
        subject: string;
        message: string;
        read: boolean;
        created_at: string;
    }>;
}>();

defineOptions({
    layout: { breadcrumbs: [{ title: 'nav.messages', href: index() }] },
});

const can = useCan();
const { dateTime } = useFormat();

const markRead = (id: number) =>
    router.put(update.url(id), {}, { preserveScroll: true });
</script>

<template>
    <Head :title="$t('inbox.title')" />

    <div class="flex flex-col gap-4 p-4 md:p-6">
        <h1 class="text-2xl font-semibold tracking-tight">
            {{ $t('inbox.title') }}
        </h1>

        <ul v-if="messages.data.length" class="divide-y rounded-lg border">
            <li
                v-for="item in messages.data"
                :key="item.id"
                class="space-y-2 p-4"
            >
                <p class="flex flex-wrap items-center justify-between gap-2">
                    <span class="flex items-center gap-2 font-medium">
                        {{ item.subject }}
                        <Badge v-if="!item.read">{{
                            $t('inbox.unread')
                        }}</Badge>
                    </span>
                    <time
                        class="text-sm text-muted-foreground"
                        :datetime="item.created_at"
                    >
                        {{ dateTime(item.created_at) }}
                    </time>
                    <DeleteButton
                        v-if="can('leads.delete')"
                        :url="destroy.url(item.id)"
                        :name="item.subject"
                    />
                </p>
                <p class="text-sm text-muted-foreground">
                    {{ item.name }} · <bdi>{{ item.email }}</bdi>
                    <template v-if="item.phone">
                        · <bdi>{{ item.phone }}</bdi>
                    </template>
                </p>
                <p class="whitespace-pre-line" dir="auto">{{ item.message }}</p>
                <Button
                    v-if="!item.read && can('leads.update')"
                    variant="outline"
                    size="sm"
                    @click="markRead(item.id)"
                >
                    {{ $t('inbox.mark_read') }}
                </Button>
            </li>
        </ul>
        <EmptyState v-else :title="$t('inbox.empty')" />
        <DataPagination :page="messages" />
    </div>
</template>
