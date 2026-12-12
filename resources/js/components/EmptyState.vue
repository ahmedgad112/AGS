<script setup lang="ts">
import { Inbox } from '@lucide/vue';

defineProps<{
    title: string;
    hint?: string;
}>();
</script>

<template>
    <div class="flex flex-col items-center gap-2 p-10 text-center">
        <Inbox class="size-8 text-muted-foreground" />
        <p class="font-medium">{{ title }}</p>
        <p v-if="hint" class="text-sm text-muted-foreground">{{ hint }}</p>
    </div>
</template>
