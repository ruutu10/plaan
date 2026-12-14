<script setup lang="ts">
import type { UrlMethodPair } from '@inertiajs/core';
import { Head, useHttp } from '@inertiajs/vue3';
import {
    ExternalLink,
    FileClock,
    MapPin,
    Plus,
    Sparkles,
    Trash2,
} from '@lucide/vue';
import { ref } from 'vue';
import { toast } from 'vue-sonner';
import FormatFormFields from '@/components/formats/FormatFormFields.vue';
import DeletePerformanceModal from '@/components/performances/DeletePerformanceModal.vue';
import PerformanceModal from '@/components/performances/PerformanceModal.vue';
import ClaudeReasoningLogModal from '@/components/planka-import/ClaudeReasoningLogModal.vue';
import RecordOriginFields from '@/components/planka-import/RecordOriginFields.vue';
import R10BackLink from '@/components/r10/R10BackLink.vue';
import R10Button from '@/components/r10/R10Button.vue';
import R10Page from '@/components/r10/R10Page.vue';
import R10Pill from '@/components/r10/R10Pill.vue';
import R10SectionHeader from '@/components/r10/R10SectionHeader.vue';
import R10Table from '@/components/r10/R10Table.vue';
import StepHeader from '@/components/r10/StepHeader.vue';
import type { ListingColumn } from '@/composables/useListingTable';
import { instantSortValue } from '@/composables/useListingTable';
import { useResource } from '@/composables/useResource';
import { useTrailingCrumb } from '@/composables/useTrailingCrumb';
import { formatLocalDate, formatLocalTime } from '@/lib/date';
import { t } from '@/lib/i18n';
import {
    performanceStatusLabel,
    performanceStatusRank,
} from '@/lib/performanceStatus';
import { show as formatApi, update } from '@/routes/api/formats';
import {
    claudeLogs as reasoningLogsApi,
    index as performancesApi,
} from '@/routes/api/formats/performances';
import { edit, index } from '@/routes/formats';
import { show as performancePage } from '@/routes/formats/performances';
import type {
    Format,
    FormatFormData,
    FormatTeamOption,
    Performance,
} from '@/types';

const props = defineProps<{ formatId: number }>();

const teams = ref<FormatTeamOption[]>([]);
/** The groups a performance may be handed to; wider than the format's own. */
const performanceTeams = ref<FormatTeamOption[]>([]);

/**
 * Whether the user may correct the format itself. A group that only plays a
 * performance on this evening reaches the page to correct its own slot and
 * finds the format's own details read-only.
 */
const canEditFormat = ref(true);

const performanceModalOpen = ref(false);
const deleteModalOpen = ref(false);
/** The performance a delete or a reasoning-log dialog is working on. */
const chosenPerformance = ref<Performance | null>(null);
/** Where the log dialog reads from; null until a button is pressed. */
const chosenLogSource = ref<UrlMethodPair | null>(null);
const logOpen = ref(false);

const loader = useHttp();
const performanceLoader = useHttp();

/**
 * Stand-ins for the form's fields while it loads, in their own order and
 * proportions: group, name, description, and the mandatory-plan tick-box.
 */
const skeletonFieldHeights = ['h-12', 'h-12', 'h-32', 'h-20'];

const form = useHttp<FormatFormData>({
    team_id: null,
    name: '',
    description: '',
    technical_plan_mandatory: true,
});

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: t('nav.formats'),
                href: index(),
            },
        ],
    },
});

const nameTheTrail = useTrailingCrumb(
    { title: t('nav.formats'), href: index() },
    edit(props.formatId),
);

// The format and its performances are separate resources, so they are fetched
// side by side rather than one after the other.
const { data: format, loadFailed } = useResource(async () => {
    const response = (await loader.submit(formatApi(props.formatId))) as {
        data: Format;
        teams: FormatTeamOption[];
    };

    teams.value = response.teams;
    canEditFormat.value = response.data.canEdit;

    form.team_id = response.data.teamId;
    form.name = response.data.name;
    form.description = response.data.description ?? '';
    form.technical_plan_mandatory = response.data.technicalPlanMandatory;
    form.defaults();

    nameTheTrail(response.data.name);

    return response.data;
});

