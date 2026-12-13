<script setup lang="ts">
import StepHeader from '@/components/r10/StepHeader.vue';
import { t } from '@/lib/i18n';
import { stepEyebrow } from '@/lib/technical-plan/plan';
import { usePlan } from '@/lib/technical-plan/planKey';

const plan = usePlan();

/** The house rules, in reading order: `technicalPlan.standardInfo.points.<key>`. */
const points = [
    'deadline',
    'desk',
    'doors',
    'houseMusic',
    'timer',
    'mics',
    'edits',
    'lightFreedom',
    'soundOffers',
    'ending',
    'blackout',
    'improviser',
    'trainee',
    'ideal',
].map((point) => t(`technicalPlan.standardInfo.points.${point}`));
</script>

<template>
    <section class="animate-[r10fade_0.38s_ease]">
        <StepHeader
            :eyebrow="
                stepEyebrow(
                    2,
                    $t('technicalPlan.standardInfo.eyebrow'),
                    plan.meta,
                )
            "
            :title="$t('technicalPlan.standardInfo.title')"
            :lead="$t('technicalPlan.standardInfo.lead')"
        />

        <div
            class="rounded-[22px] bg-r10-navy px-5 py-6 text-white sm:px-8 sm:py-[30px]"
        >
            <ul class="m-0 flex list-none flex-col gap-4 p-0">
                <li
                    v-for="(point, index) in points"
                    :key="index"
                    class="flex items-start gap-3.5"
                >
                    <span
                        class="mt-1.5 h-2.5 w-2.5 shrink-0 rotate-45 rounded-[1px] bg-r10-orange"
                    />
                    <span
                        class="text-[15px] leading-relaxed text-r10-navy-100"
                        >{{ point }}</span
                    >
                </li>
            </ul>
        </div>

        <div class="mt-[30px] border-t border-r10-grey-200 pt-6">
            <div
                class="mb-1 font-r10-display text-base font-semibold tracking-[0.03em] text-r10-ink uppercase"
            >
                {{ $t('technicalPlan.standardInfo.venue.title') }}
            </div>
            <p class="mt-0 mb-[18px] text-r10-grey-500">
                {{ $t('technicalPlan.standardInfo.venue.lead') }}
            </p>
            <p class="mt-0 mb-[18px] text-center text-r10-grey-500">
                <a
                    href="https://ruutu10.ee/wp-content/uploads/2025/07/Improkeskuse-tehniline-raider-1.pdf"
                    target="_blank"
                    class="text-r10-orange underline hover:no-underline"
                >
                    {{ $t('technicalPlan.standardInfo.venue.rider') }}
                </a>
            </p>
        </div>
    </section>
</template>
