<script setup lang="ts">
defineProps<{ title: string; text?: string | null; preview?: boolean }>();
</script>

<template>
    <header class="mx-auto w-full max-w-6xl px-5 pt-16 pb-10">
        <p
            v-if="preview"
            class="mb-4 rounded-md border border-dashed p-3 text-sm"
        >
            {{ $t('site.preview') }}
        </p>
        <h1 class="text-4xl font-semibold tracking-tight md:text-5xl">
            {{ title }}
        </h1>
        <p v-if="text" class="mt-4 max-w-2xl text-lg text-muted-foreground">
            {{ text }}
        </p>
    </header>
</template>
