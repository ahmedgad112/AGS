<script setup lang="ts">
import { router, usePage } from '@inertiajs/vue3';
import { Moon, Sun } from '@lucide/vue';
import { Button } from '@/components/ui/button';
import { useAppearance } from '@/composables/useAppearance';
import { update } from '@/routes/preferences';

const page = usePage();
const { resolvedAppearance, updateAppearance } = useAppearance();

const toggle = () => {
    const theme = document.documentElement.classList.contains('dark')
        ? 'light'
        : 'dark';

    updateAppearance(theme);

    if (page.props.auth.user) {
        router.patch(update.url(), { theme }, { preserveScroll: true });
    }
};
</script>

<template>
    <Button
        variant="ghost"
        size="icon"
        :aria-label="$t('common.toggle_theme')"
        @click="toggle"
    >
        <Sun v-if="resolvedAppearance === 'dark'" class="size-4" />
        <Moon v-else class="size-4" />
    </Button>
</template>
