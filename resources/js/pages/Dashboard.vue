<script setup lang="ts">
import { Head, usePage } from '@inertiajs/vue3';
import EmptyState from '@/components/EmptyState.vue';
import { dashboard } from '@/routes';

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'nav.dashboard', href: dashboard() }],
    },
});

const page = usePage();
</script>

<template>
    <Head :title="$t('dashboard.title')" />

    <div class="flex flex-col gap-4 p-4 md:p-6">
        <EmptyState
            :title="
                $t('dashboard.welcome', { name: page.props.auth.user.name })
            "
            :hint="$t('dashboard.client_message')"
        />
    </div>
</template>
