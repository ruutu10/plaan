<script setup lang="ts">
import { computed } from 'vue';
import R10ConfirmDelete from '@/components/r10/R10ConfirmDelete.vue';
import { destroy } from '@/routes/api/formats/performances/staff';
import type { PerformanceStaffMember } from '@/types';

/**
 * Take one hand-added job off a performance's staff. The import's own rows are
 * never offered here — they are the card's to say.
 */
const props = defineProps<{
    formatId: number;
    performanceId: number;
    member: PerformanceStaffMember | null;
}>();

const emit = defineEmits<{ removed: [] }>();

const open = defineModel<boolean>('open', { required: true });

const action = computed(() =>
    props.member
        ? destroy([
              props.formatId,
              props.performanceId,
              props.member.staffingId,
          ])
        : null,
);
</script>

<template>
    <R10ConfirmDelete
        v-model:open="open"
        :title="$t('performances.staff.remove.title')"
        :action="action"
        :confirm-label="$t('common.actions.remove')"
        :success-toast="$t('performances.staff.remove.removed')"
        :error-toast="$t('admin.removeMember.failed')"
        test-id-prefix="remove-staff"
        @deleted="emit('removed')"
    >
        <template #description>
            {{
                $t('performances.staff.remove.confirm', {
                    name: member?.name,
                    role: member?.roleLabel,
                })
            }}
        </template>
    </R10ConfirmDelete>
</template>
