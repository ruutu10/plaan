<script setup lang="ts">
import { computed } from 'vue';
import R10ConfirmVisit from '@/components/r10/R10ConfirmVisit.vue';
import { destroy as destroyInvitation } from '@/routes/teams/invitations';
import type { Team, TeamInvitation } from '@/types';

const props = defineProps<{ team: Team; invitation: TeamInvitation | null }>();

const open = defineModel<boolean>('open', { required: true });

const action = computed(() =>
    props.invitation
        ? destroyInvitation([props.team.slug, props.invitation.code])
        : null,
);
</script>

<template>
    <R10ConfirmVisit
        v-model:open="open"
        :title="$t('teams.cancelInvitation.title')"
        :confirm-label="$t('teams.cancelInvitation.title')"
        :cancel-label="$t('teams.cancelInvitation.keep')"
        :action="action"
        test-id="cancel-invitation-confirm"
    >
        <template #description>
            <i18n-t keypath="teams.cancelInvitation.confirm" tag="span">
                <template #email>
                    <strong>{{ invitation?.email }}</strong>
                </template>
            </i18n-t>
        </template>
    </R10ConfirmVisit>
</template>
