<script setup lang="ts">
import { useHttp } from '@inertiajs/vue3';
import { toast } from 'vue-sonner';
import R10FormDialog from '@/components/r10/R10FormDialog.vue';
import R10Input from '@/components/r10/R10Input.vue';
import { t } from '@/lib/i18n';
import { store } from '@/routes/api/users';
import type { ManagedUser, NewManagedUserFormData } from '@/types';

const emit = defineEmits<{ created: [user: ManagedUser] }>();

const open = defineModel<boolean>('open', { required: true });

const form = useHttp<NewManagedUserFormData>({
    email: '',
    sendWelcome: true,
});

async function save(): Promise<void> {
    try {
        const { data } = (await form.submit(store())) as { data: ManagedUser };

        emit('created', data);
        open.value = false;

        toast.success(
            form.sendWelcome
                ? t('admin.createUser.createdWithWelcome', {
                      email: data.email,
                  })
                : t('admin.createUser.createdWithoutWelcome'),
        );
    } catch {
        // A refused save leaves its field errors on the form; anything else is
        // shown as a plain failure rather than passed on as a broken promise.
        if (!form.hasErrors) {
            toast.error(t('admin.createUser.failed'));
        }
    }
}
</script>

<template>
    <R10FormDialog
        v-model:open="open"
        :title="$t('admin.createUser.title')"
        :description="$t('admin.createUser.description')"
        :submit-label="$t('admin.createUser.submit')"
        :processing="form.processing"
        test-id-prefix="create-user"
        @opened="form.resetAndClearErrors()"
        @submit="save"
    >
        <R10Input
            v-model="form.email"
            :label="$t('common.fields.email')"
            type="email"
            required
            :placeholder="$t('common.fields.emailPlaceholder')"
            :error="form.errors.email"
            error-test-id="create-user-email-error"
        />

        <label
            class="flex cursor-pointer items-start gap-3 rounded-lg border-2 border-r10-grey-200 bg-white p-4"
        >
            <input
                v-model="form.sendWelcome"
                type="checkbox"
                data-test="create-user-send-welcome"
                class="mt-0.5 h-4 w-4 shrink-0 cursor-pointer accent-r10-orange"
            />
            <span class="flex flex-col gap-0.5">
                <span class="text-sm font-bold text-r10-ink">
                    {{ $t('admin.createUser.sendWelcome') }}
                </span>
                <span class="text-[13px] text-r10-grey-500">
                    {{ $t('admin.createUser.sendWelcomeHint') }}
                </span>
            </span>
        </label>
    </R10FormDialog>
</template>
