<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { useFormat } from '@/composables/useFormat';
import { index } from '@/routes/admin/expenses';

defineProps<{
    projectId: number;
    currency: string;
    profit: {
        value: string;
        share: string;
        expenses: string;
        profit: string;
    };
}>();

const { number } = useFormat();
</script>

<template>
    <section class="space-y-3 rounded-lg border p-5">
        <div class="flex items-center justify-between gap-3">
            <h2 class="font-medium">{{ $t('expenses.profit') }}</h2>
            <Link
                :href="index({ query: { project: projectId } })"
                class="text-sm underline"
            >
                {{ $t('expenses.title') }}
            </Link>
        </div>
        <dl class="grid gap-3 sm:grid-cols-4">
            <div
                v-for="[label, value] in [
                    ['value', profit.value],
                    ['share', profit.share],
                    ['spent', profit.expenses],
                    ['net', profit.profit],
                ]"
                :key="label"
            >
                <dt class="text-sm text-muted-foreground">
                    {{ $t(`expenses.${label}`) }}
                </dt>
                <dd
                    class="font-semibold tabular-nums"
                    :class="
                        label === 'net' &&
                        (Number(value) < 0
                            ? 'text-destructive'
                            : 'text-emerald-600')
                    "
                >
                    <bdi>{{ number(Number(value)) }}</bdi> {{ currency }}
                </dd>
            </div>
        </dl>
    </section>
</template>
