<script setup lang="ts">
defineProps<{ title?: string | null; muted?: boolean }>();
</script>

<template>
    <section v-reveal :class="muted ? 'bg-muted' : ''">
        <div class="mx-auto w-full max-w-6xl px-5 py-16">
            <h2
                v-if="title"
                class="mb-8 text-2xl font-semibold tracking-tight md:text-3xl"
            >
                {{ title }}
            </h2>
            <slot />
        </div>
    </section>
</template>
