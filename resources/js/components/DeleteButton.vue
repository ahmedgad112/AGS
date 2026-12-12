<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { Trash2 } from '@lucide/vue';
import { ref } from 'vue';
import ConfirmDialog from '@/components/ConfirmDialog.vue';
import { Button } from '@/components/ui/button';

/** A delete control that always asks first. */
defineProps<{ url: string; name?: string }>();

const confirming = ref(false);
</script>

<template>
    <Button
        type="button"
        variant="ghost"
        size="icon"
        class="shrink-0"
        :aria-label="$t('common.delete')"
        @click="confirming = true"
    >
        <Trash2 class="size-4" />
    </Button>
    <ConfirmDialog
        v-model:open="confirming"
        :title="$t('common.delete_title')"
        :description="$t('common.delete_description', { name: name ?? '' })"
        @confirm="router.delete(url, { preserveScroll: true })"
    />
</template>
