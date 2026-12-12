<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import PageHeader from '@/components/site/PageHeader.vue';

defineProps<{
    page: { title: string; body: string | null };
    preview: boolean;
}>();
</script>

<template>
    <Head :title="page.title" />
    <PageHeader :title="page.title" :preview="preview" />
    <div class="mx-auto w-full max-w-6xl px-5 pb-16">
        <p class="max-w-3xl leading-8 whitespace-pre-line">{{ page.body }}</p>
    </div>
</template>
