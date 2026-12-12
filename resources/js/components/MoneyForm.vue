<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import SelectBox from '@/components/SelectBox.vue';
import FormField from '@/components/site/FormField.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { localDateTime } from '@/composables/useFormat';

/** Records money received or paid out: how much, when and how. */
const props = defineProps<{ url: string; remaining: string; submit: string }>();

const methods = [
    'cash',
    'bank_transfer',
    'vodafone_cash',
    'instapay',
    'other',
] as const;

const form = useForm({
    amount: '',
    paid_on: localDateTime().slice(0, 10),
    method: 'cash',
    note: '',
});

const save = () =>
    form.post(props.url, {
        preserveScroll: true,
        onSuccess: () => form.reset(),
    });
</script>

<template>
    <form class="grid gap-3 sm:grid-cols-2" @submit.prevent="save">
        <FormField
            id="amount"
            :label="$t('invoices.fields.amount')"
            :error="form.errors.amount"
        >
            <Input
                id="amount"
                v-model="form.amount"
                type="number"
                step="0.01"
                min="0.01"
                :max="remaining"
                required
            />
        </FormField>
        <FormField
            id="paid_on"
            :label="$t('invoices.fields.paid_on')"
            :error="form.errors.paid_on"
        >
            <Input id="paid_on" v-model="form.paid_on" type="date" required />
        </FormField>
        <FormField
            id="method"
            :label="$t('invoices.fields.method')"
            :error="form.errors.method"
        >
            <SelectBox
                id="method"
                v-model="form.method"
                :options="
                    methods.map((value) => ({
                        value,
                        label: $t(`invoices.methods.${value}`),
                    }))
                "
            />
        </FormField>
        <FormField
            id="note"
            :label="$t('invoices.fields.note')"
            :error="form.errors.note"
        >
            <Input id="note" v-model="form.note" />
        </FormField>
        <div class="sm:col-span-2">
            <Button type="submit" :disabled="form.processing">
                {{ submit }}
            </Button>
        </div>
    </form>
</template>
