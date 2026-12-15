<script setup lang="ts">
import DeleteButton from '@/components/DeleteButton.vue';
import { destroy as destroyCommunication } from '@/routes/admin/clients/communications';
import { destroy as destroyDocument } from '@/routes/admin/clients/documents';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { Archive, Download, Pencil, RotateCcw, Send } from '@lucide/vue';
import { computed, ref } from 'vue';
import ConfirmDialog from '@/components/ConfirmDialog.vue';
import InputError from '@/components/InputError.vue';
import { Badge } from '@/components/ui/badge';
import ViewAsClientButton from '@/components/ViewAsClientButton.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { useCan } from '@/composables/useCan';
import { localDateTime, useFormat } from '@/composables/useFormat';
import {
    avatar,
    destroy,
    edit,
    index,
    invite,
    restore,
} from '@/routes/admin/clients';
import { store as storeCommunication } from '@/routes/admin/clients/communications';
import { show as showProject } from '@/routes/admin/projects';
import {
    download,
    store as storeDocument,
} from '@/routes/admin/clients/documents';

const props = defineProps<{
    client: Record<string, any> & {
        id: number;
        archived: boolean;
        has_account: boolean;
        can_login_as: boolean;
        account_active: boolean | null;
    };
    documents: { id: number; name: string }[];
    communications: {
        id: number;
        type: string;
        summary: string;
        occurred_at: string;
        user: string | null;
    }[];
    projects: { id: number; name: string; status: string; progress: number }[];
    communicationTypes: string[];
    activity: {
        id: number;
        event: string;
        user: string | null;
        created_at: string;
    }[];
}>();

defineOptions({
    layout: { breadcrumbs: [{ title: 'nav.clients', href: index() }] },
});

const can = useCan();
const { date, dateTime } = useFormat();
const confirming = ref(false);

const details = computed(() =>
    [
        { key: 'company', value: props.client.company },
        { key: 'email', value: props.client.email },
        { key: 'phone', value: props.client.phone },
        { key: 'whatsapp', value: props.client.whatsapp },
        { key: 'country', value: props.client.country },
        { key: 'city', value: props.client.city },
        { key: 'address', value: props.client.address },
        { key: 'tax_number', value: props.client.tax_number },
        { key: 'commercial_number', value: props.client.commercial_number },
        { key: 'registered_on', value: date(props.client.registered_on) },
    ].filter((row) => row.value),
);

const communication = useForm({
    type: 'call',
    summary: '',
    occurred_at: localDateTime(),
});

const upload = useForm<{ document: File | null }>({ document: null });
const fileKey = ref(0);

const chooseDocument = (event: Event) => {
    upload.document = (event.target as HTMLInputElement).files?.[0] ?? null;
};

// The input holds local time; send it with its offset so the server stores the right moment.
const logCommunication = () =>
    communication
        .transform((data) => ({
            ...data,
            occurred_at: new Date(data.occurred_at).toISOString(),
        }))
        .post(storeCommunication.url(props.client.id), {
            preserveScroll: true,
            onSuccess: () => communication.reset('summary'),
        });

const uploadDocument = () =>
    upload.post(storeDocument.url(props.client.id), {
        preserveScroll: true,
        onSuccess: () => {
            upload.reset();
            fileKey.value++;
        },
    });

const sendInvite = () =>
    router.post(invite.url(props.client.id), {}, { preserveScroll: true });
const archive = () => router.delete(destroy.url(props.client.id));
const bringBack = () => router.put(restore.url(props.client.id));
</script>