const {
    data: performances,
    loadFailed: performancesFailed,
    reload: reloadPerformances,
} = useResource(async () => {
    const response = (await performanceLoader.submit(
        performancesApi(props.formatId),
    )) as { data: Performance[]; teams: FormatTeamOption[] };

    performanceTeams.value = response.teams;

    return response.data;
});

/** Who plays it: its own group, or the format's when it has none of its own. */
function performanceTeamName(performance: Performance): string | null {
    return performance.teamName ?? format.value?.teamName ?? null;
}

const performanceColumns: ListingColumn<Performance>[] = [
    {
        id: 'startsAt',
        label: t('admin.performances.columns.startsAt'),
        sortBy: (performance) => instantSortValue(performance.startsAt),
    },
    {
        id: 'act',
        label: t('admin.performances.columns.act'),
        sortBy: (performance) =>
            performance.title ?? performanceTeamName(performance),
        searchBy: (performance) => [
            performance.title,
            performanceTeamName(performance),
            performance.location,
        ],
        filterBy: performanceTeamName,
    },
    {
        id: 'duration',
        label: t('formats.edit.columns.duration'),
        class: 'hidden lg:table-cell',
        sortBy: (performance) => performance.duration ?? undefined,
    },
    {
        id: 'status',
        label: t('admin.performances.columns.status'),
        sortBy: (performance) => performanceStatusRank(performance.status),
        filterBy: (performance) => performanceStatusLabel(performance.status),
    },
    {
        id: 'staff',
        label: t('formats.edit.columns.staff'),
        sortBy: (performance) => performance.staffCount ?? 0,
        sortDescFirst: true,
    },
    {
        id: 'plans',
        label: t('formats.edit.columns.plans'),
        class: 'hidden lg:table-cell',
        sortBy: (performance) => performance.technicalPlanCount ?? 0,
        sortDescFirst: true,
    },
    { label: t('common.table.actions'), align: 'right', srOnly: true },
];

function openAddPerformance(): void {
    performanceModalOpen.value = true;
}

function openDeletePerformance(performance: Performance): void {
    chosenPerformance.value = performance;
    deleteModalOpen.value = true;
}

function openReasoningLog(performance: Performance): void {
    chosenLogSource.value = reasoningLogsApi([props.formatId, performance.id]);
    logOpen.value = true;
}

async function save(): Promise<void> {
    try {
        const { data } = (await form.submit(update(props.formatId))) as {
            data: Format;
        };

        format.value = data;
        form.defaults();

        nameTheTrail(data.name);

        toast.success(t('formats.edit.saved'));
    } catch {
        // A refused save leaves its field errors on the form; anything else is
        // shown as a plain failure rather than passed on as a broken promise.
        if (!form.hasErrors) {
            toast.error(t('common.toasts.saveFailed'));
        }
    }
}
</script>

