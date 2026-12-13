<script setup lang="ts">
import { Head, router, usePage } from '@inertiajs/vue3';
import { FileClock, MapPin, Plus } from '@lucide/vue';
import { computed, ref } from 'vue';
import PerformanceModal from '@/components/performances/PerformanceModal.vue';
import R10Button from '@/components/r10/R10Button.vue';
import R10Page from '@/components/r10/R10Page.vue';
import R10Pill from '@/components/r10/R10Pill.vue';
import R10RevealToggle from '@/components/r10/R10RevealToggle.vue';
import R10Table from '@/components/r10/R10Table.vue';
import StepHeader from '@/components/r10/StepHeader.vue';
import type { ListingColumn } from '@/composables/useListingTable';
import { instantSortValue } from '@/composables/useListingTable';
import { formatLocalDate, formatLocalTime } from '@/lib/date';
import { t } from '@/lib/i18n';
import {
    performanceStatusLabel,
    performanceStatusRank,
} from '@/lib/performanceStatus';
import { index } from '@/routes/admin/performances';
import type {
    AdminPerformanceRow,
    FormatOption,
    FormatTeamOption,
} from '@/types';

const props = defineProps<{
    performances: AdminPerformanceRow[];
    /** Offered only to whoever may add a performance to any format — see below. */
    formats: FormatOption[];
    teams: FormatTeamOption[];
}>();

const page = usePage();

const performanceModalOpen = ref(false);

function reloadPerformances(): void {
    router.reload({ only: ['performances'] });
}

// Reading the whole bill and correcting a night on it are separate rights: the
// house's own people follow every performance here, but only the crew may add
// one or correct any of them.
const canEditEveryPerformance = computed(
    () => page.props.auth?.can?.manageAllPerformances === true,
);

/**
 * The row leads straight to the performance's own page — for whoever the server
 * says may open it: the crew, the group that plays it, and the night's staff.
 */
function performanceHref(performance: AdminPerformanceRow): string | null {
    return performance.performanceUrl;
}

/**
 * Whether the archived performances are in the table. Off to begin with: an
 * archived night has been played, so it no longer needs anybody's attention.
 */
const showArchived = ref(false);

const archivedCount = computed(
    () =>
        props.performances.filter(
            (performance) => performance.status === 'archived',
        ).length,
);

const rows = computed(() =>
    showArchived.value
        ? props.performances
        : props.performances.filter(
              (performance) => performance.status !== 'archived',
          ),
);

function planLabel(performance: AdminPerformanceRow): string {
    return performance.hasSentTechnicalPlan
        ? t('admin.performances.planSent')
        : t('admin.performances.planMissing');
}

const columns: ListingColumn<AdminPerformanceRow>[] = [
    {
        id: 'startsAt',
        label: t('admin.performances.columns.startsAt'),
        sortBy: (performance) => instantSortValue(performance.startsAt),
    },
    {
        id: 'format',
        label: t('admin.performances.columns.format'),
        sortBy: (performance) => performance.formatName,
        searchBy: (performance) => performance.formatName,
        filterBy: (performance) => performance.formatName,
    },
    {
        id: 'act',
        label: t('admin.performances.columns.act'),
        class: 'hidden lg:table-cell',
        sortBy: (performance) => performance.title ?? performance.teamName,
        searchBy: (performance) => [
            performance.title,
            performance.teamName,
            performance.location,
        ],
    },
    {
        id: 'technicians',
        label: t('admin.performances.columns.technician'),
        class: 'hidden lg:table-cell',
        searchBy: (performance) => performance.technicians,
    },
    {
        id: 'status',
        label: t('admin.performances.columns.status'),
        sortBy: (performance) => performanceStatusRank(performance.status),
        filterBy: (performance) => performanceStatusLabel(performance.status),
    },
    {
        id: 'plan',
        label: t('admin.performances.columns.plan'),
        sortBy: (performance) => (performance.hasSentTechnicalPlan ? 1 : 0),
        filterBy: planLabel,
    },
];

const lead = computed(() =>
    canEditEveryPerformance.value
        ? t('admin.performances.leadEditable')
        : t('admin.performances.leadReadOnly'),
);

