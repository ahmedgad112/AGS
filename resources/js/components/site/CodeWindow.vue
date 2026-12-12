<script setup lang="ts">
import { onMounted, onUnmounted, ref } from 'vue';

const lines = [
    'const studio = new AGSync();',
    'const idea = await studio.listen(client);',
    'const product = studio',
    '    .design(idea)',
    '    .develop()',
    '    .test();',
    'await product.ship();',
];

const visible = ref(lines.length);
let timer: ReturnType<typeof setInterval> | undefined;

onMounted(() => {
    if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
        return;
    }

    visible.value = 0;
    timer = setInterval(() => {
        visible.value =
            visible.value > lines.length + 3 ? 0 : visible.value + 1;
    }, 600);
});

onUnmounted(() => clearInterval(timer));
</script>

<template>
    <div
        dir="ltr"
        aria-hidden="true"
        class="w-full overflow-hidden rounded-xl border bg-card text-start"
    >
        <div class="flex gap-1.5 border-b p-3">
            <span
                v-for="dot in 3"
                :key="dot"
                class="size-2.5 rounded-full bg-muted-foreground/40"
            />
        </div>
        <pre class="overflow-x-auto p-5 font-mono text-sm leading-7"><code><span
            v-for="(line, index) in lines"
            :key="index"
            class="block whitespace-pre transition-opacity duration-500"
            :class="index < visible ? 'opacity-100' : 'opacity-0'"
        >{{ line }}</span></code></pre>
    </div>
</template>