<template>
    <Head :title="client.name" />

    <div class="flex max-w-4xl flex-col gap-6 p-4 md:p-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="flex items-center gap-4">
                <img
                    v-if="client.has_avatar"
                    :src="avatar.url(client.id)"
                    alt=""
                    class="size-16 rounded-full object-cover"
                />
                <div>
                    <h1 class="text-2xl font-semibold tracking-tight">
                        {{ client.name }}
                    </h1>
                    <p class="flex flex-wrap items-center gap-2 text-sm">
                        <bdi class="text-muted-foreground">{{
                            client.code
                        }}</bdi>
                        <Badge variant="outline">
                            {{ $t(`clients.types.${client.type}`) }}
                        </Badge>
                        <Badge variant="secondary">
                            {{ $t(`clients.statuses.${client.status}`) }}
                        </Badge>
                        <Badge v-if="client.archived">
                            {{ $t('clients.archived') }}
                        </Badge>
                        <span
                            v-if="client.has_account"
                            class="text-muted-foreground"
                        >
                            {{
                                client.account_active
                                    ? $t('clients.account_active')
                                    : $t('clients.account_disabled')
                            }}
                        </span>
                    </p>
                </div>
            </div>

            <div class="flex flex-wrap gap-2">
                <template v-if="!client.archived">
                    <ViewAsClientButton
                        v-if="client.can_login_as"
                        :client-id="client.id"
                    />
                    <Button
                        v-if="
                            can('clients.invite') &&
                            (client.email || client.has_account)
                        "
                        variant="outline"
                        @click="sendInvite"
                    >
                        <Send class="size-4" />
                        {{
                            client.has_account
                                ? $t('clients.resend')
                                : $t('clients.invite')
                        }}
                    </Button>
                    <Button
                        v-if="can('clients.update')"
                        variant="outline"
                        as-child
                    >
                        <Link :href="edit(client.id)">
                            <Pencil class="size-4" />{{ $t('common.edit') }}
                        </Link>
                    </Button>
                    <Button
                        v-if="can('clients.delete')"
                        variant="ghost"
                        @click="confirming = true"
                    >
                        <Archive class="size-4" />{{ $t('clients.archive') }}
                    </Button>
                </template>
                <Button v-else-if="can('clients.delete')" @click="bringBack">
                    <RotateCcw class="size-4" />{{ $t('clients.restore') }}
                </Button>
            </div>
        </div>
        <InputError
            :message="
                ($page.props.errors as Record<string, string> | undefined)
                    ?.invite
            "
        />

        <dl class="grid gap-4 rounded-lg border p-5 sm:grid-cols-2">
            <div v-for="row in details" :key="row.key">
                <dt class="text-sm text-muted-foreground">
                    {{ $t(`clients.fields.${row.key}`) }}
                </dt>
                <dd><bdi>{{ row.value }}</bdi></dd>
            </div>
            <div v-if="client.source">
                <dt class="text-sm text-muted-foreground">
                    {{ $t('clients.fields.source') }}
                </dt>
                <dd>{{ $t(`clients.sources.${client.source}`) }}</dd>
            </div>
        </dl>

        <section v-if="client.notes" class="rounded-lg border p-5">
            <h2 class="mb-2 font-medium">{{ $t('clients.notes') }}</h2>
            <p class="whitespace-pre-line" dir="auto">{{ client.notes }}</p>
        </section>

        <section class="rounded-lg border p-5">
            <h2 class="mb-2 font-medium">{{ $t('clients.projects') }}</h2>
            <ul v-if="projects.length" class="space-y-2">
                <li
                    v-for="project in projects"
                    :key="project.id"
                    class="flex flex-wrap items-center justify-between gap-2"
                >
                    <Link :href="showProject(project.id)" class="underline">
                        {{ project.name }}
                    </Link>
                    <span class="text-sm text-muted-foreground">
                        {{ $t(`projects.statuses.${project.status}`) }} ·
                        {{ project.progress }}%
                    </span>
                </li>
            </ul>
            <p v-else class="text-sm text-muted-foreground">
                {{ $t('clients.no_projects') }}
            </p>
        </section>

        <section class="space-y-3 rounded-lg border p-5">
            <h2 class="font-medium">{{ $t('clients.documents') }}</h2>
            <ul v-if="documents.length" class="space-y-2">
                <li v-for="file in documents" :key="file.id">
                    <a
                        :href="
                            download.url({
                                client: client.id,
                                attachment: file.id,
                            })
                        "
                        class="flex items-center gap-2 underline"
                    >
                        <Download class="size-4" /><bdi>{{ file.name }}</bdi>
                    </a>
                    <DeleteButton
                        v-if="can('clients.update')"
                        :url="
                            destroyDocument.url({
                                client: client.id,
                                attachment: file.id,
                            })
                        "
                        :name="file.name"
                    />
                </li>
            </ul>
            <p v-else class="text-sm text-muted-foreground">
                {{ $t('clients.no_documents') }}
            </p>
            <form
                v-if="can('clients.update') && !client.archived"
                class="flex flex-wrap gap-2"
                @submit.prevent="uploadDocument"
            >
                <Input
                    :key="fileKey"
                    type="file"
                    class="max-w-sm"
                    accept=".pdf,.doc,.docx,.xlsx,.png,.jpg,.jpeg,.zip"
                    :aria-label="$t('clients.documents')"
                    @change="chooseDocument"
                />
                <Button
                    type="submit"
                    variant="outline"
                    :disabled="!upload.document || upload.processing"
                >
                    {{ $t('clients.upload') }}
                </Button>
                <InputError class="w-full" :message="upload.errors.document" />
            </form>
        </section>

        <section class="space-y-3 rounded-lg border p-5">
            <h2 class="font-medium">{{ $t('clients.communications') }}</h2>
            <form
                v-if="can('clients.update') && !client.archived"
                class="grid gap-2 sm:grid-cols-2"
                @submit.prevent="logCommunication"
            >
                <select
                    v-model="communication.type"
                    class="h-9 rounded-md border bg-background px-3 text-sm"
                    :aria-label="$t('clients.log')"
                >
                    <option
                        v-for="type in communicationTypes"
                        :key="type"
                        :value="type"
                    >
                        {{ $t(`clients.communication_types.${type}`) }}
                    </option>
                </select>
                <Input
                    v-model="communication.occurred_at"
                    type="datetime-local"
                    :aria-label="$t('clients.occurred_at')"
                />
                <textarea
                    v-model="communication.summary"
                    rows="3"
                    required
                    class="rounded-md border bg-transparent p-3 text-sm sm:col-span-2"
                    :placeholder="$t('clients.summary')"
                />
                <InputError
                    class="sm:col-span-2"
                    :message="communication.errors.summary"
                />
                <Button
                    type="submit"
                    variant="outline"
                    class="justify-self-start"
                    :disabled="communication.processing"
                >
                    {{ $t('clients.log') }}
                </Button>
            </form>
            <ul v-if="communications.length" class="divide-y">
                <li
                    v-for="item in communications"
                    :key="item.id"
                    class="relative py-3 pe-10"
                >
                    <DeleteButton
                        v-if="can('clients.update')"
                        class="absolute end-0 top-2"
                        :url="
                            destroyCommunication.url({
                                client: client.id,
                                communication: item.id,
                            })
                        "
                    />
                    <p class="text-sm text-muted-foreground">
                        {{ $t(`clients.communication_types.${item.type}`) }} ·
                        {{ dateTime(item.occurred_at) }}
                        <template v-if="item.user">· {{ item.user }}</template>
                    </p>
                    <p class="whitespace-pre-line" dir="auto">
                        {{ item.summary }}
                    </p>
                </li>
            </ul>
            <p v-else class="text-sm text-muted-foreground">
                {{ $t('clients.no_communications') }}
            </p>
        </section>

        <section class="rounded-lg border p-5">
            <h2 class="mb-2 font-medium">{{ $t('clients.activity') }}</h2>
            <ul class="space-y-1 text-sm">
                <li v-for="entry in activity" :key="entry.id">
                    {{ entry.user ?? $t('audit.system') }} ·
                    {{ $t(`audit.events.${entry.event}`) }} ·
                    <span class="text-muted-foreground">{{
                        dateTime(entry.created_at)
                    }}</span>
                </li>
            </ul>
        </section>
    </div>

    <ConfirmDialog
        v-model:open="confirming"
        :title="$t('clients.archive_title')"
        :description="$t('clients.archive_description')"
        @confirm="archive"
    />
</template>
