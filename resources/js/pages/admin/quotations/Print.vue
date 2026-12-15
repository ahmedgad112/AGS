<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import PrintSheet from '@/components/PrintSheet.vue';
import type { Issuer, Recipient } from '@/components/PrintSheet.vue';
import { show } from '@/routes/admin/quotations';

defineProps<{
    quotation: {
        id: number;
        code: string;
        title: string;
        total: string;
        currency: string;
        issued_on: string;
        valid_until: string | null;
        status: string;
        notes: string | null;
    };
    items: {
        id: number;
        description: string;
        quantity: string;
        unit_price: string;
        total: string;
    }[];
    client: Recipient;
    issuer: Issuer;
    back?: string;
    readonly?: boolean;
}>();
</script>

<template>
    <Head :title="quotation.code" />

    <PrintSheet
        :readonly="readonly"
        :issuer="issuer"
        :client="client"
        heading="quotations.print_heading"
        :code="quotation.code"
        :back="back ?? show.url(quotation.id)"
        :stamp="
            quotation.status === 'cancelled'
                ? 'documents.statuses.cancelled'
                : null
        "
    >
        <template #dates="{ tr, date }">
            <p class="text-sm">
                {{ tr('documents.issued_on') }}:
                {{ date(quotation.issued_on) }}
            </p>
            <p v-if="quotation.valid_until" class="text-sm">
                {{ tr('quotations.fields.valid_until') }}:
                {{ date(quotation.valid_until) }}
            </p>
        </template>

        <template #default="{ tr, number }">
            <h1 class="text-lg font-bold">{{ quotation.title }}</h1>
            <table class="w-full">
                <thead>
                    <tr class="border-b-2 border-violet-600">
                        <th class="py-2 text-start">
                            {{ tr('quotations.fields.description') }}
                        </th>
                        <th class="py-2 text-end">
                            {{ tr('quotations.fields.quantity') }}
                        </th>
                        <th class="py-2 text-end">
                            {{ tr('quotations.fields.unit_price') }}
                        </th>
                        <th class="py-2 text-end">
                            {{ tr('invoices.total') }}
                        </th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="item in items" :key="item.id" class="border-b">
                        <td class="py-2">{{ item.description }}</td>
                        <td class="py-2 text-end tabular-nums">
                            {{ number(item.quantity) }}
                        </td>
                        <td class="py-2 text-end tabular-nums">
                            {{ number(item.unit_price) }}
                        </td>
                        <td class="py-2 text-end tabular-nums">
                            {{ number(item.total) }}
                        </td>
                    </tr>
                </tbody>
            </table>

            <p class="flex justify-between gap-6 rounded-lg bg-indigo-100 p-4">
                <span>{{ tr('invoices.total') }}</span>
                <span class="font-bold tabular-nums">
                    {{ number(quotation.total) }}
                    <bdi>{{ quotation.currency }}</bdi>
                </span>
            </p>

            <p v-if="quotation.notes" class="text-sm whitespace-pre-line">
                {{ quotation.notes }}
            </p>
        </template>
    </PrintSheet>
</template>
