<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import AppearanceTabs from '@/components/account/AppearanceTabs.vue';
import Heading from '@/components/common/Heading.vue';
import { t } from '@/lib/i18n';
import { edit } from '@/routes/appearance';

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: t('settings.appearance.title'),
                href: edit(),
            },
        ],
    },
});
</script>

<template>
    <Head :title="$t('settings.appearance.title')" />

    <h1 class="sr-only">{{ $t('settings.appearance.title') }}</h1>

    <div class="space-y-6">
        <Heading
            variant="small"
            :title="$t('settings.appearance.title')"
            :description="$t('settings.appearance.description')"
        />
        <AppearanceTabs />
    </div>
</template>
