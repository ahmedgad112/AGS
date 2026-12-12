<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import { useDebounceFn } from '@vueuse/core';
import { ref } from 'vue';
import DataPagination from '@/components/DataPagination.vue';
import EmptyState from '@/components/EmptyState.vue';
import PageHeader from '@/components/site/PageHeader.vue';
import ProjectGrid from '@/components/site/ProjectGrid.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { index } from '@/routes/site/portfolio';
import type { Paginated, ProjectCard } from '@/types';

const props = defineProps<{
    projects: Paginated<ProjectCard>;
    filters: { search: string; category: string };
    categories: { slug: string; name: string }[];
}>();

const search = ref(props.filters.search);

const apply = (category: string) =>
    router.get(
        index.url(),
        {
            ...(search.value ? { search: search.value } : {}),
            ...(category ? { category } : {}),
        },
        { preserveState: true, preserveScroll: true, replace: true },
    );

const searchSoon = useDebounceFn(() => apply(props.filters.category), 300);
</script>

<template>
    <Head :title="$t('site.portfolio')" />
    <PageHeader :title="$t('site.portfolio')" />

    <div class="mx-auto w-full max-w-6xl space-y-6 px-5 pb-16">
        <div class="flex flex-wrap items-center gap-2">
            <Button
                size="sm"
                :variant="filters.category ? 'outline' : 'default'"
                @click="apply('')"
                >{{ $t('site.all_categories') }}</Button
            >
            <Button
                v-for="item in categories"
                :key="item.slug"
                size="sm"
                :variant="
                    filters.category === item.slug ? 'default' : 'outline'
                "
                @click="apply(item.slug)"
            >
                {{ item.name }}
            </Button>
            <Input
                v-model="search"
                type="search"
                class="ms-auto max-w-xs"
                :placeholder="$t('site.search_projects')"
                :aria-label="$t('site.search_projects')"
                @update:model-value="searchSoon"
            />
        </div>

        <ProjectGrid v-if="projects.data.length" :projects="projects.data" />
        <EmptyState v-else :title="$t('site.no_projects')" />
        <DataPagination :page="projects" />
    </div>
</template>
