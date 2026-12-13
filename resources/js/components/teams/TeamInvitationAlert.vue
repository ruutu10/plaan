<script setup lang="ts">
import R10Notice from '@/components/r10/R10Notice.vue';
import type { TeamInvitationContext } from '@/types';

type Props = {
    invitation: TeamInvitationContext;
    action: 'login' | 'register';
};

defineProps<Props>();
</script>

<template>
    <div data-test="team-invitation-alert">
        <!-- `busy` spins its marker, so the still navy panel reads better here. -->
        <R10Notice tone="success">
            <template v-if="action === 'login'">
                {{
                    $t('teams.invitationAlert.login', {
                        team: invitation.teamName,
                    })
                }}
            </template>
            <template v-else>
                {{
                    $t('teams.invitationAlert.register', {
                        team: invitation.teamName,
                    })
                }}
            </template>
        </R10Notice>
    </div>
</template>
