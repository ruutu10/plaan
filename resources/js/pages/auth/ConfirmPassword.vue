<script setup lang="ts">
import { Form, Head } from '@inertiajs/vue3';
import {
    index as confirmOptions,
    store as confirmStore,
} from '@/actions/Laravel/Passkeys/Http/Controllers/PasskeyConfirmationController';
import PasskeyVerify from '@/components/account/passkeys/PasskeyVerify.vue';
import PasswordInput from '@/components/common/PasswordInput.vue';
import R10Button from '@/components/r10/R10Button.vue';
import { Spinner } from '@/components/ui/spinner';
import { t } from '@/lib/i18n';
import { store } from '@/routes/password/confirm';

defineOptions({
    layout: {
        title: t('auth.confirmPassword.title'),
        description: t('auth.confirmPassword.description'),
    },
});
</script>

<template>
    <Head :title="$t('auth.confirmPassword.title')" />

    <PasskeyVerify
        :routes="{
            options: confirmOptions(),
            submit: confirmStore(),
        }"
        :label="$t('auth.confirmPassword.withPasskey')"
        :loading-label="$t('auth.confirmPassword.confirming')"
        :separator="$t('auth.confirmPassword.orPassword')"
    />

    <Form
        v-bind="store.form()"
        reset-on-success
        v-slot="{ errors, processing }"
    >
        <div class="space-y-6">
            <PasswordInput
                id="password"
                name="password"
                :label="$t('common.fields.password')"
                required
                autocomplete="current-password"
                autofocus
                :error="errors.password"
            />

            <div class="flex items-center">
                <R10Button
                    type="submit"
                    size="lg"
                    class="w-full"
                    :disabled="processing"
                    data-test="confirm-password-button"
                >
                    <Spinner v-if="processing" />
                    {{ $t('auth.confirmPassword.title') }}
                </R10Button>
            </div>
        </div>
    </Form>
</template>
