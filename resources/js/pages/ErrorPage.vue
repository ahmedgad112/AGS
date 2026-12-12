<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { Button } from '@/components/ui/button';
import { home } from '@/routes';

defineProps<{ status: number }>();
</script>

<template>
    <Head :title="$t(`errors.${status}.title`)" />

    <main
        class="flex min-h-svh flex-col items-center justify-center gap-3 p-6 text-center"
    >
        <p class="text-6xl font-semibold tracking-tight">{{ status }}</p>
        <h1 class="text-xl font-medium">{{ $t(`errors.${status}.title`) }}</h1>
        <p class="text-muted-foreground">{{ $t(`errors.${status}.text`) }}</p>
        <Button as-child class="mt-4">
            <Link :href="home()">{{ $t('errors.back_home') }}</Link>
        </Button>
    </main>
</template>
