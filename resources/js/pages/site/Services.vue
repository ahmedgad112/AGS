<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import PageHeader from '@/components/site/PageHeader.vue';
import ServiceGrid from '@/components/site/ServiceGrid.vue';
import type { ServiceCard } from '@/types';

defineProps<{ services: ServiceCard[] }>();
</script>

<template>
    <Head :title="$t('site.services')" />
    <PageHeader :title="$t('site.services')" />
    <div class="mx-auto w-full max-w-6xl px-5 pb-16">
        <ServiceGrid :services="services" />
    </div>
</template>
