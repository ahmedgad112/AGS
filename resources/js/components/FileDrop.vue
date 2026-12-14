<script setup lang="ts">
import { FileCheck, UploadCloud, X } from '@lucide/vue';
import { ref, watch } from 'vue';
import { Button } from '@/components/ui/button';

/**
 * A file chosen by dragging it here or by browsing. The file rules live on the server;
 * `accept` only narrows what the browse window offers.
 */
const model = defineModel<File | null>({ required: true });

defineProps<{
    id: string;
    accept: string;
    hint?: string;
    required?: boolean;
    disabled?: boolean;
}>();

const input = ref<HTMLInputElement>();
const over = ref(false);

const take = (files: FileList | null | undefined) => {
    if (files?.[0]) {
        model.value = files[0];
    }
};

// A form that resets itself must empty the input too, or the same file cannot be chosen again.
watch(model, (file) => {
    if (!file && input.value) {
        input.value.value = '';
    }
});
</script>

<template>
    <div
        class="relative flex flex-col items-center gap-2 rounded-lg border-2 border-dashed p-6 text-center transition-colors focus-within:border-ring"
        :class="[
            over ? 'border-primary bg-primary/10' : 'border-border',
            disabled && 'pointer-events-none opacity-60',
        ]"
        @dragenter.prevent="over = true"
        @dragover.prevent="over = true"
        @dragleave.self="over = false"
        @drop.prevent="
            over = false;
            take($event.dataTransfer?.files);
        "
    >
        <!-- Covers the whole box, so a click anywhere browses and a keyboard reaches it. -->
        <input
            :id="id"
            ref="input"
            type="file"
            class="absolute inset-0 cursor-pointer opacity-0"
            :accept="accept"
            :required="required && !model"
            :disabled="disabled"
            @change="take(($event.target as HTMLInputElement).files)"
        />

        <template v-if="model">
            <FileCheck class="pointer-events-none size-7 text-emerald-600" />
            <p class="pointer-events-none max-w-full truncate text-sm">
                <bdi>{{ model.name }}</bdi>
            </p>
            <Button
                type="button"
                variant="outline"
                size="sm"
                class="relative"
                @click="model = null"
            >
                <X class="size-4" />{{ $t('common.delete') }}
            </Button>
        </template>
        <template v-else>
            <UploadCloud
                class="pointer-events-none size-7 text-muted-foreground"
            />
            <p class="pointer-events-none text-sm text-muted-foreground">
                {{ $t('form.drop_file') }}
            </p>
            <Button
                type="button"
                variant="secondary"
                size="sm"
                class="pointer-events-none"
                tabindex="-1"
            >
                {{ $t('form.browse') }}
            </Button>
        </template>
        <p
            v-if="hint"
            class="pointer-events-none text-xs text-muted-foreground"
        >
            {{ hint }}
        </p>
    </div>
</template>
