<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

const page = usePage();
const company = computed(() => page.props.company);

// The bundled logo has an opaque square background around its circle.
const isBundled = computed(() => company.value.logo.startsWith('/image/'));
</script>

<template>
    <img
        :src="company.logo"
        :alt="company.name"
        class="aspect-square object-contain"
        :class="{ '[clip-path:ellipse(48.8%_47.4%_at_50%_50%)]': isBundled }"
    />
</template>
