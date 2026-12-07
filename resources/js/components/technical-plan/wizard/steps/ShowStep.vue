<script setup lang="ts">
import { TriangleAlert } from '@lucide/vue';
import { computed, onMounted, ref } from 'vue';
import StepHeader from '@/components/r10/StepHeader.vue';
import PriorPlanPicker from '@/components/technical-plan/wizard/PriorPlanPicker.vue';
import { requestJson } from '@/lib/http';
import { applyPlanContent, resetPlanContent } from '@/lib/technical-plan/plan';
import { usePlan } from '@/lib/technical-plan/planKey';
import technicalPlan from '@/routes/technical-plan';
import type { UpcomingPerformance } from '@/types/technicalPlan';

const plan = usePlan();

/**
 * `performanceDate` and `startTime` arrive already on the venue's clock — see
 * {@link UpcomingPerformance} — so this only joins them; there is no UTC
 * instant here to convert.
 */
function formatPerformanceMoment(dateOnly: string, time: string): string {
    const [year, month, day] = dateOnly.split('-');

    return `${day}.${month}.${year} ${time}`;
}

const performances = ref<UpcomingPerformance[]>([]);
/**
 * The stand-in performance, offered below the list: a plan always names the
 * night it is for, so a performer whose evening is not on the books files it
 * here and the crew move it once the performance has been registered.
 */
const placeholder = ref<UpcomingPerformance | null>(null);
const loading = ref(true);
const loadError = ref('');

// null = start from a blank plan; otherwise the token of a prior plan to copy.
const sourceToken = ref<string | null>(null);
const applyingSource = ref(false);

async function loadPerformances(): Promise<void> {
    loading.value = true;
    loadError.value = '';

    const { ok, data } = await requestJson('/api/tehnikaplaan/performances');

    if (ok) {
        performances.value =
            (data.results as UpcomingPerformance[] | undefined) ?? [];
        placeholder.value =
            (data.placeholder as UpcomingPerformance | undefined) ?? null;
        refreshChosenPerformance();
    } else {
        loadError.value = 'Etenduste laadimine ebaõnnestus.';
        performances.value = [];
        placeholder.value = null;
    }

    loading.value = false;
}

function isSelected(performance: UpcomingPerformance): boolean {
    return plan.meta.performanceId === performance.id;
}

/**
 * Reset to a fresh blank plan whenever the chosen performance changes — unless
 * the plan has already been saved. Moving one of those onto another night is
 * re-filing it, not starting over: it is what the crew does with the plans
 * handed in under the stand-in performance once the real one is on the books,
 * and the content is the whole of what they are keeping.
 */
function freshStart(): void {
    sourceToken.value = null;

    if (plan.token !== null) {
        return;
    }

    // A plan being started from another one keeps what it copied: picking a
    // different night is choosing where it goes, not starting it over.
    if (plan.basis) {
        if (!plan.basis.applied) {
            void applyBasis();
        }

        return;
    }

    resetPlanContent(plan);
}

/** Why the basis could not be copied in, or empty when nothing went wrong. */
const basisError = ref('');

/**
 * Copy in the plan this one is being started from — picked with "Kasuta
 * põhjana uues plaanis" on its own page — now that a night has been chosen.
 */
async function applyBasis(): Promise<void> {
    const basis = plan.basis;

    if (!basis || applyingSource.value) {
        return;
    }

    applyingSource.value = true;
    basisError.value = '';

    try {
        const { ok, data } = await requestJson(
            `/api/tehnikaplaan/plans/${encodeURIComponent(basis.token)}/copy`,
            'POST',
        );

        // Asked again after the wait: the basis may have been let go of, or
        // the wizard started over, while the copy was on its way.
        if (plan.basis?.token !== basis.token) {
            return;
        }

        if (ok) {
            applyPlanContent(plan, data);
            plan.basis.applied = true;
        } else {
            basisError.value =
                'Plaani sisu kopeerimine ebaõnnestus. Proovi uuesti.';
        }
    } finally {
        applyingSource.value = false;
    }
}

/** Let go of the basis and start the plan from a blank slate instead. */
function dropBasis(): void {
    plan.basis = null;
    basisError.value = '';
    sourceToken.value = null;
    resetPlanContent(plan);
}

/**
 * Whether the basis is still waiting for its content: copying it in failed,
 * or the page was left before it finished. Picking the same night again does
 * nothing, so the banner offers to try again instead.
 */
const basisPending = computed(
    () =>
        plan.basis !== null &&
        !plan.basis.applied &&
        plan.meta.performanceId !== null &&
        !applyingSource.value,
);

/**
 * Copy what the plan shows about its night off a row of the list. The night's
 * id and link are the caller's to set: refreshing the chosen night keeps both.
 */
