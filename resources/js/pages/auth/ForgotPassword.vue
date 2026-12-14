<script setup lang="ts">
import { Form, Head } from '@inertiajs/vue3';
import TextLink from '@/components/common/TextLink.vue';
import R10Button from '@/components/r10/R10Button.vue';
import R10Input from '@/components/r10/R10Input.vue';
import R10Notice from '@/components/r10/R10Notice.vue';
import { Spinner } from '@/components/ui/spinner';
import { t } from '@/lib/i18n';
import { login } from '@/routes';
import { email } from '@/routes/password';

defineOptions({
    layout: {
        title: t('auth.forgotPassword.title'),
        description: t('auth.forgotPassword.description'),
    },
});

defineProps<{
    status?: string;
}>();
</script>

<template>
    <Head :title="$t('auth.forgotPassword.title')" />

    <R10Notice v-if="status" tone="success" class="mb-4">
        {{ status }}
    </R10Notice>

    <div class="space-y-6">
        <Form v-bind="email.form()" v-slot="{ errors, processing }">
            <R10Input
                id="email"
                type="email"
                name="email"
                :label="$t('common.fields.email')"
                autocomplete="off"
                autofocus
                :placeholder="$t('common.fields.emailPlaceholder')"
                :error="errors.email"
            />

            <div class="my-6 flex items-center justify-start">
                <R10Button
                    type="submit"
                    size="lg"
                    class="w-full"
                    :disabled="processing"
                    data-test="email-password-reset-link-button"
                >
                    <Spinner v-if="processing" />
                    {{ $t('auth.forgotPassword.submit') }}
                </R10Button>
            </div>
        </Form>

        <div class="space-x-1 text-center text-sm text-r10-grey-500">
            <span>{{ $t('auth.forgotPassword.orBack') }}</span>
            <TextLink :href="login()">{{
                $t('auth.forgotPassword.toLogin')
            }}</TextLink>
        </div>
    </div>
</template>
