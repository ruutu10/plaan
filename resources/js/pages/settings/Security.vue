<script setup lang="ts">
import { Form, Head } from '@inertiajs/vue3';
import SecurityController from '@/actions/App/Http/Controllers/Settings/SecurityController';
import type { Props as ManagePasskeysProps } from '@/components/account/passkeys/ManagePasskeys.vue';
import ManagePasskeys from '@/components/account/passkeys/ManagePasskeys.vue';
import type { Props as ManageTwoFactorProps } from '@/components/account/two-factor/ManageTwoFactor.vue';
import ManageTwoFactor from '@/components/account/two-factor/ManageTwoFactor.vue';
import Heading from '@/components/common/Heading.vue';
import PasswordInput from '@/components/common/PasswordInput.vue';
import R10Button from '@/components/r10/R10Button.vue';
import { t } from '@/lib/i18n';
import { edit } from '@/routes/security';

type Props = {
    passwordRules: string;
} & ManagePasskeysProps &
    ManageTwoFactorProps;

const props = defineProps<Props>();

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: t('settings.security.pageTitle'),
                href: edit(),
            },
        ],
    },
});
</script>

<template>
    <Head :title="$t('settings.security.pageTitle')" />

    <h1 class="sr-only">{{ $t('settings.security.pageTitle') }}</h1>

    <div class="space-y-6">
        <Heading
            variant="small"
            :title="$t('settings.security.title')"
            :description="$t('settings.security.description')"
        />

        <Form
            v-bind="SecurityController.update.form()"
            :options="{
                preserveScroll: true,
            }"
            reset-on-success
            :reset-on-error="[
                'password',
                'password_confirmation',
                'current_password',
            ]"
            class="space-y-6"
            v-slot="{ errors, processing }"
        >
            <PasswordInput
                id="current_password"
                name="current_password"
                :label="$t('settings.security.currentPassword')"
                autocomplete="current-password"
                :placeholder="$t('settings.security.currentPassword')"
                :error="errors.current_password"
            />

            <PasswordInput
                id="password"
                name="password"
                :label="$t('settings.security.newPassword')"
                autocomplete="new-password"
                :placeholder="$t('settings.security.newPassword')"
                :passwordrules="props.passwordRules"
                :error="errors.password"
            />

            <PasswordInput
                id="password_confirmation"
                name="password_confirmation"
                :label="$t('common.fields.passwordConfirmation')"
                autocomplete="new-password"
                :placeholder="$t('common.fields.passwordConfirmation')"
                :passwordrules="props.passwordRules"
                :error="errors.password_confirmation"
            />

            <div class="flex items-center gap-4">
                <R10Button
                    type="submit"
                    :disabled="processing"
                    data-test="update-password-button"
                >
                    {{ $t('common.actions.save') }}
                </R10Button>
            </div>
        </Form>
    </div>

    <ManageTwoFactor
        :canManageTwoFactor="canManageTwoFactor"
        :requiresConfirmation="requiresConfirmation"
        :twoFactorEnabled="twoFactorEnabled"
    />

    <ManagePasskeys
        :canManagePasskeys="canManagePasskeys"
        :passkeys="passkeys"
    />
</template>