function copyPerformanceDetails(performance: UpcomingPerformance): void {
    plan.meta.performer = performance.performer;
    plan.meta.formatName = performance.formatName;
    plan.meta.title = performance.title ?? '';
    plan.meta.performanceDate = performance.performanceDate;
    plan.meta.startTime = performance.startTime;
    plan.meta.location = performance.location ?? '';
    plan.meta.duration = performance.duration;
    plan.meta.description = performance.description;
    plan.meta.technicians = performance.technicians;
}

function selectPerformance(performance: UpcomingPerformance): void {
    if (isSelected(performance)) {
        return;
    }

    plan.meta.performanceId = performance.id;
    // The link pointed at the night being left; the new one gets its own when
    // the plan is next loaded.
    plan.meta.performanceUrl = null;
    copyPerformanceDetails(performance);
    freshStart();
}

/**
 * Bring the chosen night's details up to date from the list just loaded. A
 * draft kept in this browser carries the details as they were when it was
 * written — before the act was renamed, or before the wizard kept the act's
 * name at all — and picking the same night again is deliberately a no-op, so
 * without this the stale details would stay for good.
 */
function refreshChosenPerformance(): void {
    const chosen = [...performances.value, placeholder.value].find(
        (performance) => performance !== null && isSelected(performance),
    );

    if (chosen) {
        copyPerformanceDetails(chosen);
    }
}

/**
 * Pick where the new plan starts from: a blank slate (null) or a copy of a
 * previously submitted plan. The performance meta is always kept as-is.
 */
async function chooseSource(token: string | null): Promise<void> {
    if (applyingSource.value) {
        return;
    }

    sourceToken.value = token;
    plan.token = null;

    if (token === null) {
        resetPlanContent(plan);

        return;
    }

    applyingSource.value = true;

    try {
        const { ok, data } = await requestJson(
            `/api/tehnikaplaan/plans/${encodeURIComponent(token)}/copy`,
            'POST',
        );

        if (ok) {
            applyPlanContent(plan, data);
        }
    } finally {
        applyingSource.value = false;
    }
}

onMounted(loadPerformances);
</script>

