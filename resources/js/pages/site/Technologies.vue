<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import PageHeader from '@/components/site/PageHeader.vue';

defineProps<{ technologies: { name: string; image: string | null }[] }>();
</script>

<template>
    <Head :title="$t('site.technologies')" />
    <PageHeader :title="$t('site.technologies')" />
    <ul
        class="mx-auto grid w-full max-w-6xl grid-cols-2 gap-4 px-5 pb-16 sm:grid-cols-3 lg:grid-cols-5"
    >
        <li
            v-for="item in technologies"
            :key="item.name"
            class="flex flex-col items-center gap-3 rounded-xl border p-6"
        >
            <img
                v-if="item.image"
                :src="item.image"
                alt=""
                loading="lazy"
                class="size-10 object-contain"
            />
            <bdi class="font-medium">{{ item.name }}</bdi>
        </li>
    </ul>
</template>
