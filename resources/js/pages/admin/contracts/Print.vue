<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import PrintSheet from '@/components/PrintSheet.vue';
import type { Issuer, Recipient } from '@/components/PrintSheet.vue';
import { show } from '@/routes/admin/contracts';

defineProps<{
    contract: {
        id: number;
        code: string;
        title: string;
        body: string;
        issued_on: string;
        status: string;
        accepted_name: string | null;
        accepted_on: string | null;
    };
    client: Recipient;
    issuer: Issuer;
    back?: string;
    readonly?: boolean;
}>();
</script>

<template>
    <Head :title="contract.code" />

    <PrintSheet
        :readonly="readonly"
        :issuer="issuer"
        :client="client"
        heading="contracts.print_heading"
        default-language="ar"
        :code="contract.code"
        :back="back ?? show.url(contract.id)"
        :stamp="
            contract.status === 'cancelled'
                ? 'documents.statuses.cancelled'
                : null
        "
    >
        <template #dates="{ tr, date }">
            <p class="text-sm">
                {{ tr('documents.issued_on') }}:
                {{ date(contract.issued_on) }}
            </p>
        </template>

        <template #default="{ tr, date }">
            <h1 class="text-lg font-bold">{{ contract.title }}</h1>
            <div class="contract-doc" dir="rtl" v-html="contract.body" />

            <!-- Two places to sign on paper. -->
            <div
                class="grid break-inside-avoid grid-cols-2 gap-10 pt-6 text-sm"
            >
                <div
                    v-for="side in ['company', 'client']"
                    :key="side"
                    class="space-y-10"
                >
                    <p class="font-bold">{{ tr(`contracts.sides.${side}`) }}</p>
                    <p class="border-t border-black pt-1">
                        {{ tr('contracts.signature') }}
                    </p>
                </div>
            </div>
            <p v-if="contract.accepted_on" class="text-sm text-neutral-600">
                {{ tr('contracts.accepted') }}: {{ contract.accepted_name }} —
                {{ date(contract.accepted_on) }}
            </p>
        </template>
    </PrintSheet>
</template>
