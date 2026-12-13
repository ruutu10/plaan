<script setup lang="ts">
import { computed } from 'vue';
import R10ConfirmDelete from '@/components/r10/R10ConfirmDelete.vue';
import { destroy } from '@/routes/api/teams';
import type { ManagedTeam } from '@/types';

const props = defineProps<{ team: ManagedTeam | null }>();

const emit = defineEmits<{ deleted: [] }>();

const open = defineModel<boolean>('open', { required: true });

const action = computed(() => (props.team ? destroy(props.team.id) : null));

const memberCount = computed(() => props.team?.memberCount ?? 0);
const formatCount = computed(() => props.team?.formatCount ?? 0);
</script>

<template>
    <R10ConfirmDelete
        v-model:open="open"
        :title="$t('teams.delete.title')"
        :action="action"
        :success-toast="$t('admin.deleteTeam.deleted')"
        test-id-prefix="team-delete"
        @deleted="emit('deleted')"
    >
        <template #description>
            {{ $t('admin.deleteTeam.confirm', { team: team?.name }) }}
        </template>

        <template v-if="memberCount > 0 || formatCount > 0" #warning>
            {{
                $t('admin.deleteTeam.warning', {
                    members: memberCount,
                    formats: formatCount,
                })
            }}
        </template>
    </R10ConfirmDelete>
</template>
