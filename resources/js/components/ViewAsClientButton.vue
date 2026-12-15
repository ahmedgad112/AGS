<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { LogIn } from '@lucide/vue';
import { Button } from '@/components/ui/button';
import { preview } from '@/routes/admin/clients';

/** Open the portal as this client sees it. Works with or without an account. */
defineProps<{ clientId: number }>();
</script>

<template>
    <Button
        type="button"
        variant="secondary"
        size="sm"
        @click="router.post(preview.url(clientId))"
    >
        <LogIn class="size-4" />{{ $t('impersonation.start') }}
    </Button>
</template>
