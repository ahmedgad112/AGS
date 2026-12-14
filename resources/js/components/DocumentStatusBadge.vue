<script setup lang="ts">
import { Badge } from '@/components/ui/badge';

/** The state of a quotation or a contract. */
defineProps<{ status: string }>();

// Full class names, so Tailwind can find them.
const tones: Record<string, string> = {
    draft: 'border-slate-500/40 bg-slate-500/15 text-slate-700 dark:text-slate-300',
    sent: 'border-sky-500/40 bg-sky-500/15 text-sky-700 dark:text-sky-300',
    expired:
        'border-amber-500/40 bg-amber-500/15 text-amber-700 dark:text-amber-300',
    accepted:
        'border-emerald-500/40 bg-emerald-500/15 text-emerald-700 dark:text-emerald-300',
    rejected:
        'border-rose-500/40 bg-rose-500/15 text-rose-700 dark:text-rose-300',
    cancelled: 'text-muted-foreground',
};
</script>

<template>
    <Badge variant="outline" :class="tones[status]">
        {{ $t(`documents.statuses.${status}`) }}
    </Badge>
</template>
