<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { ExternalLink, Inbox, Send } from '@lucide/vue';
import { useDebounceFn } from '@vueuse/core';
import { ref } from 'vue';
import DataPagination from '@/components/DataPagination.vue';
import EmptyState from '@/components/EmptyState.vue';
import SelectBox from '@/components/SelectBox.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { useFormat } from '@/composables/useFormat';
import { index } from '@/routes/admin/emails';
import { index as inbox } from '@/routes/admin/inbox';
import { create } from '@/routes/admin/users/email';
import type { Paginated } from '@/types';

const props = defineProps<{
    logs: Paginated<{
        id: number;
        to: string;
        subject: string;
        status: string;
        sender: string | null;
        at: string;
    }>;
    recipients: { id: number; label: string }[];
    filters: { search: string };
    webmail: string;
}>();

defineOptions({
    layout: { breadcrumbs: [{ title: 'nav.emails', href: index() }] },
});

const { dateTime } = useFormat();
const recipient = ref<number | ''>('');
const write = () => {
    if (recipient.value !== '') {
        router.get(create.url(recipient.value));
    }
};

const search = ref(props.filters.search);
const apply = useDebounceFn(
    () =>
        router.get(index.url(), search.value ? { search: search.value } : {}, {
            preserveState: true,
            replace: true,
        }),
    300,
);
</script>

<template>
    <Head :title="$t('emails.page')" />

    <div class="flex flex-col gap-6 p-4 md:p-6">
        <h1 class="text-2xl font-semibold tracking-tight">
            {{ $t('emails.page') }}
        </h1>

        <div class="grid gap-3 md:grid-cols-2">
            <section class="space-y-3 rounded-xl border bg-card p-5">
                <h2 class="flex items-center gap-2 font-semibold">
                    <Send class="size-5" />{{ $t('emails.title') }}
                </h2>
                <div class="flex flex-wrap gap-2">
                    <SelectBox
                        v-model="recipient"
                        class="min-w-0 flex-1"
                        :aria-label="$t('emails.to')"
                        :options="
                            recipients.map((item) => ({
                                value: item.id,
                                label: item.label,
                            }))
                        "
                        :placeholder="$t('emails.to')"
                    />
                    <Button :disabled="recipient === ''" @click="write">
                        {{ $t('emails.write') }}
                    </Button>
                </div>
            </section>

            <section class="space-y-3 rounded-xl border bg-card p-5">
                <h2 class="flex items-center gap-2 font-semibold">
                    <Inbox class="size-5" />{{ $t('emails.inbox') }}
                </h2>
                <p class="text-sm text-muted-foreground">
                    {{ $t('emails.inbox_hint') }}
                </p>
                <Button class="me-2" as-child>
                    <Link :href="inbox()">
                        <Inbox class="size-4" />{{ $t('emails.open_inbox') }}
                    </Link>
                </Button>
                <Button variant="outline" as-child>
                    <a :href="webmail" target="_blank" rel="noopener">
                        <ExternalLink class="size-4" />{{
                            $t('emails.webmail')
                        }}
                    </a>
                </Button>
            </section>
        </div>

        <section class="space-y-3">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <h2 class="font-semibold">{{ $t('emails.log') }}</h2>
                <Input
                    v-model="search"
                    type="search"
                    class="max-w-xs"
                    :placeholder="$t('common.search')"
                    :aria-label="$t('common.search')"
                    @update:model-value="apply"
                />
            </div>

            <ul v-if="logs.data.length" class="cards">
                <li v-for="log in logs.data" :key="log.id">
                    <div class="space-y-2 p-4">
                        <div class="flex items-start justify-between gap-2">
                            <p class="min-w-0 font-medium" dir="auto">
                                {{ log.subject }}
                            </p>
                            <Badge
                                :variant="
                                    log.status === 'sent'
                                        ? 'secondary'
                                        : 'destructive'
                                "
                            >
                                {{ $t(`emails.statuses.${log.status}`) }}
                            </Badge>
                        </div>
                        <p class="truncate text-sm text-muted-foreground">
                            <bdi>{{ log.to }}</bdi>
                        </p>
                        <p class="text-xs text-muted-foreground">
                            {{ dateTime(log.at) }}
                            <template v-if="log.sender">
                                · {{ log.sender }}
                            </template>
                        </p>
                    </div>
                </li>
            </ul>
            <EmptyState v-else :title="$t('emails.empty')" />
            <DataPagination :page="logs" />
        </section>
    </div>
</template>
