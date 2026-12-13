<script setup lang="ts">
import { Form, Head, usePage } from '@inertiajs/vue3';
import { Link } from '@inertiajs/vue3';
import { computed } from 'vue';
import ProfileController from '@/actions/App/Http/Controllers/Settings/ProfileController';
import DeleteUser from '@/components/account/DeleteUser.vue';
import Heading from '@/components/common/Heading.vue';
import R10Button from '@/components/r10/R10Button.vue';
import R10Input from '@/components/r10/R10Input.vue';
import R10Notice from '@/components/r10/R10Notice.vue';
import { t } from '@/lib/i18n';
import { edit } from '@/routes/profile';
import { send } from '@/routes/verification';

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: t('settings.profile.pageTitle'),
                href: edit(),
            },
        ],
    },
});

const page = usePage();
const user = computed(() => page.props.auth.user);
</script>

<template>
    <Head :title="$t('settings.profile.pageTitle')" />

    <h1 class="sr-only">{{ $t('settings.profile.pageTitle') }}</h1>

    <div class="flex flex-col space-y-6">
        <Heading
            variant="small"
            :title="$t('settings.profile.title')"
            :description="$t('settings.profile.description')"
        />

        <Form
            v-bind="ProfileController.update.form()"
            class="space-y-6"
            v-slot="{ errors, processing }"
        >
            <R10Input
                id="name"
                name="name"
                :label="$t('common.fields.name')"
                :default-value="user.name"
                required
                autocomplete="name"
                :placeholder="$t('common.fields.fullNamePlaceholder')"
                :error="errors.name"
            />

            <R10Input
                id="email"
                type="email"
                name="email"
                :label="$t('common.fields.email')"
                :default-value="user.email"
                required
                autocomplete="username"
                :placeholder="$t('settings.profile.emailPlaceholder')"
                :error="errors.email"
            />

            <div v-if="page.props.mustVerifyEmail && !user.email_verified_at">
                <p class="-mt-4 text-sm text-r10-grey-500">
                    {{ $t('settings.profile.unverified') }}
                    <Link
                        :href="send()"
                        as="button"
                        class="cursor-pointer font-medium text-r10-orange underline underline-offset-4 transition-colors hover:text-r10-orange-700"
                    >
                        {{ $t('settings.profile.resendVerification') }}
                    </Link>
                </p>

                <R10Notice
                    v-if="page.props.status === 'verification-link-sent'"
                    tone="success"
                    class="mt-2"
                >
                    {{ $t('settings.profile.verificationSent') }}
                </R10Notice>
            </div>

            <div class="flex items-center gap-4">
                <R10Button
                    type="submit"
                    :disabled="processing"
                    data-test="update-profile-button"
                >
                    {{ $t('common.actions.save') }}
                </R10Button>
            </div>
        </Form>
    </div>

    <DeleteUser />
</template>
