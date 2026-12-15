<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import { ArrowLeft, Paperclip, Send } from '@lucide/vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { useFormat } from '@/composables/useFormat';
import { attachment, index, reply } from '@/routes/admin/inbox';

const props = defineProps<{
    message: {
        uid: number;
        from: string;
        name: string;
        subject: string;
        date: string | null;
        html: string | null;
        text: string;
        files: string[];
    };
}>();

defineOptions({
    layout: { breadcrumbs: [{ title: 'nav.inbox', href: index() }] },
});

const { dateTime } = useFormat();
const form = useForm({ body: '' });
const send = () =>
    form.post(reply.url(props.message.uid), {
        preserveScroll: true,
        onSuccess: () => {
            form.body = '';
        },
    });
</script>

<template>
    <Head :title="message.subject || $t('inbox_mail.no_subject')" />

    <div class="flex max-w-4xl flex-col gap-4 p-4 md:p-6">
        <Button variant="ghost" size="sm" class="self-start" as-child>
            <Link :href="index()">
                <ArrowLeft class="size-4 rtl:rotate-180" />{{
                    $t('common.back')
                }}
            </Link>
        </Button>

        <header class="space-y-1">
            <h1 class="text-xl font-semibold" dir="auto">
                {{ message.subject || $t('inbox_mail.no_subject') }}
            </h1>
            <p class="text-sm text-muted-foreground">
                {{ message.name }} <bdi>{{ message.from }}</bdi>
                <template v-if="message.date">
                    · {{ dateTime(message.date) }}
                </template>
            </p>
        </header>

        <!-- Mail is somebody else's HTML: an empty sandbox lets nothing in it run. -->
        <iframe
            v-if="message.html"
            sandbox="allow-popups allow-popups-to-escape-sandbox"
            :srcdoc="message.html"
            :title="message.subject"
            class="h-[65svh] w-full rounded-xl border bg-white"
        />
        <p v-else class="rounded-xl border p-5 whitespace-pre-wrap" dir="auto">
            {{ message.text }}
        </p>

        <ul v-if="message.files.length" class="flex flex-wrap gap-2">
            <li v-for="(file, position) in message.files" :key="position">
                <a
                    :href="attachment.url({ uid: message.uid, position })"
                    class="flex items-center gap-2 rounded-lg border px-3 py-2 text-sm"
                >
                    <Paperclip class="size-4" /><bdi>{{ file }}</bdi>
                </a>
            </li>
        </ul>

        <form class="grid gap-2" @submit.prevent="send">
            <label for="reply" class="font-medium">
                {{ $t('inbox_mail.reply') }}
            </label>
            <textarea
                id="reply"
                v-model="form.body"
                rows="5"
                required
                maxlength="5000"
                dir="auto"
                class="rounded-md border bg-background px-3 py-2 text-sm"
            />
            <InputError :message="form.errors.body" />
            <Button
                type="submit"
                class="self-start"
                :disabled="form.processing"
            >
                <Send class="size-4" />{{ $t('emails.send') }}
            </Button>
        </form>
    </div>
</template>