<template>
    <section class="animate-[r10fade_0.38s_ease]">
        <StepHeader
            eyebrow="Samm 1 / 7 · Etendus"
            title="Vali etendus"
            lead="Vali nimekirjast eelseisev etendus. Plaani täitmist saad alustada kas tühjalt lehelt või varasemalt saadetud plaani kopeerides."
        />

        <!-- The plan this one is being started from. Its content comes in once
             a night is picked below; the plan itself is left as it is. -->
        <!-- Coloured as the environment notice in the header is, the app's one
             amber warning. -->
        <div
            v-if="plan.basis && plan.token === null"
            role="status"
            class="mb-5 flex items-start gap-2.5 rounded-xl border border-amber-300 bg-amber-100 px-4 py-3.5 text-amber-900 dark:border-amber-700 dark:bg-amber-950 dark:text-amber-200"
            data-test="plan-basis"
        >
            <TriangleAlert class="mt-0.5 size-4 shrink-0" />
            <div
                class="flex min-w-0 flex-1 flex-wrap items-start gap-x-4 gap-y-2"
            >
                <div class="min-w-0 flex-1">
                    <span class="block font-r10-body text-sm font-bold">
                        Juba esitatud plaani kopeerimine
                    </span>
                    <a
                        :href="technicalPlan.public.url(plan.basis.token)"
                        target="_blank"
                        rel="noopener"
                        class="mt-0.5 block text-sm font-semibold underline hover:text-r10-orange-700"
                    >
                        {{ plan.basis.label }}
                    </a>
                    <span class="mt-1 block text-[13px]">
                        <template v-if="applyingSource">
                            Kopeerin plaani sisu…
                        </template>
                        <template v-else-if="plan.basis.applied">
                            Sisu on kopeeritud. Salvestades tekib valitud
                            etendusele uus plaan — plaan, millest kopeerisid,
                            jääb puutumata.
                        </template>
                        <template v-else>
                            Vali etendus, millele tahad uut tehnikaplaani
                            esitada — valitud vana plaani sisu kopeeritakse
                            sinna.
                        </template>
                    </span>
                    <span
                        v-if="basisError"
                        class="mt-1 block text-[13px] text-r10-orange"
                    >
                        {{ basisError }}
                    </span>
                    <button
                        v-if="basisPending"
                        type="button"
                        class="mt-1 cursor-pointer text-[13px] font-semibold underline"
                        @click="applyBasis"
                    >
                        Kopeeri sisu
                    </button>
                </div>
                <button
                    type="button"
                    :disabled="applyingSource"
                    class="shrink-0 cursor-pointer py-0.5 font-r10-body text-xs font-bold tracking-[0.06em] uppercase underline disabled:cursor-not-allowed disabled:opacity-50"
                    @click="dropBasis"
                >
                    Alusta hoopis tühjalt lehelt
                </button>
            </div>
        </div>

        <div v-if="loading" class="flex flex-col gap-3">
            <div
                v-for="n in 3"
                :key="n"
                class="h-[74px] animate-pulse rounded-xl border-2 border-r10-grey-200 bg-r10-grey-100"
            />
        </div>

        <p v-else-if="loadError" class="text-sm text-r10-orange">
            {{ loadError }}
        </p>

        <div v-else class="flex flex-col gap-3">
            <p
                v-if="!performances.length"
                class="text-[13px] text-r10-grey-500"
            >
                Ühtegi eelseisvat etendust pole nimekirjas.
            </p>

            <div
                v-for="performance in performances"
                :key="performance.id"
                :class="[
                    'rounded-xl border-2 transition-colors',
                    isSelected(performance)
                        ? 'border-r10-orange bg-r10-orange-100'
                        : 'border-r10-grey-200 bg-white',
                ]"
            >
                <button
                    type="button"
                    class="flex w-full cursor-pointer items-start gap-3.5 px-4 py-3.5 text-left"
                    :data-test="`performance-option-${performance.id}`"
                    @click="selectPerformance(performance)"
                >
                    <span
                        :class="[
                            'mt-1 h-2.5 w-2.5 shrink-0 rotate-45 rounded-[1px]',
                            isSelected(performance)
                                ? 'bg-r10-orange'
                                : 'bg-r10-grey-200',
                        ]"
                    />
                    <span class="min-w-0 flex-1">
                        <span
                            class="block font-r10-display text-base font-semibold text-r10-ink"
                        >
                            {{ performance.formatName }}
                            <!-- An evening several groups share would otherwise
                                 offer three identical rows to choose between. -->
                            <template v-if="performance.title">
                                — {{ performance.title }}
                            </template>
                        </span>
                        <span
                            class="mt-0.5 block text-[13px] text-r10-grey-500"
                        >
                            {{
                                formatPerformanceMoment(
                                    performance.performanceDate,
                                    performance.startTime,
                                )
                            }}
                            <template v-if="performance.performer">
                                · {{ performance.performer }}
                            </template>
                            <template v-if="performance.duration">
                                · {{ performance.duration }} min
                            </template>
                            <template v-if="performance.location">
                                · {{ performance.location }}
                            </template>
                        </span>
                        <!-- A night that runs itself. Said here rather than left
                             out of the list: the plan is still taken if somebody
                             wants to write one, it is just not owed. -->
                        <span
                            v-if="!performance.technicalPlanMandatory"
                            class="mt-1 block text-[12px] text-r10-grey-500 italic"
                            data-test="technical-plan-optional-note"
                        >
                            Selle etenduse tehnikaplaan ei ole kohustuslik.
                        </span>
                    </span>
                </button>

                <PriorPlanPicker
                    v-if="
                        !plan.basis &&
                        isSelected(performance) &&
                        performance.priorPlans.length
                    "
                    :plans="performance.priorPlans"
                    :selected="sourceToken"
                    :busy="applyingSource"
                    @choose="chooseSource"
                />
            </div>

            <div
                v-if="placeholder"
                :class="[
                    'rounded-xl border-2 border-dashed transition-colors',
                    isSelected(placeholder)
                        ? 'border-r10-orange bg-r10-orange-100'
                        : 'border-r10-grey-200 bg-white',
                ]"
            >
                <button
                    type="button"
                    class="flex w-full cursor-pointer items-start gap-3.5 px-4 py-3.5 text-left"
                    @click="selectPerformance(placeholder)"
                >
                    <span
                        :class="[
                            'mt-1 h-2.5 w-2.5 shrink-0 rotate-45 rounded-[1px]',
                            isSelected(placeholder)
                                ? 'bg-r10-orange'
                                : 'bg-r10-grey-200',
                        ]"
                    />
                    <span class="min-w-0 flex-1">
                        <span
                            class="block font-r10-body text-sm font-semibold text-r10-ink"
                        >
                            Etendust pole nimekirjas
                        </span>
                        <span
                            class="mt-0.5 block text-[13px] text-r10-grey-500"
                        >
                            Plaan jõuab tehnikuni ka nii. Kirjuta etenduse nimi,
                            kuupäev ja kellaaeg viimase sammu lisainfo lahtrisse
                            — tehnik seob plaani hiljem õige etendusega.
                        </span>
                    </span>
                </button>

                <PriorPlanPicker
                    v-if="
                        !plan.basis &&
                        isSelected(placeholder) &&
                        placeholder.priorPlans.length
                    "
                    :plans="placeholder.priorPlans"
                    :selected="sourceToken"
                    :busy="applyingSource"
                    @choose="chooseSource"
                />
            </div>
        </div>
    </section>
</template>
