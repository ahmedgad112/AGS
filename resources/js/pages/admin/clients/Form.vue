<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import { computed } from 'vue';
import FormField from '@/components/site/FormField.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { localDateTime } from '@/composables/useFormat';
import { index, store, update } from '@/routes/admin/clients';

const props = defineProps<{
    client: (Record<string, any> & { id: number }) | null;
    options: { types: string[]; statuses: string[]; sources: string[] };
}>();

defineOptions({
    layout: { breadcrumbs: [{ title: 'nav.clients', href: index() }] },
});

const textFields = [
    { name: 'name', type: 'text' },
    { name: 'company', type: 'text' },
    { name: 'email', type: 'email' },
    { name: 'phone', type: 'tel' },
    { name: 'whatsapp', type: 'tel' },
    { name: 'country', type: 'text' },
    { name: 'city', type: 'text' },
    { name: 'address', type: 'text' },
    { name: 'tax_number', type: 'text' },
    { name: 'commercial_number', type: 'text' },
    { name: 'registered_on', type: 'date' },
] as const;

const selects = [
    { name: 'type', group: 'types', optional: false },
    { name: 'status', group: 'statuses', optional: false },
    { name: 'source', group: 'sources', optional: true }, // starts unchosen
] as const;

const initial: Record<string, any> = {
    ...Object.fromEntries(
        textFields.map((field) => [
            field.name,
            props.client?.[field.name] ?? '',
        ]),
    ),
    type: props.client?.type ?? 'company',
    status: props.client?.status ?? 'active',
    source: props.client?.source ?? '',
    notes: props.client?.notes ?? '',
    avatar: null,
};
initial.registered_on ||= localDateTime().slice(0, 10);

const form = useForm<Record<string, any>>(initial);
const errors = computed(
    () => form.errors as Record<string, string | undefined>,
);

const chooseAvatar = (event: Event) => {
    form.avatar = (event.target as HTMLInputElement).files?.[0] ?? null;
};

const submit = () => {
    const client = props.client;

    // PHP only reads uploaded files from POST requests, so the method is spoofed.
    form.transform((data) =>
        client ? { ...data, _method: 'put' } : data,
    ).post(client ? update.url(client.id) : store.url(), {
        preserveScroll: true,
        forceFormData: true,
    });
};
</script>

<template>
    <Head :title="client ? $t('clients.edit') : $t('clients.new')" />

    <form
        class="grid max-w-3xl content-start gap-4 p-4 sm:grid-cols-2 md:p-6"
        @submit.prevent="submit"
    >
        <h1 class="text-2xl font-semibold tracking-tight sm:col-span-2">
            {{ client ? $t('clients.edit') : $t('clients.new') }}
        </h1>

        <FormField
            v-for="select in selects"
            :id="select.name"
            :key="select.name"
            :label="$t(`clients.fields.${select.name}`)"
            :error="errors[select.name]"
        >
            <select
                :id="select.name"
                v-model="form[select.name]"
                required
                class="h-9 rounded-md border bg-background px-3 text-sm"
            >
                <option v-if="select.optional" value="">
                    {{ $t('form.choose') }}
                </option>
                <option
                    v-for="value in options[select.group]"
                    :key="value"
                    :value="value"
                >
                    {{ $t(`clients.${select.group}.${value}`) }}
                </option>
            </select>
        </FormField>

        <FormField
            v-for="field in textFields"
            :id="field.name"
            :key="field.name"
            :label="$t(`clients.fields.${field.name}`)"
            :error="errors[field.name]"
        >
            <Input
                :id="field.name"
                v-model="form[field.name]"
                :type="field.type"
                :required="['name', 'phone'].includes(field.name)"
            />
        </FormField>

        <FormField
            id="avatar"
            :label="$t('clients.fields.avatar')"
            :error="errors.avatar"
        >
            <Input
                id="avatar"
                type="file"
                accept="image/png,image/jpeg,image/webp"
                @change="chooseAvatar"
            />
        </FormField>

        <FormField
            id="notes"
            :label="$t('clients.fields.notes')"
            :error="errors.notes"
            class="sm:col-span-2"
        >
            <textarea
                id="notes"
                v-model="form.notes"
                rows="4"
                class="rounded-md border bg-transparent p-3 text-sm"
            />
        </FormField>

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
