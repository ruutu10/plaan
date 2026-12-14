<script setup lang="ts">
import { computed } from 'vue';
import R10ConfirmVisit from '@/components/r10/R10ConfirmVisit.vue';
import { leave as leaveTeamAction } from '@/routes/teams';
import type { Team } from '@/types';

const props = defineProps<{ team: Team | null }>();

const open = defineModel<boolean>('open', { required: true });

const action = computed(() =>
    props.team ? leaveTeamAction(props.team.slug) : null,
);
</script>

<template>
    <R10ConfirmVisit
        v-model:open="open"
        :title="$t('teams.leave.title')"
        :confirm-label="$t('common.actions.leave')"
        :action="action"
        test-id="leave-team-confirm"
    >
        <template #description>
            <i18n-t keypath="teams.leave.confirm" tag="span">
                <template #team>
                    <strong>{{ team?.name }}</strong>
                </template>
            </i18n-t>
        </template>
    </R10ConfirmVisit>
</template>
