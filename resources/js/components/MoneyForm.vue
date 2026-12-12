<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { useId } from 'vue';
import SelectBox from '@/components/SelectBox.vue';
import FormField from '@/components/site/FormField.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { localDateTime } from '@/composables/useFormat';

/** Records money received or paid out, or corrects a record: how much, when and how. */
const props = defineProps<{
    url: string;
    remaining: string;
    submit: string;
    payment?: {
        amount: string;
        paid_on: string;
        method: string;
        note: string | null;
    };
}>();
const emit = defineEmits<{ saved: [] }>();

const methods = [
    'cash',
    'bank_transfer',
    'vodafone_cash',
    'instapay',
    'other',
] as const;

// The add form and the edit dialog can be open together, so ids must differ.
const id = useId();

const form = useForm({
    amount: props.payment?.amount ?? '',
    paid_on: props.payment?.paid_on ?? localDateTime().slice(0, 10),
    method: props.payment?.method ?? 'cash',
    note: props.payment?.note ?? '',
});

const save = () => {
    const options = {
        preserveScroll: true,
        onSuccess: () => {
            if (!props.payment) {
                form.reset();
            }

            emit('saved');
        },
    };

    if (props.payment) {
        form.put(props.url, options);
    } else {
        form.post(props.url, options);
    }
};
</script>

<template>
    <form class="grid gap-3 sm:grid-cols-2" @submit.prevent="save">
        <FormField
            :id="`${id}-amount`"
            :label="$t('invoices.fields.amount')"
            :error="form.errors.amount"
        >
            <Input
                :id="`${id}-amount`"
                v-model="form.amount"
                type="number"
                step="0.01"
                min="0.01"
                :max="remaining"
                required
            />
        </FormField>
        <FormField
            :id="`${id}-paid_on`"
            :label="$t('invoices.fields.paid_on')"
            :error="form.errors.paid_on"
        >
            <Input
                :id="`${id}-paid_on`"
                v-model="form.paid_on"
                type="date"
                required
            />
        </FormField>
        <FormField
            :id="`${id}-method`"
            :label="$t('invoices.fields.method')"
            :error="form.errors.method"
        >
            <SelectBox
                :id="`${id}-method`"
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
            :id="`${id}-note`"
            :label="$t('invoices.fields.note')"
            :error="form.errors.note"
        >
            <Input :id="`${id}-note`" v-model="form.note" />
        </FormField>
        <div class="sm:col-span-2">
            <Button type="submit" :disabled="form.processing">
                {{ submit }}
            </Button>
        </div>
    </form>
</template>
