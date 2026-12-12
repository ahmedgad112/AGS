<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import ContentIcon from '@/components/ContentIcon.vue';
import type { ServiceCard } from '@/types';

defineProps<{ services: ServiceCard[] }>();
</script>

<template>
    <ul class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
        <li v-for="service in services" :key="service.id">
            <Link
                :href="service.url"
                class="flex h-full flex-col gap-3 rounded-xl border bg-card p-6 transition hover:-translate-y-0.5 hover:border-foreground"
            >
                <img
                    v-if="service.image"
                    :src="service.image"
                    alt=""
                    loading="lazy"
                    class="aspect-video w-full rounded-lg object-cover"
                />
                <ContentIcon :name="service.icon" class="size-6" />
                <h3 class="font-medium">{{ service.name }}</h3>
                <p v-if="service.summary" class="text-sm text-muted-foreground">
                    {{ service.summary }}
                </p>
            </Link>
        </li>
    </ul>
</template>
