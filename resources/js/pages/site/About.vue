<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import PageHeader from '@/components/site/PageHeader.vue';
import Section from '@/components/site/Section.vue';
import type { SectionContent } from '@/types';

defineProps<{
    sections: SectionContent[];
    achievements: { value: string; label: string }[];
    team: { name: string; position: string | null; image: string | null }[];
}>();
</script>

<template>
    <Head :title="$t('site.about')" />
    <PageHeader :title="$t('site.about')" />

    <Section
        v-for="section in sections"
        :key="section.key"
        :title="section.title"
    >
        <p
            v-if="section.body"
            class="max-w-3xl whitespace-pre-line text-muted-foreground"
        >
            {{ section.body }}
        </p>
        <ul v-if="section.items.length" class="mt-4 grid gap-3 sm:grid-cols-2">
            <li
                v-for="item in section.items"
                :key="item"
                class="rounded-lg border p-4"
            >
                {{ item }}
            </li>
        </ul>
    </Section>

    <Section v-if="achievements.length" :title="$t('site.achievements')" muted>
        <dl class="grid grid-cols-2 gap-6 md:grid-cols-4">
            <div v-for="item in achievements" :key="item.label">
                <dd class="text-4xl font-semibold">
                    <bdi>{{ item.value }}</bdi>
                </dd>
                <dt class="text-muted-foreground">{{ item.label }}</dt>
            </div>
        </dl>
    </Section>

    <Section v-if="team.length" :title="$t('site.team')">
        <ul class="grid gap-6 sm:grid-cols-3 lg:grid-cols-4">
            <li
                v-for="member in team"
                :key="member.name"
                class="space-y-2 text-center"
            >
                <div
                    class="mx-auto size-32 overflow-hidden rounded-full bg-muted"
                >
                    <img
                        v-if="member.image"
                        :src="member.image"
                        :alt="member.name"
                        loading="lazy"
                        class="size-full object-cover"
                    />
                </div>
                <p class="font-medium">{{ member.name }}</p>
                <p class="text-sm text-muted-foreground">
                    {{ member.position }}
                </p>
            </li>
        </ul>
    </Section>
</template>
