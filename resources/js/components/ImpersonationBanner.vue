<script setup lang="ts">
import { router, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import { Button } from '@/components/ui/button';
import { leave } from '@/routes/impersonation';
import { leave as leavePortal } from '@/routes/portal';

/** Always visible while signed in as someone else, with the way back. */
const page = usePage();
const name = computed(() => page.props.impersonating as string | null);
const client = computed(() => page.props.previewing as string | null);
</script>

<template>
    <div
        v-if="client"
        class="sticky top-0 z-40 flex flex-wrap items-center justify-center gap-3 bg-sky-400 px-4 py-2 text-sm font-medium text-black"
        role="status"
    >
        <span>{{ $t('impersonation.preview_banner', { name: client }) }}</span>
        <Button
            size="sm"
            variant="secondary"
            @click="router.post(leavePortal.url())"
        >
            {{ $t('impersonation.leave') }}
        </Button>
    </div>
    <div
        v-if="name"
        class="sticky top-0 z-40 flex flex-wrap items-center justify-center gap-3 bg-amber-400 px-4 py-2 text-sm font-medium text-black"
        role="status"
    >
        <span>{{ $t('impersonation.banner', { name }) }}</span>
        <Button size="sm" variant="secondary" @click="router.post(leave.url())">
            {{ $t('impersonation.leave') }}
        </Button>
    </div>
</template>
