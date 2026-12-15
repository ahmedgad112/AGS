<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import { Send } from '@lucide/vue';
import { computed, ref } from 'vue';
import SelectBox from '@/components/SelectBox.vue';
import FormField from '@/components/site/FormField.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { index } from '@/routes/admin/users';
import { store } from '@/routes/admin/users/email';

type Template = { key: string; name: string; subject: string; body: string };

const props = defineProps<{
    recipient: { id: number; name: string; email: string };
    templates: Template[];
    password: 'saved' | 'own' | 'new';
}>();

defineOptions({
    layout: { breadcrumbs: [{ title: 'nav.users', href: index() }] },
});

const chosen = ref(props.templates[0]?.key ?? '');
const form = useForm({
    subject: props.templates[0]?.subject ?? '',
    body: props.templates[0]?.body ?? '',
});

const fill = () => {
    const template = props.templates.find((item) => item.key === chosen.value);

    if (template) {
        form.subject = template.subject;
        form.body = template.body;
    }
};

// Says which password will go, when the message asks for one.
const carriesPassword = computed(() => form.body.includes('{password}'));
const submit = () => form.post(store.url(props.recipient.id));
</script>

<template>
    <Head :title="$t('emails.title')" />

    <form
        class="grid max-w-2xl content-start gap-4 p-4 md:p-6"
        @submit.prevent="submit"
    >
        <div>
            <h1 class="text-2xl font-semibold tracking-tight">
                {{ $t('emails.title') }}
            </h1>
            <p class="text-sm text-muted-foreground">
                {{ recipient.name }} · <bdi>{{ recipient.email }}</bdi>
            </p>
        </div>

        <FormField id="template" :label="$t('emails.template')">
            <SelectBox
                id="template"
                v-model="chosen"
                :options="
                    templates.map((item) => ({
                        value: item.key,
                        label: item.name,
                    }))
                "
                @change="fill"
            />
        </FormField>
        <FormField
            id="subject"
            :label="$t('emails.subject')"
            :error="form.errors.subject"
        >
            <Input
                id="subject"
                v-model="form.subject"
                required
                maxlength="200"
                dir="auto"
            />
        </FormField>
        <FormField
            id="body"
            :label="$t('emails.body')"
            :error="form.errors.body"
        >
            <textarea
                id="body"
                v-model="form.body"
                rows="12"
                required
                maxlength="5000"
                dir="auto"
                class="rounded-md border bg-background px-3 py-2 text-sm leading-relaxed"
            />
            <p class="text-xs text-muted-foreground">
                {{ $t('emails.placeholders') }}
            </p>
        </FormField>

        <p
            v-if="carriesPassword"
            class="rounded-lg border border-amber-500/40 bg-amber-500/10 p-3 text-sm"
        >
            {{ $t(`emails.password_${password}`) }}
        </p>

        <div class="flex gap-2">
            <Button type="submit" :disabled="form.processing">
                <Send class="size-4" />{{ $t('emails.send') }}
            </Button>
            <Button variant="ghost" as-child>
                <Link :href="index()">{{ $t('common.cancel') }}</Link>
            </Button>
        </div>
    </form>
</template>
