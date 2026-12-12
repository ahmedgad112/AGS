<script setup lang="ts">
import { Head, useForm, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import InputError from '@/components/InputError.vue';
import FormField from '@/components/site/FormField.vue';
import PageHeader from '@/components/site/PageHeader.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { store } from '@/routes/site/contact';
import type { SiteChrome } from '@/types';

const props = defineProps<{ started: string }>();

const page = usePage();
const site = computed(() => page.props.site as SiteChrome);

const form = useForm({
    name: '',
    email: '',
    phone: '',
    subject: '',
    message: '',
    website: '',
    started: props.started,
});
const errors = computed(
    () => form.errors as Record<string, string | undefined>,
);

const submit = () =>
    form.post(store.url(), {
        preserveScroll: true,
        onSuccess: () =>
            form.reset('name', 'email', 'phone', 'subject', 'message'),
    });
</script>

<template>
    <Head :title="$t('site.contact')" />
    <PageHeader :title="$t('site.contact')" />

    <div
        class="mx-auto grid w-full max-w-6xl gap-10 px-5 pb-16 lg:grid-cols-[2fr_1fr]"
    >
        <form class="grid gap-4 sm:grid-cols-2" @submit.prevent="submit">
            <FormField id="name" :label="$t('form.name')" :error="errors.name">
                <Input id="name" v-model="form.name" required />
            </FormField>
            <FormField
                id="email"
                :label="$t('form.email')"
                :error="errors.email"
            >
                <Input id="email" v-model="form.email" type="email" required />
            </FormField>
            <FormField
                id="phone"
                :label="$t('form.phone')"
                :error="errors.phone"
            >
                <Input id="phone" v-model="form.phone" type="tel" />
            </FormField>
            <FormField
                id="subject"
                :label="$t('form.subject')"
                :error="errors.subject"
            >
                <Input id="subject" v-model="form.subject" required />
            </FormField>
            <FormField
                id="message"
                :label="$t('form.message')"
                :error="errors.message"
                class="sm:col-span-2"
            >
                <textarea
                    id="message"
                    v-model="form.message"
                    rows="6"
                    required
                    class="rounded-md border bg-transparent p-3 text-sm"
                />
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
                class="justify-self-start"
                :disabled="form.processing"
            >
                {{ $t('form.send') }}
            </Button>
        </form>

        <dl class="space-y-4">
            <template
                v-for="key in ['email', 'phone', 'address', 'hours'] as const"
                :key="key"
            >
                <div v-if="site.contact[key]">
                    <dt class="text-sm text-muted-foreground">
                        {{ $t(`site.${key}`) }}
                    </dt>
                    <dd><bdi>{{ site.contact[key] }}</bdi></dd>
                </div>
            </template>
        </dl>
    </div>
</template>
