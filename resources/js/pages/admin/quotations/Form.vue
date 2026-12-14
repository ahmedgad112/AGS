<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import { Plus, Trash2 } from '@lucide/vue';
import { computed } from 'vue';
import InputError from '@/components/InputError.vue';
import SelectBox from '@/components/SelectBox.vue';
import FormField from '@/components/site/FormField.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { useFormat } from '@/composables/useFormat';
import { index, store, update } from '@/routes/admin/quotations';

type Item = { description: string; quantity: string; unit_price: string };

const props = defineProps<{
    quotation: {
        id: number;
        client_id: number;
        title: string;
        currency: string;
        valid_until: string | null;
        notes: string | null;
        items: Item[];
    } | null;
    client: number | null;
    clients: { id: number; name: string }[];
}>();

defineOptions({
    layout: { breadcrumbs: [{ title: 'nav.quotations', href: index() }] },
});

const blank = (): Item => ({ description: '', quantity: '1', unit_price: '' });

const form = useForm({
    client_id: (props.quotation?.client_id ?? props.client ?? '') as
        | number
        | '',
    title: props.quotation?.title ?? '',
    currency: props.quotation?.currency ?? 'EGP',
    valid_until: props.quotation?.valid_until ?? '',
    notes: props.quotation?.notes ?? '',
    items: props.quotation?.items.map((item) => ({
        description: item.description,
        quantity: item.quantity,
        unit_price: item.unit_price,
    })) ?? [blank()],
});

// Only a preview: the server works out the total that is kept.
const total = computed(() =>
    form.items.reduce(
        (sum, item) =>
            sum + Number(item.quantity || 0) * Number(item.unit_price || 0),
        0,
    ),
);
const { number } = useFormat();
const error = (key: string) => (form.errors as Record<string, string>)[key];

const save = () => {
    if (props.quotation) {
        form.put(update.url(props.quotation.id));
    } else {
        form.post(store.url());
    }
};
</script>

<template>
    <Head :title="$t(quotation ? 'quotations.edit' : 'quotations.new')" />

    <form
        class="grid max-w-3xl content-start gap-4 p-4 sm:grid-cols-2 md:p-6"
        @submit.prevent="save"
    >
        <h1 class="text-2xl font-semibold tracking-tight sm:col-span-2">
            {{ $t(quotation ? 'quotations.edit' : 'quotations.new') }}
        </h1>
        <FormField
            id="client_id"
            :label="$t('documents.client')"
            :error="form.errors.client_id"
        >
            <SelectBox
                id="client_id"
                v-model="form.client_id"
                required
                :options="
                    clients.map((item) => ({
                        value: item.id,
                        label: item.name,
                    }))
                "
                :placeholder="$t('form.choose')"
            />
        </FormField>
        <FormField
            id="title"
            :label="$t('documents.title')"
            :error="form.errors.title"
        >
            <Input id="title" v-model="form.title" required maxlength="255" />
        </FormField>
        <FormField
            id="currency"
            :label="$t('expenses.fields.currency')"
            :error="form.errors.currency"
        >
            <Input
                id="currency"
                :model-value="form.currency"
                maxlength="3"
                required
                @update:model-value="
                    form.currency = String($event).toUpperCase()
                "
            />
        </FormField>
        <FormField
            id="valid_until"
            :label="$t('quotations.fields.valid_until')"
            :error="form.errors.valid_until"
        >
            <Input id="valid_until" v-model="form.valid_until" type="date" />
        </FormField>

        <fieldset class="space-y-3 sm:col-span-2">
            <legend class="mb-2 font-medium">
                {{ $t('quotations.items') }}
            </legend>
            <div
                v-for="(item, position) in form.items"
                :key="position"
                class="flex flex-wrap items-start gap-2 rounded-lg border p-3"
            >
                <div class="min-w-48 flex-1">
                    <Input
                        v-model="item.description"
                        required
                        maxlength="500"
                        :placeholder="$t('quotations.fields.description')"
                        :aria-label="$t('quotations.fields.description')"
                    />
                    <InputError
                        :message="error(`items.${position}.description`)"
                    />
                </div>
                <div class="w-24">
                    <Input
                        v-model="item.quantity"
                        type="number"
                        step="0.01"
                        min="0.01"
                        required
                        :placeholder="$t('quotations.fields.quantity')"
                        :aria-label="$t('quotations.fields.quantity')"
                    />
                    <InputError
                        :message="error(`items.${position}.quantity`)"
                    />
                </div>
                <div class="w-32">
                    <Input
                        v-model="item.unit_price"
                        type="number"
                        step="0.01"
                        min="0"
                        required
                        :placeholder="$t('quotations.fields.unit_price')"
                        :aria-label="$t('quotations.fields.unit_price')"
                    />
                    <InputError
                        :message="error(`items.${position}.unit_price`)"
                    />
                </div>
                <Button
                    type="button"
                    variant="ghost"
                    size="icon"
                    :disabled="form.items.length === 1"
                    :aria-label="$t('common.delete')"
                    @click="form.items.splice(position, 1)"
                >
                    <Trash2 class="size-4" />
                </Button>
            </div>
            <InputError :message="form.errors.items" />
            <div class="flex flex-wrap items-center justify-between gap-3">
                <Button
                    type="button"
                    variant="outline"
                    size="sm"
                    @click="form.items.push(blank())"
                >
                    <Plus class="size-4" />{{ $t('quotations.add_item') }}
                </Button>
                <p class="font-semibold tabular-nums">
                    {{ $t('invoices.total') }}: {{ number(total) }}
                    {{ form.currency }}
                </p>
            </div>
        </fieldset>

        <FormField
            id="notes"
            :label="$t('invoices.fields.note')"
            :error="form.errors.notes"
            class="sm:col-span-2"
        >
            <textarea
                id="notes"
                v-model="form.notes"
                rows="3"
                class="rounded-md border bg-background px-3 py-2 text-sm"
            />
        </FormField>
        <InputError class="sm:col-span-2" :message="error('status')" />
        <div class="flex gap-2 sm:col-span-2">
            <Button type="submit" :disabled="form.processing">
                {{ $t('common.save') }}
            </Button>
            <Button variant="ghost" as-child>
                <Link :href="index()">{{ $t('common.cancel') }}</Link>
            </Button>
        </div>
    </form>
</template>
