<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import { useIntervalFn } from '@vueuse/core';
import { computed, ref, watch } from 'vue';
import InputError from '@/components/InputError.vue';
import TextLink from '@/components/TextLink.vue';
import { Button } from '@/components/ui/button';
import {
    InputOTP,
    InputOTPGroup,
    InputOTPSlot,
} from '@/components/ui/input-otp';
import { Spinner } from '@/components/ui/spinner';
import { login } from '@/routes';
import { email as sendCode } from '@/routes/password';
import { check } from '@/routes/password/code';

defineOptions({
    layout: {
        title: 'auth.reset_code_title',
        description: 'auth.reset_code_description',
    },
});

const props = defineProps<{
    email: string;
    lockedFor: number;
    resendIn: number;
}>();

// The wait, counted down in front of them.
const seconds = ref(props.lockedFor);
watch(
    () => props.lockedFor,
    (value) => (seconds.value = value),
);
// The shorter wait before another code can be asked for.
const cooling = ref(props.resendIn);
watch(
    () => props.resendIn,
    (value) => (cooling.value = value),
);
useIntervalFn(() => {
    if (seconds.value > 0) {
        seconds.value--;
    }

    if (cooling.value > 0) {
        cooling.value--;
    }
}, 1000);
const locked = computed(() => seconds.value > 0);
const clock = computed(
    () =>
        `${Math.floor(seconds.value / 60)}:${String(seconds.value % 60).padStart(2, '0')}`,
);

const again = useForm({ email: props.email });
const resend = () =>
    again.post(sendCode.url(), { onSuccess: () => form.reset() });

const form = useForm({ code: '' });
const submit = () => {
    if (form.code.length === 6 && !form.processing && !locked.value) {
        form.post(check.url(), { onError: () => form.reset() });
    }
};
</script>

<template>
    <Head :title="$t('auth.reset_code_title')" />

    <form class="space-y-6" @submit.prevent="submit">
        <p class="text-center text-sm text-muted-foreground">
            <bdi>{{ email }}</bdi>
        </p>

        <div class="flex flex-col items-center gap-3">
            <!-- Digits read left to right in either language. -->
            <div dir="ltr">
                <InputOTP
                    id="code"
                    v-model="form.code"
                    :maxlength="6"
                    :disabled="form.processing || locked"
                    inputmode="numeric"
                    autocomplete="one-time-code"
                    autofocus
                    @complete="submit"
                >
                    <InputOTPGroup class="gap-2">
                        <InputOTPSlot
                            v-for="index in 6"
                            :key="index"
                            :index="index - 1"
                            class="size-12 rounded-lg border text-xl font-semibold"
                        />
                    </InputOTPGroup>
                </InputOTP>
            </div>
            <InputError :message="form.errors.code" />
        </div>

        <p
            v-if="locked"
            class="rounded-lg border border-amber-500/40 bg-amber-500/10 p-3 text-center text-sm"
            role="timer"
        >
            {{ $t('auth.wait_to_try') }}
            <bdi class="block text-2xl font-semibold tabular-nums">{{
                clock
            }}</bdi>
        </p>

        <Button
            type="submit"
            class="w-full"
            :disabled="form.processing || locked || form.code.length < 6"
        >
            <Spinner v-if="form.processing" />
            {{ $t('auth.check_code') }}
        </Button>

        <div class="flex justify-between text-sm">
            <button
                type="button"
                class="underline underline-offset-4 disabled:no-underline disabled:opacity-50"
                :disabled="locked || cooling > 0 || again.processing"
                @click="resend"
            >
                {{ $t('auth.resend_code') }}
                <bdi v-if="!locked && cooling > 0" class="tabular-nums">
                    ({{ cooling }})
                </bdi>
            </button>
            <TextLink :href="login()">{{ $t('auth.log_in_link') }}</TextLink>
        </div>
    </form>
</template>
