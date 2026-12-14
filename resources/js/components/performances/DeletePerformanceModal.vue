<script setup lang="ts">
import { computed, ref, watch } from 'vue';
import PlankaReimportField from '@/components/planka-import/PlankaReimportField.vue';
import R10ConfirmDelete from '@/components/r10/R10ConfirmDelete.vue';
import { formatLocalDate } from '@/lib/date';
import { destroy } from '@/routes/api/formats/performances';
import type { Performance } from '@/types';

const props = defineProps<{
    formatId: number;
    performance: Performance | null;
}>();

const emit = defineEmits<{ deleted: [] }>();

const open = defineModel<boolean>('open', { required: true });

/** Put aside rather than wiped — see {@see PlankaReimportField}. */
const keepDeleted = ref(true);

// Put back to its default every time the dialog opens: the dialog is mounted
// with the page, not with the row, so a wipe asked for once must not still be
// asked for on the next performance the user reaches for.
watch(open, (isOpen) => {
    if (isOpen) {
        keepDeleted.value = true;
    }
});

const action = computed(() =>
    props.performance
        ? destroy([props.formatId, props.performance.id], {
              query: { force: !keepDeleted.value },
          })
        : null,
);

const planCount = computed(() => props.performance?.technicalPlanCount ?? 0);
</script>

<template>
    <R10ConfirmDelete
        v-model:open="open"
        :title="$t('performances.delete.title')"
        :action="action"
        :success-toast="$t('performances.delete.deleted')"
        test-id-prefix="performance-delete"
        @deleted="emit('deleted')"
    >
        <template #description>
            {{
                $t('performances.delete.confirm', {
                    date: formatLocalDate(performance?.startsAt),
                })
            }}
        </template>

        <template v-if="planCount > 0" #warning>
            {{
                keepDeleted
                    ? $t('performances.delete.plansSoft', { count: planCount })
                    : $t('performances.delete.plansForce', { count: planCount })
            }}
        </template>

        <PlankaReimportField v-model="keepDeleted" />
    </R10ConfirmDelete>
</template>
