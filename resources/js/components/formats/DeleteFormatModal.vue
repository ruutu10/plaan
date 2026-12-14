<script setup lang="ts">
import { computed, ref, watch } from 'vue';
import PlankaReimportField from '@/components/planka-import/PlankaReimportField.vue';
import R10ConfirmDelete from '@/components/r10/R10ConfirmDelete.vue';
import { destroy } from '@/routes/api/formats';
import type { Format } from '@/types';

const props = defineProps<{ format: Format | null }>();

const emit = defineEmits<{ deleted: [] }>();

const open = defineModel<boolean>('open', { required: true });

/** Put aside rather than wiped — see {@see PlankaReimportField}. */
const keepDeleted = ref(true);

// The dialog is mounted with the page, not with the row, so the choice is put
// back to its default every time it is opened: a wipe asked for once must not
// still be asked for on the next format the user reaches for.
watch(open, (isOpen) => {
    if (isOpen) {
        keepDeleted.value = true;
    }
});

const action = computed(() =>
    props.format
        ? destroy(props.format.id, { query: { force: !keepDeleted.value } })
        : null,
);

const performanceCount = computed(() => props.format?.performanceCount ?? 0);
</script>

<template>
    <R10ConfirmDelete
        v-model:open="open"
        :title="$t('formats.delete.title')"
        :action="action"
        :success-toast="$t('formats.delete.deleted')"
        test-id-prefix="format-delete"
        @deleted="emit('deleted')"
    >
        <template #description>
            {{ $t('formats.delete.confirm', { format: format?.name }) }}
            {{
                keepDeleted
                    ? $t('formats.delete.softDeleted')
                    : $t('formats.delete.forceDeleted')
            }}
        </template>

        <template v-if="performanceCount > 0 || !keepDeleted" #warning>
            {{
                keepDeleted
                    ? $t('formats.delete.performancesSoft', {
                          count: performanceCount,
                      })
                    : $t('formats.delete.performancesForce', {
                          count: performanceCount,
                      })
            }}
        </template>

        <PlankaReimportField v-model="keepDeleted" />
    </R10ConfirmDelete>
</template>
