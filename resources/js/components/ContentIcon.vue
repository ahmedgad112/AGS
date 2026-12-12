<script setup lang="ts">
import {
    Brain,
    ChartColumn,
    Cloud,
    Code,
    Database,
    Globe,
    Headset,
    Layers,
    Monitor,
    PenTool,
    Plug,
    Rocket,
    Server,
    Settings,
    Shield,
    ShoppingCart,
    Smartphone,
    Users,
    Workflow,
    Wrench,
} from '@lucide/vue';

defineProps<{ name: string | null }>();

// Kept in step with App\Content\ContentTypes::ICONS.
const icons = {
    globe: Globe,
    smartphone: Smartphone,
    code: Code,
    layers: Layers,
    users: Users,
    'shopping-cart': ShoppingCart,
    plug: Plug,
    database: Database,
    'pen-tool': PenTool,
    cloud: Cloud,
    server: Server,
    wrench: Wrench,
    workflow: Workflow,
    brain: Brain,
    shield: Shield,
    chart: ChartColumn,
    rocket: Rocket,
    settings: Settings,
    monitor: Monitor,
    headset: Headset,
} as const;
</script>

<template>
    <component :is="icons[name as keyof typeof icons] ?? Code" />
</template>
