<script setup lang="ts">
import { Form, Head } from '@inertiajs/vue3';
import PasswordInput from '@/components/common/PasswordInput.vue';
import TextLink from '@/components/common/TextLink.vue';
import R10Button from '@/components/r10/R10Button.vue';
import R10Input from '@/components/r10/R10Input.vue';
import TeamInvitationAlert from '@/components/teams/TeamInvitationAlert.vue';
import { Spinner } from '@/components/ui/spinner';
import { t } from '@/lib/i18n';
import { login } from '@/routes';
import { store } from '@/routes/register';
import type { TeamInvitationContext } from '@/types';

defineProps<{
    passwordRules: string;
    teamInvitation?: TeamInvitationContext | null;
}>();

defineOptions({
    layout: {
        title: t('auth.register.title'),
        description: t('auth.register.description'),
    },
});
</script>

<template>
    <Head :title="$t('auth.register.pageTitle')" />

    <TeamInvitationAlert
        v-if="teamInvitation"
        :invitation="teamInvitation"
        action="register"
        class="mb-4"
    />

    <Form
        v-bind="store.form()"
        :reset-on-success="['password', 'password_confirmation']"
        v-slot="{ errors, processing }"
        class="flex flex-col gap-6"
    >
        <div class="grid gap-6">
            <R10Input
                id="name"
                type="text"
                name="name"
                :label="$t('common.fields.name')"
                required
                autofocus
                :tabindex="1"
                autocomplete="name"
                :placeholder="$t('common.fields.fullNamePlaceholder')"
                :error="errors.name"
            />

            <R10Input
                id="email"
                type="email"
                name="email"
                :label="$t('common.fields.email')"
                required
                :tabindex="2"
                autocomplete="email"
                :placeholder="$t('common.fields.emailPlaceholder')"
                :error="errors.email"
            />

            <PasswordInput
                id="password"
                name="password"
                :label="$t('common.fields.password')"
                required
                :tabindex="3"
                autocomplete="new-password"
                :placeholder="$t('common.fields.password')"
                :passwordrules="passwordRules"
                :error="errors.password"
            />

            <PasswordInput
                id="password_confirmation"
                name="password_confirmation"
                :label="$t('common.fields.passwordConfirmation')"
                required
                :tabindex="4"
                autocomplete="new-password"
                :placeholder="$t('common.fields.passwordConfirmation')"
                :passwordrules="passwordRules"
                :error="errors.password_confirmation"
            />

            <R10Button
                type="submit"
                size="lg"
                class="mt-2 w-full"
                :tabindex="5"
                :disabled="processing"
                data-test="register-user-button"
            >
                <Spinner v-if="processing" />
                {{ $t('auth.register.title') }}
            </R10Button>
        </div>

        <div class="text-center text-sm text-r10-grey-500">
            {{ $t('auth.register.haveAccount') }}
            <TextLink
                :href="
                    teamInvitation
                        ? login.url({
                              query: {
                                  invitation: teamInvitation.code,
                              },
                          })
                        : login()
                "
                :tabindex="6"
                data-test="team-invitation-login-link"
            >
                {{ $t('auth.login.title') }}
            </TextLink>
        </div>
    </Form>
</template>
