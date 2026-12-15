<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { LogIn } from '@lucide/vue';
import { Button } from '@/components/ui/button';
import { impersonate } from '@/routes/admin/users';

/** Sign in as this account. Without an account the button says what is missing. */
defineProps<{ userId: number | null }>();
</script>

<template>
    <Button
        type="button"
        variant="secondary"
        size="sm"
        :disabled="userId === null"
        :title="userId === null ? $t('impersonation.no_account') : undefined"
        @click="userId !== null && router.post(impersonate.url(userId))"
    >
        <LogIn class="size-4" />{{ $t('impersonation.start') }}
    </Button>
</template>
