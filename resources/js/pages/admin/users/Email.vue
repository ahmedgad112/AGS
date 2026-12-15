<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import { Send } from '@lucide/vue';
import { computed, ref } from 'vue';
import ConfirmDialog from '@/components/ConfirmDialog.vue';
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

// A password in the message replaces the one they have, so it asks first.
const resets = computed(() => form.body.includes('{password}'));
const confirming = ref(false);
const send = () => form.post(store.url(props.recipient.id));
const submit = () => (resets.value ? (confirming.value = true) : send());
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
            v-if="resets"
            class="rounded-lg border border-amber-500/40 bg-amber-500/10 p-3 text-sm"
        >
            {{ $t('emails.password_warning') }}
        </p>

        <div class="flex gap-2">
            <Button type="submit" :disabled="form.processing">
                <Send class="size-4" />{{ $t('emails.send') }}
            </Button>
            <Button variant="ghost" as-child>
                <Link :href="index()">{{ $t('common.cancel') }}</Link>
            </Button>
        </div>

        <ConfirmDialog
            v-model:open="confirming"
            :title="$t('emails.send')"
            :description="$t('emails.password_warning')"
            @confirm="send"
        />
    </form>
</template>
