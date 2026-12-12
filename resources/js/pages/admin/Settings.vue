<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import BrandLogo from '@/components/BrandLogo.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { useCan } from '@/composables/useCan';
import { edit, update } from '@/routes/admin/settings';

const props = defineProps<{ settings: Record<string, string> }>();

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'nav.company_settings', href: edit() }],
    },
});

const sections = [
    {
        key: 'identity',
        fields: ['company_name_en', 'company_name_ar', 'default_currency'],
    },
    {
        key: 'contact',
        fields: [
            'email',
            'phone',
            'whatsapp',
            'address_en',
            'address_ar',
            'business_hours_en',
            'business_hours_ar',
        ],
    },
    {
        key: 'social',
        fields: ['facebook', 'linkedin', 'instagram', 'x', 'github'],
    },
];

const can = useCan();

const form = useForm<Record<string, string> & { logo: File | null }>({
    ...props.settings,
    logo: null,
} as Record<string, string> & { logo: File | null });

const chooseLogo = (event: Event) => {
    form.logo = (event.target as HTMLInputElement).files?.[0] ?? null;
};

// PHP only reads uploaded files from POST requests, so the method is spoofed.
const submit = () =>
    form
        .transform((data) => ({ ...data, _method: 'put' }))
        .post(update.url(), {
            preserveScroll: true,
            forceFormData: true,
            onSuccess: () => form.reset('logo'),
        });

const direction = (field: string) =>
    field.endsWith('_ar') ? 'rtl' : field.endsWith('_en') ? 'ltr' : 'auto';
</script>

<template>
    <Head :title="$t('settings.title')" />

    <form
        class="flex max-w-3xl flex-col gap-8 p-4 md:p-6"
        @submit.prevent="submit"
    >
        <div>
            <h1 class="text-2xl font-semibold tracking-tight">
                {{ $t('settings.title') }}
            </h1>
            <p class="text-sm text-muted-foreground">
                {{ $t('settings.description') }}
            </p>
        </div>

        <fieldset
            v-for="section in sections"
            :key="section.key"
            class="grid gap-4"
            :disabled="!can('settings.update')"
        >
            <legend class="mb-3 text-lg font-medium">
                {{ $t(`settings.${section.key}`) }}
            </legend>

            <div
                v-if="section.key === 'identity'"
                class="flex items-center gap-4"
            >
                <BrandLogo class="size-20" />
                <div class="grid gap-1">
                    <Label for="logo">{{ $t('settings.logo') }}</Label>
                    <Input
                        id="logo"
                        type="file"
                        accept="image/png,image/jpeg,image/webp"
                        @change="chooseLogo"
                    />
                    <p class="text-xs text-muted-foreground">
                        {{ $t('settings.logo_hint') }}
                    </p>
                    <InputError :message="form.errors.logo" />
                </div>
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <div
                    v-for="field in section.fields"
                    :key="field"
                    class="grid content-start gap-2"
                >
                    <Label :for="field">{{ $t(`settings.${field}`) }}</Label>
                    <Input
                        :id="field"
                        v-model="form[field]"
                        :dir="direction(field)"
                    />
                    <InputError :message="form.errors[field]" />
                </div>
            </div>
        </fieldset>

        <Button
            v-if="can('settings.update')"
            type="submit"
            class="self-start"
            :disabled="form.processing"
        >
            {{ $t('common.save') }}
        </Button>
    </form>
</template>
