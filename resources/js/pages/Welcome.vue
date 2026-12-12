<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import BrandLogo from '@/components/BrandLogo.vue';
import LanguageSwitcher from '@/components/LanguageSwitcher.vue';
import ThemeToggle from '@/components/ThemeToggle.vue';
import { Button } from '@/components/ui/button';
import { dashboard, login } from '@/routes';
</script>

<template>
    <Head :title="$t('common.home')" />

    <div class="flex min-h-svh flex-col bg-background text-foreground">
        <header class="flex items-center justify-between gap-4 p-4 md:px-8">
            <div class="flex items-center gap-3">
                <BrandLogo class="size-10" />
                <span class="font-semibold">{{
                    $page.props.company.name
                }}</span>
            </div>
            <div class="flex items-center gap-1">
                <LanguageSwitcher />
                <ThemeToggle />
                <Button as-child size="sm">
                    <Link v-if="$page.props.auth.user" :href="dashboard()">{{
                        $t('nav.dashboard')
                    }}</Link>
                    <Link v-else :href="login()">{{ $t('auth.log_in') }}</Link>
                </Button>
            </div>
        </header>

        <main
            class="flex flex-1 flex-col items-center justify-center gap-6 px-6 pb-16 text-center"
        >
            <BrandLogo class="size-44" />
            <h1
                class="max-w-3xl text-4xl font-semibold tracking-tight md:text-6xl"
            >
                {{ $t('landing.headline') }}
            </h1>
            <p class="max-w-xl text-lg text-muted-foreground">
                {{ $t('landing.text') }}
            </p>
        </main>
    </div>
</template>
