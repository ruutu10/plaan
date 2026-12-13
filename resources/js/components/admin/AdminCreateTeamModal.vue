<script setup lang="ts">
import { useHttp } from '@inertiajs/vue3';
import { toast } from 'vue-sonner';
import R10FormDialog from '@/components/r10/R10FormDialog.vue';
import R10Input from '@/components/r10/R10Input.vue';
import { t } from '@/lib/i18n';
import { store } from '@/routes/api/teams';
import type { ManagedTeam, ManagedTeamFormData } from '@/types';

const emit = defineEmits<{ created: [team: ManagedTeam] }>();

const open = defineModel<boolean>('open', { required: true });

const form = useHttp<ManagedTeamFormData>({ name: '' });

async function save(): Promise<void> {
    try {
        const { data } = (await form.submit(store())) as { data: ManagedTeam };

        emit('created', data);
        open.value = false;

        toast.success(t('admin.createTeam.created'));
    } catch {
        // A refused save leaves its field errors on the form; anything else is
        // shown as a plain failure rather than passed on as a broken promise.
        if (!form.hasErrors) {
            toast.error(t('admin.createTeam.failed'));
        }
    }
}
</script>

<template>
    <R10FormDialog
        v-model:open="open"
        :title="$t('teams.create.title')"
        :description="$t('admin.createTeam.description')"
        :submit-label="$t('admin.createTeam.submit')"
        :processing="form.processing"
        test-id-prefix="create-team"
        @opened="form.resetAndClearErrors()"
        @submit="save"
    >
        <R10Input
            v-model="form.name"
            :label="$t('common.fields.name')"
            required
            :placeholder="$t('teams.fields.name')"
            :error="form.errors.name"
            error-test-id="create-team-name-error"
        />
    </R10FormDialog>
</template>
