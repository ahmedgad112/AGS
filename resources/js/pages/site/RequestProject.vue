<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import { computed } from 'vue';
import InputError from '@/components/InputError.vue';
import FormField from '@/components/site/FormField.vue';
import PageHeader from '@/components/site/PageHeader.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { store } from '@/routes/site/request';

const props = defineProps<{
    started: string;
    services: { id: number; name: string }[];
}>();

const form = useForm({
    name: '',
    company: '',
    email: '',
    phone: '',
    whatsapp: '',
    service_id: '' as number | '',
    project_type: '',
    budget: '',
    expected_delivery: '',
    description: '',
    preferred_contact: 'email',
    attachments: [] as File[],
    website: '',
    started: props.started,
});
const errors = computed(
    () => form.errors as Record<string, string | undefined>,
);
const fileError = computed(
    () =>
        Object.entries(errors.value).find(([key]) =>
            key.startsWith('attachments'),
        )?.[1],
);

const fields = [
    { name: 'name', type: 'text', required: true },
    { name: 'company', type: 'text', required: false },
    { name: 'email', type: 'email', required: true },
    { name: 'phone', type: 'tel', required: true },
    { name: 'whatsapp', type: 'tel', required: false },
    { name: 'project_type', type: 'text', required: false },
    { name: 'budget', type: 'text', required: false },
    { name: 'expected_delivery', type: 'date', required: false },
] as const;

const chooseFiles = (event: Event) => {
    form.attachments = Array.from(
        (event.target as HTMLInputElement).files ?? [],
    );
};

const submit = () =>
    form.post(store.url(), {
        preserveScroll: true,
        forceFormData: true,
        onSuccess: () => form.reset(),
    });
</script>

<template>
    <Head :title="$t('site.request')" />
    <PageHeader :title="$t('site.request')" />

    <form
        class="mx-auto grid w-full max-w-3xl gap-4 px-5 pb-16 sm:grid-cols-2"
        @submit.prevent="submit"
    >
        <FormField
            v-for="field in fields"
            :id="field.name"
            :key="field.name"
            :label="$t(`form.${field.name}`)"
            :error="errors[field.name]"
        >
            <Input
                :id="field.name"
                v-model="form[field.name]"
                :type="field.type"
                :required="field.required"
            />
        </FormField>

        <FormField
            id="service_id"
            :label="$t('form.service_id')"
            :error="errors.service_id"
        >
            <select
                id="service_id"
                v-model="form.service_id"
                class="h-9 rounded-md border bg-background px-3 text-sm"
            >
                <option value="">{{ $t('form.choose') }}</option>
                <option
                    v-for="service in services"
                    :key="service.id"
                    :value="service.id"
                >
                    {{ service.name }}
                </option>
            </select>
        </FormField>

        <FormField
            id="preferred_contact"
            :label="$t('form.preferred_contact')"
            :error="errors.preferred_contact"
        >
            <select
                id="preferred_contact"
                v-model="form.preferred_contact"
                class="h-9 rounded-md border bg-background px-3 text-sm"
            >
                <option
                    v-for="method in ['email', 'phone', 'whatsapp']"
                    :key="method"
                    :value="method"
                >
                    {{ $t(`leads.methods.${method}`) }}
                </option>
            </select>
        </FormField>

        <FormField
            id="description"
            :label="$t('form.description')"
            :error="errors.description"
            class="sm:col-span-2"
        >
            <textarea
                id="description"
                v-model="form.description"
                rows="6"
                required
                class="rounded-md border bg-transparent p-3 text-sm"
            />
        </FormField>

        <FormField
            id="attachments"
            :label="$t('form.attachments')"
            :error="fileError"
            class="sm:col-span-2"
        >
            <Input
                id="attachments"
                type="file"
                multiple
                accept=".pdf,.doc,.docx,.png,.jpg,.jpeg,.zip"
                @change="chooseFiles"
            />
            <p class="text-xs text-muted-foreground">
                {{ $t('form.attachments_hint') }}
            </p>
        </FormField>

        <input
            v-model="form.website"
            type="text"
            name="website"
            tabindex="-1"
            autocomplete="off"
            aria-hidden="true"
            class="hidden"
        />
        <InputError class="sm:col-span-2" :message="errors.form" />
        <Button
            type="submit"
            size="lg"
            class="justify-self-start"
            :disabled="form.processing"
        >
            {{ $t('form.send') }}
        </Button>
    </form>
</template>
