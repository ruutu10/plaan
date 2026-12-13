<script setup lang="ts">
import { Link, router, usePage } from '@inertiajs/vue3';
import { VenetianMask } from '@lucide/vue';
import { computed } from 'vue';
import { destroy as stopImpersonating } from '@/routes/impersonation';

/**
 * Shown on every page while a developer is acting as somebody else, so they
 * never forget whose account they are writing with — and can get back to
 * their own in one click.
 */
const page = usePage();
const impersonator = computed(() => page.props.auth.impersonator);
const user = computed(() => page.props.auth.user);
</script>

<template>
    <div
        v-if="impersonator && user"
        role="status"
        data-test="impersonation-banner"
        class="flex w-full flex-wrap items-center justify-center gap-x-4 gap-y-1 bg-r10-orange px-4 py-2 font-r10-body text-sm font-semibold text-r10-navy"
    >
        <span class="flex items-center gap-2">
            <VenetianMask class="size-4 shrink-0" />
            <i18n-t keypath="nav.impersonating" tag="span">
                <template #name>
                    <strong>{{ user.name }}</strong>
                </template>
            </i18n-t>
        </span>
        <Link
            :href="stopImpersonating()"
            as="button"
            data-test="stop-impersonating-button"
            class="cursor-pointer rounded-full bg-r10-navy px-3 py-1 text-xs font-bold tracking-[0.06em] text-white uppercase transition hover:bg-r10-navy/85"
            @click="() => router.flushAll()"
        >
            {{ $t('nav.stopImpersonating', { name: impersonator.name }) }}
        </Link>
    </div>
</template>