<template>
    <Head :title="format?.name ?? $t('formats.format')" />

    <R10Page>
        <StepHeader
            :eyebrow="$t('admin.eyebrow')"
            :title="format?.name ?? $t('formats.format')"
            :lead="$t('formats.edit.lead')"
        />

        <p
            v-if="loadFailed"
            class="max-w-2xl rounded-xl border-2 border-r10-grey-200 bg-white p-5 text-[15px] text-r10-orange-700 md:p-7"
        >
            {{ $t('formats.edit.loadFailed') }}
        </p>

        <!-- Nothing has arrived yet: stand-ins the shape of the three fields. -->
        <div
            v-else-if="format === null"
            data-test="format-form-skeleton"
            class="flex max-w-2xl flex-col gap-6 rounded-xl border-2 border-r10-grey-200 bg-white p-5 md:p-7"
        >
            <div
                v-for="(height, field) in skeletonFieldHeights"
                :key="field"
                class="flex flex-col gap-2"
            >
                <span
                    class="block h-3 w-24 animate-pulse rounded-full bg-r10-grey-200"
                />
                <span
                    class="block animate-pulse rounded-lg bg-r10-grey-100"
                    :class="height"
                />
            </div>
        </div>

        <form
            v-else
            class="flex max-w-2xl flex-col gap-6 rounded-xl border-2 border-r10-grey-200 bg-white p-5 md:p-7"
            @submit.prevent="save"
        >
            <p
                v-if="!canEditFormat"
                data-test="format-read-only-notice"
                class="rounded-lg border-2 border-r10-grey-200 bg-r10-grey-100 px-4 py-3 text-[13px] text-r10-grey-700"
            >
                {{ $t('formats.edit.readOnly') }}
            </p>

            <FormatFormFields
                v-model:team-id="form.team_id"
                v-model:name="form.name"
                v-model:description="form.description"
                v-model:technical-plan-mandatory="form.technical_plan_mandatory"
                :teams="teams"
                :errors="form.errors"
                :disabled="!canEditFormat"
            />

            <!-- Below the fields, and outside them: nothing here is saved with
                 the form, and the read-only pair reads as a footnote to the
                 format rather than as two more things to fill in. -->
            <RecordOriginFields
                :created-by="format.createdBy"
                :created-at="format.createdAt"
            />

            <div class="flex items-center justify-between gap-3">
                <R10BackLink :href="index()" />

                <R10Button
                    v-if="canEditFormat"
                    type="submit"
                    :disabled="form.processing"
                    data-test="format-save-button"
                >
                    {{ $t('common.actions.save') }}
                </R10Button>
            </div>
        </form>

        <section class="mt-9">
            <R10SectionHeader
                :title="$t('nav.performances')"
                :lead="$t('formats.edit.performances.lead')"
                class="mb-4"
            >
                <template #action>
                    <R10Button
                        v-if="canEditFormat"
                        size="sm"
                        data-test="add-performance-button"
                        @click="openAddPerformance"
                    >
                        <Plus class="h-4 w-4" />
                        {{ $t('performances.add') }}
                    </R10Button>
                </template>
            </R10SectionHeader>

            <R10Table
                :columns="performanceColumns"
                :rows="performances"
                :search-placeholder="
                    $t('formats.edit.performances.searchPlaceholder')
                "
                :no-matches-text="$t('admin.performances.noMatches')"
                :row-href="
                    (performance) =>
                        performancePage([formatId, performance.id]).url
                "
                :load-failed="performancesFailed"
                :skeleton-rows="2"
                :skeleton-widths="['w-24', 'w-12']"
                row-test-id="performance-row"
                skeleton-test-id="performance-skeleton-row"
                :empty-text="$t('formats.edit.performances.empty')"
                :error-text="$t('admin.performances.error')"
            >
                <template #row="{ row: performance }">
                    <td
                        class="px-5 py-4 font-medium whitespace-nowrap text-r10-ink"
                    >
                        {{ formatLocalDate(performance.startsAt) }}
                        <span class="text-r10-grey-500">
                            {{ formatLocalTime(performance.startsAt) }}
                        </span>
                    </td>
                    <td class="px-5 py-4 align-top">
                        <span
                            v-if="performance.title"
                            class="block text-r10-ink"
                            data-test="performance-title"
                        >
                            {{ performance.title }}
                        </span>
                        <span
                            class="block text-r10-grey-500"
                            data-test="performance-team"
                        >
                            {{ performanceTeamName(performance) ?? '—' }}
                        </span>
                        <span
                            v-if="performance.location"
                            class="mt-0.5 flex items-center gap-1 text-xs text-r10-grey-500"
                            data-test="performance-location"
                        >
                            <MapPin class="h-3 w-3 shrink-0" />
                            {{ performance.location }}
                        </span>
                    </td>
                    <td
                        class="hidden px-5 py-4 whitespace-nowrap lg:table-cell"
                    >
                        {{
                            performance.duration
                                ? $t('common.minutes', {
                                      minutes: performance.duration,
                                  })
                                : '—'
                        }}
                    </td>
                    <td class="px-5 py-4 whitespace-nowrap">
                        <R10Pill
                            v-if="performance.status === 'draft'"
                            tone="accent"
                            data-test="performance-draft-badge"
                            :title="$t('performances.draftHint')"
                            class="border-transparent"
                        >
                            <FileClock class="h-3.5 w-3.5" />
                            {{ performanceStatusLabel(performance.status) }}
                        </R10Pill>
                        <span
                            v-else
                            class="font-r10-body text-[11px] font-bold tracking-[0.08em] text-r10-grey-500 uppercase"
                            data-test="performance-status-label"
                        >
                            {{ performanceStatusLabel(performance.status) }}
                        </span>
                    </td>
                    <td
                        class="px-5 py-4 tabular-nums"
                        data-test="performance-staff-count"
                    >
                        {{ performance.staffCount ?? 0 }}
                    </td>
                    <td class="hidden px-5 py-4 tabular-nums lg:table-cell">
                        {{ performance.technicalPlanCount ?? 0 }}
                    </td>
                    <td class="px-5 py-4 text-right whitespace-nowrap">
                        <div class="inline-flex items-center justify-end gap-2">
                            <a
                                v-if="performance.plankaCardUrl"
                                :href="performance.plankaCardUrl"
                                target="_blank"
                                rel="noopener noreferrer"
                                :title="$t('plankaImport.card.open')"
                                data-test="performance-planka-card-link"
                                class="inline-flex cursor-pointer items-center justify-center rounded-full border-2 border-r10-grey-200 bg-white p-2 text-r10-grey-500 transition hover:border-r10-navy hover:text-r10-navy"
                            >
                                <ExternalLink class="h-3.5 w-3.5" />
                                <span class="sr-only">{{
                                    $t('plankaImport.card.short')
                                }}</span>
                            </a>

                            <!-- Only shown to a user the server told there is
                                 something to read; everyone else is sent zero. -->
                            <button
                                v-if="performance.reasoningLogCount > 0"
                                type="button"
                                :title="$t('plankaImport.reasoningLog.open')"
                                data-test="performance-reasoning-log-button"
                                class="inline-flex cursor-pointer items-center justify-center rounded-full border-2 border-r10-grey-200 bg-white p-2 text-r10-grey-500 transition hover:border-r10-navy hover:text-r10-navy"
                                @click="openReasoningLog(performance)"
                            >
                                <Sparkles class="h-3.5 w-3.5" />
                                <span class="sr-only">{{
                                    $t('plankaImport.reasoningLog.short')
                                }}</span>
                            </button>

                            <button
                                type="button"
                                :title="$t('performances.delete.title')"
                                data-test="delete-performance-button"
                                class="inline-flex cursor-pointer items-center justify-center rounded-full border-2 border-r10-grey-200 bg-white p-2 text-r10-grey-500 transition hover:border-r10-error hover:text-r10-error"
                                @click="openDeletePerformance(performance)"
                            >
                                <Trash2 class="h-3.5 w-3.5" />
                                <span class="sr-only">{{
                                    $t('common.actions.delete')
                                }}</span>
                            </button>
                        </div>
                    </td>
                </template>
            </R10Table>
        </section>

        <PerformanceModal
            v-model:open="performanceModalOpen"
            :format-id="formatId"
            :performance="null"
            :teams="performanceTeams"
            @saved="reloadPerformances"
        />

        <DeletePerformanceModal
            v-model:open="deleteModalOpen"
            :format-id="formatId"
            :performance="chosenPerformance"
            @deleted="reloadPerformances"
        />

        <ClaudeReasoningLogModal
            v-model:open="logOpen"
            :source="chosenLogSource"
        />
    </R10Page>
</template>
