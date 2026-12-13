<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import { TriangleAlert } from '@lucide/vue';
import { computed } from 'vue';

const page = usePage();
const environment = computed(() => page.props.appEnvironment);
const isProduction = computed(() => environment.value === 'production');
</script>

<template>
    <div
        v-if="!isProduction"
        role="status"
        class="flex shrink-0 items-center gap-1.5 rounded-md border border-amber-300 bg-amber-100 px-2.5 py-1 text-xs font-semibold tracking-wide text-amber-900 uppercase dark:border-amber-700 dark:bg-amber-950 dark:text-amber-200"
    >
        <TriangleAlert class="size-3.5" />
        <span>{{ $t('nav.environment', { environment }) }}</span>
    </div>
</template>
