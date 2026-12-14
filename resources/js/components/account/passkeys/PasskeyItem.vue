<script setup lang="ts">
import { KeyRound, Trash2 } from '@lucide/vue';
import { ref } from 'vue';
import R10Button from '@/components/r10/R10Button.vue';
import R10Dialog from '@/components/r10/R10Dialog.vue';
import type { Passkey } from '@/types/auth';

const props = defineProps<{
    passkey: Passkey;
}>();

const emit = defineEmits<{
    remove: [id: number, onError: () => void];
}>();

const isDeleting = ref(false);
const confirmOpen = ref(false);

const handleDelete = () => {
    isDeleting.value = true;
    emit('remove', props.passkey.id, () => {
        isDeleting.value = false;
    });
};
</script>

<template>
    <div class="flex items-center justify-between border-b p-4 last:border-b-0">
        <div class="flex items-center gap-4">
            <div
                class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-muted"
            >
                <KeyRound class="h-5 w-5 text-muted-foreground" />
            </div>
            <div class="space-y-1">
                <div class="flex items-center gap-2.5">
                    <p class="font-medium tracking-tight">{{ passkey.name }}</p>
                    <span
                        v-if="passkey.authenticator"
                        class="inline-flex items-center gap-1 rounded-md bg-muted px-2 py-0.5 text-[11px] font-medium tracking-wide text-muted-foreground uppercase ring-1 ring-border ring-inset"
                    >
                        {{ passkey.authenticator }}
                    </span>
                </div>
                <p class="text-sm text-muted-foreground">
                    {{
                        $t('account.passkeys.added', {
                            when: passkey.created_at_diff,
                        })
                    }}
                    <template v-if="passkey.last_used_at_diff">
                        <span class="mx-1 text-muted-foreground/50">/</span>
                        {{
                            $t('account.passkeys.lastUsed', {
                                when: passkey.last_used_at_diff,
                            })
                        }}
                    </template>
                </p>
            </div>
        </div>

        <button
            type="button"
            :title="$t('account.passkeys.remove')"
            class="inline-flex cursor-pointer items-center justify-center rounded-full border-2 border-r10-grey-200 bg-white p-2 text-r10-grey-500 transition hover:border-r10-error hover:text-r10-error"
            @click="confirmOpen = true"
        >
            <Trash2 class="h-3.5 w-3.5" />
            <span class="sr-only">{{ $t('common.actions.remove') }}</span>
        </button>

        <R10Dialog
            v-model:open="confirmOpen"
            :title="$t('account.passkeys.remove')"
        >
            <template #description>
                {{
                    $t('account.passkeys.removeConfirm', { name: passkey.name })
                }}
            </template>

            <template #actions>
                <R10Button variant="outline" @click="confirmOpen = false">
                    {{ $t('common.actions.cancel') }}
                </R10Button>
                <R10Button
                    variant="danger"
                    :disabled="isDeleting"
                    @click="handleDelete"
                >
                    {{
                        isDeleting
                            ? $t('account.passkeys.removing')
                            : $t('account.passkeys.remove')
                    }}
                </R10Button>
            </template>
        </R10Dialog>
    </div>
</template>
