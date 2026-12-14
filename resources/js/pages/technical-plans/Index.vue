<script setup lang="ts">
import { Head, usePage } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import R10Page from '@/components/r10/R10Page.vue';
import R10RevealToggle from '@/components/r10/R10RevealToggle.vue';
import StepHeader from '@/components/r10/StepHeader.vue';
import TechnicalPlanTable from '@/components/technical-plan/TechnicalPlanTable.vue';
import { t } from '@/lib/i18n';
import { isArchived, isDraft } from '@/lib/technical-plan/planStatus';
import { index } from '@/routes/technical-plans';
import type { AdminPlanRow } from '@/types/technicalPlan';

const props = defineProps<{ plans: AdminPlanRow[] }>();

const page = usePage();

/**
 * Whether the half-written plans are in the table. Off to begin with: a draft
 * is its author's own work in progress and nobody has been asked to read it
 * yet, so it does not stand between the crew and the plans that were handed in.
 */
const showDrafts = ref(false);

/**
 * Whether the archived plans are in the table. Off to begin with: an archived
 * plan's night has been played, so the crew no longer works from it.
 */
const showArchived = ref(false);

const draftCount = computed(
    () => props.plans.filter((plan) => isDraft(plan.status)).length,
);

const archivedCount = computed(
    () => props.plans.filter((plan) => isArchived(plan.status)).length,
);

const rows = computed(() =>
    props.plans.filter(
        (plan) =>
            (showDrafts.value || !isDraft(plan.status)) &&
            (showArchived.value || !isArchived(plan.status)),
    ),
);

// The listing reaches as far as the reader does, so say which listing this is
// rather than promising the whole house to somebody shown one corner of it.
const lead = computed(() =>
    page.props.auth?.can?.viewAllTechnicalPlans
        ? t('technicalPlan.index.leadAll')
        : t('technicalPlan.index.leadOwn'),
);

const emptyText = computed(() => {
    // Saying there is nothing here while the filters beside it count out the
    // hidden plans would read as a fault, so the hidden ones answer for themselves.
    if (props.plans.length > 0) {
        return t('technicalPlan.index.allHidden');
    }

    return page.props.auth?.can?.viewAllTechnicalPlans
        ? t('technicalPlan.index.emptyAll')
        : t('technicalPlan.index.emptyOwn');
});

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: t('technicalPlan.index.title'),
                href: index(),
            },
        ],
    },
});
</script>

<template>
    <Head :title="$t('technicalPlan.index.title')" />

    <R10Page>
        <StepHeader
            :eyebrow="$t('technicalPlan.index.eyebrow')"
            :title="$t('technicalPlan.index.title')"
            :lead="lead"
        />

        <TechnicalPlanTable :rows="rows" :empty-text="emptyText" narrowable>
            <template v-if="draftCount > 0 || archivedCount > 0" #toolbar>
                <R10RevealToggle
                    v-model="showDrafts"
                    :label="$t('technicalPlan.index.drafts')"
                    :count="draftCount"
                    data-test="toggle-drafts"
                />
                <R10RevealToggle
                    v-model="showArchived"
                    :label="$t('technicalPlan.index.archived')"
                    :count="archivedCount"
                    data-test="toggle-archived"
                />
            </template>
        </TechnicalPlanTable>
    </R10Page>
</template>
