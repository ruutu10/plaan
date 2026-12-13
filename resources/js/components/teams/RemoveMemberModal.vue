<script setup lang="ts">
import { computed } from 'vue';
import R10ConfirmVisit from '@/components/r10/R10ConfirmVisit.vue';
import { destroy as destroyMember } from '@/routes/teams/members';
import type { Team, TeamMember } from '@/types';

const props = defineProps<{ team: Team; member: TeamMember | null }>();

const open = defineModel<boolean>('open', { required: true });

const action = computed(() =>
    props.member ? destroyMember([props.team.slug, props.member.id]) : null,
);
</script>

<template>
    <R10ConfirmVisit
        v-model:open="open"
        :title="$t('teams.removeMember.title')"
        :confirm-label="$t('common.actions.remove')"
        :action="action"
        test-id="remove-member-confirm"
    >
        <template #description>
            <i18n-t keypath="teams.removeMember.confirm" tag="span">
                <template #name>
                    <strong>{{ member?.name }}</strong>
                </template>
            </i18n-t>
        </template>
    </R10ConfirmVisit>
</template>
