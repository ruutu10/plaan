<script setup lang="ts">
import AppContent from '@/components/app-shell/AppContent.vue';
import AppShell from '@/components/app-shell/AppShell.vue';
import AppSidebar from '@/components/app-shell/AppSidebar.vue';
import AppSidebarHeader from '@/components/app-shell/AppSidebarHeader.vue';
import ImpersonationBanner from '@/components/app-shell/ImpersonationBanner.vue';
import { Toaster } from '@/components/ui/sonner';
import type { BreadcrumbItem } from '@/types';

type Props = {
    breadcrumbs?: BreadcrumbItem[];
};

withDefaults(defineProps<Props>(), {
    breadcrumbs: () => [],
});
</script>

<template>
    <AppShell variant="sidebar">
        <AppSidebar />
        <AppContent variant="sidebar" class="overflow-x-hidden">
            <ImpersonationBanner />
            <AppSidebarHeader :breadcrumbs="breadcrumbs" />
            <slot />
        </AppContent>
        <Toaster />
    </AppShell>
</template>
