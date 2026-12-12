<script setup lang="ts">
import ImpersonationBanner from '@/components/ImpersonationBanner.vue';
import { Link } from '@inertiajs/vue3';
import BrandLogo from '@/components/BrandLogo.vue';
import LanguageSwitcher from '@/components/LanguageSwitcher.vue';
import ThemeToggle from '@/components/ThemeToggle.vue';
import { home } from '@/routes';

defineProps<{
    title?: string;
    description?: string;
}>();
</script>

<template>
    <div
        class="relative flex min-h-svh flex-col items-center justify-center gap-6 bg-background p-6 md:p-10"
    >
        <ImpersonationBanner />
        <div class="absolute end-4 top-4 flex items-center gap-1">
            <LanguageSwitcher />
            <ThemeToggle />
        </div>
        <div class="w-full max-w-sm">
            <div class="flex flex-col gap-8">
                <div class="flex flex-col items-center gap-4">
                    <Link
                        :href="home()"
                        class="flex flex-col items-center gap-2 font-medium"
                    >
                        <BrandLogo class="size-28" />
                    </Link>
                    <div class="space-y-2 text-center">
                        <h1 class="text-xl font-medium">
                            {{ title ? $t(title) : '' }}
                        </h1>
                        <p class="text-center text-sm text-muted-foreground">
                            {{ description ? $t(description) : '' }}
                        </p>
                    </div>
                </div>
                <slot />
            </div>
        </div>
    </div>
</template>
