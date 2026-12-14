<script setup lang="ts">
import { Form, Head } from '@inertiajs/vue3';
import { ref } from 'vue';
import PasswordInput from '@/components/common/PasswordInput.vue';
import R10Button from '@/components/r10/R10Button.vue';
import R10Input from '@/components/r10/R10Input.vue';
import { Spinner } from '@/components/ui/spinner';
import { t } from '@/lib/i18n';
import { update } from '@/routes/password';

defineOptions({
    layout: {
        title: t('auth.resetPassword.title'),
        description: t('auth.resetPassword.description'),
    },
});

const props = defineProps<{
    token: string;
    email: string;
    passwordRules: string;
}>();

const inputEmail = ref(props.email);
</script>

<template>
    <Head :title="$t('auth.resetPassword.title')" />

    <Form
        v-bind="update.form()"
        :transform="(data) => ({ ...data, token, email })"
        :reset-on-success="['password', 'password_confirmation']"
        v-slot="{ errors, processing }"
    >
        <div class="grid gap-6">
            <R10Input
                id="email"
                type="email"
                name="email"
                :label="$t('common.fields.email')"
                autocomplete="email"
                v-model="inputEmail"
                readonly
                :error="errors.email"
            />

            <PasswordInput
                id="password"
                name="password"
                :label="$t('common.fields.password')"
                autocomplete="new-password"
                autofocus
                :placeholder="$t('common.fields.password')"
                :passwordrules="passwordRules"
                :error="errors.password"
            />

            <PasswordInput
                id="password_confirmation"
                name="password_confirmation"
                :label="$t('common.fields.passwordConfirmation')"
                autocomplete="new-password"
                :placeholder="$t('common.fields.passwordConfirmation')"
                :passwordrules="passwordRules"
                :error="errors.password_confirmation"
            />

            <R10Button
                type="submit"
                size="lg"
                class="mt-4 w-full"
                :disabled="processing"
                data-test="reset-password-button"
            >
                <Spinner v-if="processing" />
                {{ $t('auth.resetPassword.title') }}
            </R10Button>
        </div>
    </Form>
</template>
