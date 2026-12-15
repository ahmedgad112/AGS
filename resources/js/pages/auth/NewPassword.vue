<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import InputError from '@/components/InputError.vue';
import PasswordInput from '@/components/PasswordInput.vue';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { store } from '@/routes/password/new';

defineOptions({
    layout: {
        title: 'auth.choose_password_title',
        description: 'auth.choose_password_description',
    },
});

defineProps<{ email: string }>();

const form = useForm({ password: '', password_confirmation: '' });
const submit = () => form.post(store.url(), { onError: () => form.reset() });
</script>

<template>
    <Head :title="$t('auth.choose_password_title')" />

    <form class="space-y-5" @submit.prevent="submit">
        <p class="text-center text-sm text-muted-foreground">
            <bdi>{{ email }}</bdi>
        </p>

        <div class="grid gap-2">
            <Label for="password">{{ $t('auth.new_password') }}</Label>
            <PasswordInput
                id="password"
                v-model="form.password"
                autocomplete="new-password"
                required
                autofocus
            />
            <InputError :message="form.errors.password" />
        </div>

        <div class="grid gap-2">
            <Label for="password_confirmation">
                {{ $t('auth.confirm_password') }}
            </Label>
            <PasswordInput
                id="password_confirmation"
                v-model="form.password_confirmation"
                autocomplete="new-password"
                required
            />
        </div>

        <Button type="submit" class="w-full" :disabled="form.processing">
            <Spinner v-if="form.processing" />
            {{ $t('auth.reset_title') }}
        </Button>
    </form>
</template>
