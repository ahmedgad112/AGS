<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { Badge } from '@/components/ui/badge';
import type { ProjectCard } from '@/types';

defineProps<{ projects: ProjectCard[] }>();
</script>

<template>
    <ul class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
        <li v-for="project in projects" :key="project.url">
            <Link
                :href="project.url"
                class="group block h-full overflow-hidden rounded-xl border bg-card"
            >
                <div class="aspect-video overflow-hidden bg-muted">
                    <img
                        v-if="project.image"
                        :src="project.image"
                        :alt="project.title"
                        loading="lazy"
                        class="size-full object-cover transition duration-500 group-hover:scale-105"
                    />
                </div>
                <div class="space-y-2 p-5">
                    <p
                        v-if="project.category"
                        class="text-xs text-muted-foreground"
                    >
                        {{ project.category }}
                    </p>
                    <h3 class="font-medium">{{ project.title }}</h3>
                    <p
                        v-if="project.summary"
                        class="text-sm text-muted-foreground"
                    >
                        {{ project.summary }}
                    </p>
                    <div class="flex flex-wrap gap-1">
                        <Badge
                            v-for="name in project.technologies"
                            :key="name"
                            variant="secondary"
                            >{{ name }}</Badge
                        >
                    </div>
                </div>
            </Link>
        </li>
    </ul>
</template>
