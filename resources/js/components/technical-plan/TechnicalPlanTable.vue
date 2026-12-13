<script setup lang="ts">
/**
 * The listing of technical plans: what is staged, by whom and when, how far
 * the plan has got, and the way into each. Shared by the plans overview and a
 * performance's own page, so a plan reads the same wherever it is listed.
 *
 * `rows` is null until the first response lands — see {@link R10Table}.
 */
import { ExternalLink } from '@lucide/vue';
import R10Button from '@/components/r10/R10Button.vue';
import R10Pill from '@/components/r10/R10Pill.vue';
import R10Table from '@/components/r10/R10Table.vue';
import type { ListingColumn } from '@/composables/useListingTable';
import { instantSortValue } from '@/composables/useListingTable';
import { formatLocalDate, formatLocalTime } from '@/lib/date';
import { t } from '@/lib/i18n';
import { statusTone } from '@/lib/technical-plan/presentPlan';
import { show } from '@/routes/technical-plans';
import type { AdminPlanRow } from '@/types/technicalPlan';

withDefaults(
    defineProps<{
        rows: AdminPlanRow[] | null;
        emptyText: string;
        /**
         * Whether the table offers its search box and filters. The overview
         * does; a single performance's handful of plans needs only sorting.
         */
        narrowable?: boolean;
    }>(),
    { narrowable: false },
);

const columns: ListingColumn<AdminPlanRow>[] = [
    {
        id: 'format',
        label: t('performances.performance'),
        sortBy: (plan) => plan.formatName,
        searchBy: (plan) => [plan.formatName, plan.performanceTitle],
        filterBy: (plan) => plan.formatName,
    },
    {
        id: 'team',
        label: t('teams.edit.eyebrow'),
        sortBy: (plan) => plan.teamName,
        searchBy: (plan) => plan.teamName,
        filterBy: (plan) => plan.teamName,
    },
    {
        id: 'startsAt',
        label: t('performances.fields.date'),
        sortBy: (plan) => instantSortValue(plan.performanceStartsAt),
    },
    {
        id: 'submittedBy',
        label: t('technicalPlan.table.columns.submittedBy'),
        sortBy: (plan) => plan.submittedBy,
        searchBy: (plan) => [plan.submittedBy, plan.submittedByEmail],
    },
    {
        id: 'technicians',
        label: t('admin.performances.columns.technician'),
        searchBy: (plan) => plan.technicians,
        filterBy: (plan) => plan.technicians,
    },
    {
        id: 'status',
        label: t('technicalPlan.table.columns.status'),
        sortBy: (plan) => plan.statusLabel,
        filterBy: (plan) => plan.statusLabel,
    },
    {
        id: 'revision',
        label: t('technicalPlan.table.columns.revision'),
        sortBy: (plan) => plan.revision,
    },
    { label: t('common.table.actions'), align: 'right', srOnly: true },
];
</script>

<template>
    <R10Table
        :columns="columns"
        :rows="rows"
        :narrowable="narrowable"
        :row-href="(plan) => show(plan.token).url"
        row-test-id="technical-plan-row"
        :empty-text="emptyText"
        :search-placeholder="$t('technicalPlan.table.searchPlaceholder')"
        :no-matches-text="$t('technicalPlan.table.noMatches')"
        :error-text="$t('technicalPlan.table.error')"
    >
        <template v-if="$slots.toolbar" #toolbar>
            <slot name="toolbar" />
        </template>

        <template #row="{ row: plan }">
            <td class="px-5 py-4 align-top">
                <span
                    class="font-r10-display text-base font-semibold text-r10-ink"
                >
                    {{ plan.formatName ?? $t('technicalPlan.untitled') }}
                </span>
            </td>
            <td class="px-5 py-4 align-top text-r10-grey-500">
                {{ plan.teamName ?? '—' }}
            </td>
            <td class="px-5 py-4 align-top whitespace-nowrap">
                {{ formatLocalDate(plan.performanceStartsAt) }}
                {{ formatLocalTime(plan.performanceStartsAt) }}
            </td>
            <td class="px-5 py-4 align-top">
                <span class="block text-r10-ink">
                    {{ plan.submittedBy ?? '—' }}
                </span>
                <span
                    v-if="plan.submittedByEmail"
                    class="mt-0.5 block text-[13px] text-r10-grey-500"
                >
                    {{ plan.submittedByEmail }}
                </span>
            </td>
            <td
                class="px-5 py-4 align-top"
                data-test="technical-plan-technicians"
            >
                {{
                    plan.technicians.length > 0
                        ? plan.technicians.join(', ')
                        : '—'
                }}
            </td>
            <td class="px-5 py-4 align-top">
                <R10Pill :tone="statusTone(plan.status)" size="md">
                    {{ plan.statusLabel }}
                </R10Pill>
                <span
                    class="mt-1 block text-[13px] whitespace-nowrap text-r10-grey-500"
                    data-test="technical-plan-approved-at"
                >
                    {{
                        plan.approvedAt
                            ? $t('technicalPlan.table.approvedAt', {
                                  date: formatLocalDate(plan.approvedAt),
                              })
                            : $t('technicalPlan.table.notApproved')
                    }}
                </span>
            </td>
            <td
                class="px-5 py-4 align-top text-r10-grey-500"
                data-test="technical-plan-revision"
            >
                {{ plan.revision }}
            </td>
            <td class="px-5 py-4 text-right align-top">
                <div class="flex justify-end gap-2">
                    <R10Button
                        variant="outline"
                        size="sm"
                        external
                        :href="plan.url"
                        target="_blank"
                        rel="noopener"
                        data-test="technical-plan-link"
                        class="px-4 py-2"
                    >
                        {{ $t('common.actions.open') }}
                        <ExternalLink class="h-3.5 w-3.5" />
                    </R10Button>
                </div>
            </td>
        </template>
    </R10Table>
</template>
