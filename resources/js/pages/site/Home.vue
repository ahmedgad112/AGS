<script setup lang="ts">
import { Head, Link, usePage } from '@inertiajs/vue3';
import { ChevronDown } from '@lucide/vue';
import CodeWindow from '@/components/site/CodeWindow.vue';
import ProjectGrid from '@/components/site/ProjectGrid.vue';
import Section from '@/components/site/Section.vue';
import ServiceGrid from '@/components/site/ServiceGrid.vue';
import { Button } from '@/components/ui/button';
import { request } from '@/routes/site';
import { index as portfolio } from '@/routes/site/portfolio';
import { index as servicesPage } from '@/routes/site/services';
import type { ProjectCard, SectionContent, ServiceCard } from '@/types';

defineProps<{
    sections: Partial<
        Record<'hero' | 'intro' | 'process' | 'cta', SectionContent>
    >;
    services: ServiceCard[];
    projects: ProjectCard[];
    achievements: { value: string; label: string }[];
    technologies: { name: string; image: string | null }[];
    testimonials: { quote: string; author: string; title: string | null }[];
    faqs: { question: string; answer: string | null }[];
}>();

const page = usePage();
</script>

<template>
    <Head :title="$t('site.home')" />

    <section
        class="mx-auto grid w-full max-w-6xl items-center gap-10 px-5 py-16 md:py-24 lg:grid-cols-2"
    >
        <div class="space-y-6">
            <h1
                class="text-4xl leading-tight font-semibold tracking-tight md:text-6xl"
            >
                {{ sections.hero?.title ?? page.props.company.name }}
            </h1>
            <p
                v-if="sections.hero?.body"
                class="max-w-xl text-lg text-muted-foreground"
            >
                {{ sections.hero.body }}
            </p>
            <div class="flex flex-wrap gap-3">
                <Button size="lg" as-child
                    ><Link :href="request()">{{
                        $t('site.request')
                    }}</Link></Button
                >
                <Button size="lg" variant="outline" as-child
                    ><Link :href="portfolio()">{{
                        $t('site.view_work')
                    }}</Link></Button
                >
            </div>
        </div>
        <CodeWindow />
    </section>

    <Section v-if="sections.intro" :title="sections.intro.title">
        <p class="max-w-3xl text-lg whitespace-pre-line text-muted-foreground">
            {{ sections.intro.body }}
        </p>
    </Section>

    <Section v-if="services.length" :title="$t('site.featured_services')" muted>
        <ServiceGrid :services="services" />
        <Button variant="outline" class="mt-8" as-child
            ><Link :href="servicesPage()">{{
                $t('site.all_services')
            }}</Link></Button
        >
    </Section>

    <Section v-if="projects.length" :title="$t('site.featured_projects')">
        <ProjectGrid :projects="projects" />
        <Button variant="outline" class="mt-8" as-child
            ><Link :href="portfolio()">{{
                $t('site.all_projects')
            }}</Link></Button
        >
    </Section>

    <Section v-if="achievements.length" :title="$t('site.achievements')">
        <dl class="grid grid-cols-2 gap-6 md:grid-cols-4">
            <div v-for="item in achievements" :key="item.label">
                <dd class="text-4xl font-semibold">
                    <bdi>{{ item.value }}</bdi>
                </dd>
                <dt class="text-muted-foreground">{{ item.label }}</dt>
            </div>
        </dl>
    </Section>

    <Section v-if="technologies.length" :title="$t('site.technologies')">
        <ul class="flex flex-wrap gap-3">
            <li
                v-for="item in technologies"
                :key="item.name"
                class="flex items-center gap-2 rounded-full border px-4 py-2 text-sm"
            >
                <img
                    v-if="item.image"
                    :src="item.image"
                    alt=""
                    loading="lazy"
                    class="size-4 object-contain"
                />
                <bdi>{{ item.name }}</bdi>
            </li>
        </ul>
    </Section>

    <Section
        v-if="sections.process?.items.length"
        :title="sections.process.title"
        muted
    >
        <ol class="grid gap-4 sm:grid-cols-2 lg:grid-cols-5">
            <li
                v-for="(step, index) in sections.process.items"
                :key="step"
                class="rounded-xl border bg-card p-5"
            >
                <span class="text-sm text-muted-foreground">{{
                    String(index + 1).padStart(2, '0')
                }}</span>
                <p class="mt-2 font-medium">{{ step }}</p>
            </li>
        </ol>
    </Section>

    <Section v-if="testimonials.length" :title="$t('site.testimonials')">
        <ul class="grid gap-4 md:grid-cols-3">
            <li
                v-for="item in testimonials"
                :key="item.author + item.quote"
                class="rounded-xl border p-6"
            >
                <blockquote class="whitespace-pre-line">
                    {{ item.quote }}
                </blockquote>
                <p class="mt-4 text-sm font-medium">{{ item.author }}</p>
                <p v-if="item.title" class="text-sm text-muted-foreground">
                    {{ item.title }}
                </p>
            </li>
        </ul>
    </Section>

    <Section v-if="faqs.length" :title="$t('site.faqs')">
        <div class="divide-y rounded-xl border">
            <details v-for="faq in faqs" :key="faq.question" class="group p-5">
                <summary
                    class="flex cursor-pointer list-none items-center justify-between gap-4 font-medium"
                >
                    {{ faq.question }}
                    <ChevronDown
                        class="size-4 shrink-0 transition group-open:rotate-180"
                    />
                </summary>
                <p class="mt-3 whitespace-pre-line text-muted-foreground">
                    {{ faq.answer }}
                </p>
            </details>
        </div>
    </Section>

    <Section v-if="sections.cta">
        <div
            class="rounded-2xl bg-primary px-6 py-14 text-center text-primary-foreground"
        >
            <h2 class="text-3xl font-semibold tracking-tight">
                {{ sections.cta.title }}
            </h2>
            <p
                v-if="sections.cta.body"
                class="mx-auto mt-3 max-w-xl opacity-80"
            >
                {{ sections.cta.body }}
            </p>
            <Button size="lg" variant="secondary" class="mt-6" as-child
                ><Link :href="request()">{{ $t('site.request') }}</Link></Button
            >
        </div>
    </Section>
</template>