// Saying nothing has been entered while the checkbox beside it counts out the
// archived nights would read as a fault, so the hidden ones answer for themselves.
const emptyText = computed(() =>
    props.performances.length > 0
        ? t('admin.performances.allArchived')
        : t('admin.performances.empty'),
);

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: t('nav.performances'),
                href: index(),
            },
        ],
    },
});
</script>

<template>
    <Head :title="$t('nav.performances')" />

    <R10Page>
        <div class="flex flex-wrap items-start justify-between gap-4">
            <StepHeader
                :eyebrow="$t('admin.eyebrow')"
                :title="$t('nav.performances')"
                :lead="lead"
            />

            <R10Button
                v-if="canEditEveryPerformance"
                data-test="add-performance-button"
                :disabled="formats.length === 0"
                @click="performanceModalOpen = true"
            >
                <Plus class="h-4 w-4" />
                {{ $t('performances.new') }}
            </R10Button>
        </div>

        <R10Table
            :columns="columns"
            :rows="rows"
            :row-href="performanceHref"
            row-test-id="admin-performance-row"
            :empty-text="emptyText"
            :search-placeholder="$t('admin.performances.searchPlaceholder')"
            :no-matches-text="$t('admin.performances.noMatches')"
            :error-text="$t('admin.performances.error')"
        >
            <template v-if="archivedCount > 0" #toolbar>
                <R10RevealToggle
                    v-model="showArchived"
                    :label="$t('performances.archivedToggle')"
                    :count="archivedCount"
                    data-test="toggle-archived-performances"
                />
            </template>

            <template #row="{ row: performance }">
                <td
                    class="px-5 py-4 align-top font-medium whitespace-nowrap text-r10-ink"
                >
                    {{ formatLocalDate(performance.startsAt) }}<br />
                    <span class="text-r10-grey-500">
                        {{ formatLocalTime(performance.startsAt) }}
                    </span>
                </td>
                <td class="px-5 py-4 align-top">
                    <span
                        class="font-r10-display text-base font-semibold text-r10-ink"
                    >
                        {{ performance.formatName }}
                    </span>
                </td>
                <td class="hidden px-5 py-4 align-top lg:table-cell">
                    <span
                        v-if="performance.title"
                        class="block text-r10-ink"
                        data-test="admin-performance-title"
                    >
                        {{ performance.title }}
                    </span>
                    <span
                        class="block text-r10-grey-500"
                        data-test="admin-performance-team"
                    >
                        {{ performance.teamName ?? '—' }}
                    </span>
                    <span
                        v-if="performance.location"
                        class="mt-0.5 flex items-center gap-1 text-xs text-r10-grey-500"
                        data-test="admin-performance-location"
                    >
                        <MapPin class="h-3 w-3 shrink-0" />
                        {{ performance.location }}
                    </span>
                </td>
                <td
                    class="hidden px-5 py-4 align-top lg:table-cell"
                    data-test="admin-performance-technicians"
                >
                    {{
                        performance.technicians.length > 0
                            ? performance.technicians.join(', ')
                            : '—'
                    }}
                </td>
                <td class="px-5 py-4 align-top whitespace-nowrap">
                    <R10Pill
                        v-if="performance.status === 'draft'"
                        tone="accent"
                        data-test="admin-performance-draft-badge"
                        :title="$t('performances.draftHint')"
                        class="border-transparent"
                    >
                        <FileClock class="h-3.5 w-3.5" />
                        {{ performanceStatusLabel(performance.status) }}
                    </R10Pill>
                    <span
                        v-else
                        class="font-r10-body text-[11px] font-bold tracking-[0.08em] text-r10-grey-500 uppercase"
                        data-test="admin-performance-status-label"
                    >
                        {{ performanceStatusLabel(performance.status) }}
                    </span>
                </td>
                <td class="px-5 py-4 align-top whitespace-nowrap">
                    <R10Pill
                        :tone="
                            performance.hasSentTechnicalPlan
                                ? 'success'
                                : 'danger'
                        "
                        data-test="admin-performance-plan-badge"
                    >
                        {{ planLabel(performance) }}
                    </R10Pill>
                </td>
            </template>
        </R10Table>

        <PerformanceModal
            v-if="canEditEveryPerformance"
            v-model:open="performanceModalOpen"
            :format-id="null"
            :performance="null"
            :teams="teams"
            :formats="formats"
            @saved="reloadPerformances"
        />
    </R10Page>
</template>
