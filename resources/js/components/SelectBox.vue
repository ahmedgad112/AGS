<script setup lang="ts">
/** A native select styled like the other inputs. */
const model = defineModel<string | number | null>({ required: true });

defineProps<{
    options: { value: string | number; label: string }[];
    placeholder?: string;
}>();
</script>

<template>
    <select
        v-model="model"
        class="h-9 rounded-md border bg-background px-3 text-sm"
    >
        <option v-if="placeholder !== undefined" value="">
            {{ placeholder }}
        </option>
        <option
            v-for="option in options"
            :key="option.value"
            :value="option.value"
        >
            {{ option.label }}
        </option>
    </select>
</template>
