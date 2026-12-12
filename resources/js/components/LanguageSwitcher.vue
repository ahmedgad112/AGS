<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { Languages } from '@lucide/vue';
import { useI18n } from 'vue-i18n';
import { Button } from '@/components/ui/button';
import { update } from '@/routes/preferences';

const { locale, t } = useI18n();

const toggle = () =>
    router.patch(
        update.url(),
        { locale: locale.value === 'ar' ? 'en' : 'ar' },
        { preserveScroll: true },
    );
</script>

<template>
    <Button
        variant="ghost"
        size="sm"
        :aria-label="t('common.language')"
        data-test="language-switcher"
        @click="toggle"
    >
        <Languages class="size-4" />
        {{ locale === 'ar' ? 'English' : 'العربية' }}
    </Button>
</template>
