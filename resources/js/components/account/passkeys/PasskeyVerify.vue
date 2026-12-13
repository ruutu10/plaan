<script setup lang="ts">
import type { UrlMethodPair } from '@inertiajs/core';
import { router } from '@inertiajs/vue3';
import { usePasskeyVerify } from '@laravel/passkeys/vue';
import { KeyRound } from '@lucide/vue';
import InputError from '@/components/common/InputError.vue';
import R10Button from '@/components/r10/R10Button.vue';
import { Separator } from '@/components/ui/separator';
import { Spinner } from '@/components/ui/spinner';
import { dashboard } from '@/routes';

type Props = {
    routes?: {
        options: UrlMethodPair;
        submit: UrlMethodPair;
    };
    label?: string;
    loadingLabel?: string;
    separator?: string;
};

const props = defineProps<Props>();

const { verify, isLoading, error, isSupported } = usePasskeyVerify({
    ...(props.routes
        ? {
              routes: {
                  options: props.routes.options.url,
                  submit: props.routes.submit.url,
              },
          }
        : {}),
    onSuccess: (response) => {
        router.visit(response.redirect ?? dashboard().url);
    },
});
</script>

<template>
    <div v-if="isSupported || $slots.alternatives">
        <div class="grid gap-2">
            <template v-if="isSupported">
                <R10Button
                    type="button"
                    variant="outline"
                    class="w-full"
                    @click="verify"
                    :disabled="isLoading"
                >
                    <Spinner v-if="isLoading" />
                    <KeyRound v-else class="h-4 w-4" />
                    {{
                        isLoading
                            ? (props.loadingLabel ??
                              $t('account.passkeys.verifying'))
                            : (props.label ?? $t('account.passkeys.login'))
                    }}
                </R10Button>

                <div v-if="error" class="text-center">
                    <InputError :message="error" />
                </div>
            </template>

            <!-- Further ways to sign in, stacked under the passkey button. -->
            <slot name="alternatives" />
        </div>

        <div class="relative my-6">
            <div class="absolute inset-0 flex items-center">
                <Separator class="w-full" />
            </div>
            <div
                class="relative flex justify-center font-r10-body text-xs font-bold tracking-[0.08em] uppercase"
            >
                <span class="bg-white px-2 text-r10-grey-500">
                    {{ props.separator ?? $t('account.passkeys.orEmail') }}
                </span>
            </div>
        </div>
    </div>
</template>
