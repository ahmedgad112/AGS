<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { Check, ExternalLink } from '@lucide/vue';
import PageHeader from '@/components/site/PageHeader.vue';
import Section from '@/components/site/Section.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { useFormat } from '@/composables/useFormat';
import type { ProjectCard } from '@/types';

defineProps<{
    project: ProjectCard & {
        description: string | null;
        objectives: string | null;
        challenges: string | null;
        solutions: string | null;
        features: string[];
        images: string[];
        completed_on: string | null;
        live_url: string | null;
        github_url: string | null;
        client_name: string | null;
        testimonial: string | null;
    };
    preview: boolean;
}>();

const { date } = useFormat();
const parts = ['objectives', 'challenges', 'solutions'] as const;
</script>

<template>
    <Head :title="project.title" />
    <PageHeader
        :title="project.title"
        :text="project.summary"
        :preview="preview"
    />

    <div class="mx-auto w-full max-w-6xl space-y-8 px-5">
        <img
            v-if="project.image"
            :src="project.image"
            :alt="project.title"
            class="max-h-[32rem] w-full rounded-xl object-cover"
        />

        <dl class="flex flex-wrap gap-8 text-sm">
            <div v-if="project.client_name">
                <dt class="text-muted-foreground">{{ $t('site.client') }}</dt>
                <dd>{{ project.client_name }}</dd>
            </div>
            <div v-if="project.completed_on">
                <dt class="text-muted-foreground">
                    {{ $t('site.completed') }}
                </dt>
                <dd>{{ date(project.completed_on) }}</dd>
            </div>
            <div v-if="project.technologies.length">
                <dt class="text-muted-foreground">
                    {{ $t('site.technologies') }}
                </dt>
                <dd class="mt-1 flex flex-wrap gap-1">
                    <Badge
                        v-for="name in project.technologies"
                        :key="name"
                        variant="secondary"
                        >{{ name }}</Badge
                    >
                </dd>
            </div>
        </dl>

        <p v-if="project.description" class="max-w-3xl whitespace-pre-line">
            {{ project.description }}
        </p>

        <div class="flex flex-wrap gap-3">
            <Button v-if="project.live_url" as-child
                ><a
                    :href="project.live_url"
                    target="_blank"
                    rel="noopener noreferrer"
                    ><ExternalLink class="size-4" />{{ $t('site.live') }}</a
                ></Button
            >
            <Button v-if="project.github_url" variant="outline" as-child
                ><a
                    :href="project.github_url"
                    target="_blank"
                    rel="noopener noreferrer"
                    >{{ $t('site.source') }}</a
                ></Button
            >
        </div>
    </div>

    <template v-for="part in parts" :key="part">
        <Section v-if="project[part]" :title="$t(`site.${part}`)">
            <p class="max-w-3xl whitespace-pre-line text-muted-foreground">
                {{ project[part] }}
            </p>
        </Section>
    </template>

    <Section v-if="project.features.length" :title="$t('site.features')">
        <ul class="grid gap-3 sm:grid-cols-2">
            <li
                v-for="feature in project.features"
                :key="feature"
                class="flex items-start gap-2"
            >
                <Check class="mt-1 size-4 shrink-0" />{{ feature }}
            </li>
        </ul>
    </Section>

    <Section v-if="project.images.length" :title="$t('site.gallery')">
        <ul class="grid gap-4 sm:grid-cols-2">
            <li v-for="image in project.images" :key="image">
                <img
                    :src="image"
                    alt=""
                    loading="lazy"
                    class="w-full rounded-xl border"
                />
            </li>
        </ul>
    </Section>

    <Section v-if="project.testimonial" muted>
        <blockquote class="max-w-3xl text-xl whitespace-pre-line">
            {{ project.testimonial }}
        </blockquote>
    </Section>
</template>
