<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { ref } from 'vue';
import ConfirmDialog from '@/components/ConfirmDialog.vue';
import { Button } from '@/components/ui/button';

/** A step that cannot be taken back, so it asks first. */
const props = defineProps<{
    url: string;
    label: string;
    description: string;
    method?: 'put' | 'post';
}>();

const open = ref(false);
const run = () =>
    router[props.method ?? 'put'](props.url, {}, { preserveScroll: true });
</script>

<template>
    <Button type="button" size="sm" @click="open = true">{{ label }}</Button>
    <ConfirmDialog
        v-model:open="open"
        :title="label"
        :description="description"
        @confirm="run"
    />
</template>
