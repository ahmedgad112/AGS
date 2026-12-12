<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { Check } from '@lucide/vue';
import PageHeader from '@/components/site/PageHeader.vue';
import Section from '@/components/site/Section.vue';
import { Button } from '@/components/ui/button';
import { request } from '@/routes/site';
import type { ServiceCard } from '@/types';

defineProps<{
    service: ServiceCard & { description: string | null; features: string[] };
    preview: boolean;
}>();
</script>

<template>
    <Head :title="service.name" />
    <PageHeader
        :title="service.name"
        :text="service.summary"
        :preview="preview"
    />

    <div class="mx-auto w-full max-w-6xl space-y-8 px-5">
        <img
            v-if="service.image"
            :src="service.image"
            alt=""
            class="max-h-96 w-full rounded-xl object-cover"
        />
        <p v-if="service.description" class="max-w-3xl whitespace-pre-line">
            {{ service.description }}
        </p>
    </div>

    <Section v-if="service.features.length" :title="$t('site.features')">
        <ul class="grid gap-3 sm:grid-cols-2">
            <li
                v-for="feature in service.features"
                :key="feature"
                class="flex items-start gap-2"
            >
                <Check class="mt-1 size-4 shrink-0" />{{ feature }}
            </li>
        </ul>
    </Section>

    <div class="mx-auto w-full max-w-6xl px-5 py-12">
        <Button size="lg" as-child
            ><Link :href="request()">{{ $t('site.request') }}</Link></Button
        >
    </div>
</template>
