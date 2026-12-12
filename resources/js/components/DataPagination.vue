<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { Button } from '@/components/ui/button';
import type { Paginated } from '@/types';

defineProps<{
    page: Paginated<unknown>;
}>();
</script>

<template>
    <div
        v-if="page.total > page.per_page"
        class="flex items-center justify-between gap-4 text-sm text-muted-foreground"
    >
        <span>{{
            $t('common.showing', {
                from: page.from,
                to: page.to,
                total: page.total,
            })
        }}</span>
        <div class="flex gap-2">
            <Button
                v-if="page.prev_page_url"
                variant="outline"
                size="sm"
                as-child
            >
                <Link :href="page.prev_page_url" preserve-scroll>
                    {{ $t('common.previous') }}
                </Link>
            </Button>
            <Button
                v-if="page.next_page_url"
                variant="outline"
                size="sm"
                as-child
            >
                <Link :href="page.next_page_url" preserve-scroll>
                    {{ $t('common.next') }}
                </Link>
            </Button>
        </div>
    </div>
</template>
