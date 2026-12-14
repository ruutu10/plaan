<script setup lang="ts">
import { usePasskeyRegister } from '@laravel/passkeys/vue';
import { ref } from 'vue';
import InputError from '@/components/common/InputError.vue';
import R10Button from '@/components/r10/R10Button.vue';
import R10Input from '@/components/r10/R10Input.vue';

const emit = defineEmits<{
    success: [];
}>();

const getDefaultPasskeyName = () => {
    const ua = navigator.userAgent;

    const browser = ['Chrome', 'Firefox', 'Safari', 'Edge', 'Opera'].find(
        (browser) => new RegExp(browser).test(ua),
    );

    const os = ['iPhone', 'iPad', 'Android', 'Mac', 'Windows'].find((os) =>
        new RegExp(os).test(ua),
    );

    return [browser, os].filter(Boolean).join(' on ') || '';
};

const name = ref(getDefaultPasskeyName());
const showForm = ref(false);

const { register, isLoading, error, isSupported } = usePasskeyRegister({
    onSuccess: () => {
        name.value = '';
        showForm.value = false;
        emit('success');
    },
});

const handleSubmit = async (event: Event) => {
    event.preventDefault();

    if (!name.value.trim()) {
        return;
    }

    await register(name.value);
};

const handleCancel = () => {
    showForm.value = false;
    name.value = '';
};
</script>

<template>
    <div v-if="!isSupported" class="text-sm text-muted-foreground">
        {{ $t('account.passkeys.unsupported') }}
    </div>

    <R10Button v-else-if="!showForm" variant="outline" @click="showForm = true">
        {{ $t('account.passkeys.add') }}
    </R10Button>

    <form
        v-else
        @submit="handleSubmit"
        class="space-y-4 rounded-lg border border-border bg-muted/50 p-4"
    >
        <R10Input
            id="passkey-name"
            v-model="name"
            :label="$t('account.passkeys.nameLabel')"
            :hint="$t('account.passkeys.nameHint')"
            :placeholder="$t('account.passkeys.namePlaceholder')"
            autofocus
        />

        <InputError v-if="error" :message="error" />

        <div class="flex gap-2">
            <R10Button type="submit" :disabled="isLoading || !name.trim()">
                {{
                    isLoading
                        ? $t('account.passkeys.registering')
                        : $t('account.passkeys.register')
                }}
            </R10Button>
            <R10Button type="button" variant="outline" @click="handleCancel">
                {{ $t('common.actions.cancel') }}
            </R10Button>
        </div>
    </form>
</template>
