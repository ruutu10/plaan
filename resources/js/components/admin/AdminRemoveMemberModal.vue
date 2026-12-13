<script setup lang="ts">
import { computed } from 'vue';
import R10ConfirmDelete from '@/components/r10/R10ConfirmDelete.vue';
import { destroy } from '@/routes/api/teams/members';
import type { ManagedTeamMember } from '@/types';

const props = defineProps<{
    teamId: number;
    member: ManagedTeamMember | null;
}>();

const emit = defineEmits<{ removed: [] }>();

const open = defineModel<boolean>('open', { required: true });

const action = computed(() =>
    props.member ? destroy([props.teamId, props.member.id]) : null,
);
</script>

<template>
    <R10ConfirmDelete
        v-model:open="open"
        :title="$t('teams.removeMember.title')"
        :action="action"
        :confirm-label="$t('common.actions.remove')"
        :success-toast="$t('admin.removeMember.removed')"
        :error-toast="$t('admin.removeMember.failed')"
        test-id-prefix="remove-member"
        @deleted="emit('removed')"
    >
        <template #description>
            {{ $t('teams.removeMember.confirm', { name: member?.name }) }}
        </template>
    </R10ConfirmDelete>
</template>
