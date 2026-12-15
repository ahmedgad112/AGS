<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { ref } from 'vue';
import InvoiceCanvas from '@/components/InvoiceCanvas.vue';
import { STYLES } from '@/lib/paperStyles';
import type { PaperStyle } from '@/lib/paperStyles';
import type { Design, Payment } from '@/components/InvoiceCanvas.vue';
import { Button } from '@/components/ui/button';
import { show } from '@/routes/admin/invoices';
import { edit } from '@/routes/admin/invoices/design';
import { useCan } from '@/composables/useCan';

/** The invoice as it was designed. A client only reads it. */
const props = defineProps<{
    invoice: { id: number; code: string; currency: string };
    design: Design;
    values: Record<string, string>;
    payments: Payment[];
    issuer: { logo: string };
    back?: string;
    readonly?: boolean;
}>();

const can = useCan();
// Starts as saved; staff may try another before printing.
const style = ref<PaperStyle>(props.design.style ?? 'colorful');
const print = () => window.print();
</script>

<template>
    <Head :title="invoice.code" />

    <div class="min-h-svh bg-neutral-200 p-4 print:bg-white print:p-0">
        <div
            class="mx-auto mb-4 flex max-w-[794px] flex-wrap items-center justify-center gap-3 text-sm text-black print:hidden"
        >
            <template v-if="!readonly">
                <label class="flex items-center gap-2">
                    {{ $t('invoices.print.template') }}
                    <select
                        v-model="style"
                        class="h-9 rounded-md border bg-white px-3"
                    >
                        <option v-for="key in STYLES" :key="key" :value="key">
                            {{ $t(`invoices.print.templates.${key}`) }}
                        </option>
                    </select>
                </label>
                <Button class="bg-black text-white" @click="print">
                    {{ $t('invoices.print.button') }}
                </Button>
                <Button
                    v-if="can('invoices.manage')"
                    variant="outline"
                    class="bg-white text-black"
                    as-child
                >
                    <Link :href="edit(invoice.id)">
                        {{ $t('designer.title') }}
                    </Link>
                </Button>
            </template>
            <Link :href="back ?? show(invoice.id)" class="underline">
                {{ $t('invoices.print.back') }}
            </Link>
        </div>

        <!-- Printing a client's view gives an empty page. -->
        <div :class="readonly && 'print:hidden'">
            <InvoiceCanvas
                :design="design"
                :look="readonly ? undefined : style"
                :values="values"
                :payments="payments"
                :logo="issuer.logo"
                :currency="invoice.currency"
            />
        </div>
    </div>
</template>
