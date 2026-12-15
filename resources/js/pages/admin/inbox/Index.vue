<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { RefreshCw } from '@lucide/vue';
import EmptyState from '@/components/EmptyState.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { useFormat } from '@/composables/useFormat';
import { index, show } from '@/routes/admin/inbox';

defineProps<{
    address: string | null;
    messages: {
        uid: number;
        from: string;
        name: string;
        subject: string;
        date: string | null;
        seen: boolean;
    }[];
    total: number;
    page: number;
    hasMore: boolean;
    problem: 'not_configured' | 'unreachable' | null;
}>();

defineOptions({
    layout: { breadcrumbs: [{ title: 'nav.inbox', href: index() }] },
});

const { dateTime } = useFormat();
</script>

<template>
    <Head :title="$t('inbox_mail.title')" />

    <div class="flex flex-col gap-4 p-4 md:p-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-2xl font-semibold tracking-tight">
                    {{ $t('inbox_mail.title') }}
                </h1>
                <p v-if="address" class="text-sm text-muted-foreground">
                    <bdi>{{ address }}</bdi>
                </p>
            </div>
            <Button variant="outline" as-child>
                <Link :href="index()">
                    <RefreshCw class="size-4" />{{ $t('inbox_mail.refresh') }}
                </Link>
            </Button>
        </div>

        <p
            v-if="problem"
            class="rounded-xl border border-amber-500/40 bg-amber-500/10 p-4 text-sm"
        >
            {{ $t(`inbox_mail.${problem}`) }}
        </p>

        <ul v-else-if="messages.length" class="cards">
            <li v-for="message in messages" :key="message.uid">
                <Link
                    :href="show(message.uid)"
                    class="flex gap-2 p-4 hover:bg-muted"
                >
                    <span class="flex w-full items-start justify-between gap-2">
                        <span
                            class="min-w-0"
                            :class="!message.seen && 'font-semibold'"
                            dir="auto"
                        >
                            {{ message.subject || $t('inbox_mail.no_subject') }}
                        </span>
                        <Badge v-if="!message.seen">
                            {{ $t('inbox_mail.new') }}
                        </Badge>
                    </span>
                    <span class="w-full truncate text-sm text-muted-foreground">
                        {{ message.name }} <bdi>{{ message.from }}</bdi>
                    </span>
                    <span class="text-xs text-muted-foreground">
                        {{ message.date ? dateTime(message.date) : '' }}
                    </span>
                </Link>
            </li>
        </ul>
        <EmptyState v-else :title="$t('inbox_mail.empty')" />

        <div v-if="page > 1 || hasMore" class="flex justify-center gap-2">
            <Button v-if="page > 1" variant="outline" as-child>
                <Link :href="index({ query: { page: page - 1 } })">
                    {{ $t('common.previous') }}
                </Link>
            </Button>
            <Button v-if="hasMore" variant="outline" as-child>
                <Link :href="index({ query: { page: page + 1 } })">
                    {{ $t('common.next') }}
                </Link>
            </Button>
        </div>
    </div>
</template>
