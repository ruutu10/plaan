<script setup lang="ts">
import { Form, Head } from '@inertiajs/vue3';
import TextLink from '@/components/common/TextLink.vue';
import R10Button from '@/components/r10/R10Button.vue';
import R10Notice from '@/components/r10/R10Notice.vue';
import { Spinner } from '@/components/ui/spinner';
import { t } from '@/lib/i18n';
import { logout } from '@/routes';
import { send } from '@/routes/verification';

defineOptions({
    layout: {
        title: t('auth.verifyEmail.title'),
        description: t('auth.verifyEmail.description'),
    },
});

defineProps<{
    status?: string;
}>();
</script>

<template>
    <Head :title="$t('auth.verifyEmail.title')" />

    <R10Notice
        v-if="status === 'verification-link-sent'"
        tone="success"
        class="mb-4"
    >
        {{ $t('auth.verifyEmail.sent') }}
    </R10Notice>

    <Form
        v-bind="send.form()"
        class="space-y-6 text-center"
        v-slot="{ processing }"
    >
        <R10Button type="submit" variant="outline" :disabled="processing">
            <Spinner v-if="processing" />
            {{ $t('auth.verifyEmail.resend') }}
        </R10Button>

        <TextLink :href="logout()" as="button" class="mx-auto block text-sm">
            {{ $t('nav.logout') }}
        </TextLink>
    </Form>
</template>
