<script setup lang="ts">
import { computed } from 'vue';
import R10Textarea from '@/components/r10/R10Textarea.vue';
import RadioPills from '@/components/r10/RadioPills.vue';
import StepHeader from '@/components/r10/StepHeader.vue';
import { t } from '@/lib/i18n';
import { soundErrors, stepEyebrow } from '@/lib/technical-plan/plan';
import { usePlan, useShowValidation } from '@/lib/technical-plan/planKey';

const plan = usePlan();
const showValidation = useShowValidation();

const errors = computed(() => soundErrors(plan.sound));

const yesNo = [
    { value: 'no' as const, label: t('common.no') },
    { value: 'yes' as const, label: t('common.yes') },
];
</script>

<template>
    <section class="animate-[r10fade_0.38s_ease]">
        <StepHeader
            :eyebrow="
                stepEyebrow(3, $t('technicalPlan.sound.title'), plan.meta)
            "
            :title="$t('technicalPlan.sound.title')"
            :lead="$t('technicalPlan.sound.lead')"
        />

        <div class="flex flex-col gap-[26px]">
            <div>
                <div
                    class="mb-2.5 font-r10-body text-xs font-bold tracking-[0.12em] text-r10-ink uppercase"
                >
                    {{ $t('technicalPlan.sound.mics.question') }}
                </div>
                <p class="-mt-1 mb-2.5 text-xs text-r10-grey-500">
                    {{ $t('technicalPlan.sound.mics.description') }}
                </p>
                <RadioPills
                    v-model="plan.sound.micsMode"
                    :options="yesNo"
                    data-test="sound-mics-mode"
                />
                <div v-if="plan.sound.micsMode === 'yes'" class="mt-4">
                    <R10Textarea
                        v-model="plan.sound.micsDetail"
                        data-test="sound-mics-detail"
                        :error="showValidation ? errors.micsDetail : ''"
                        :hint="$t('technicalPlan.sound.mics.hint')"
                        :placeholder="
                            $t('technicalPlan.sound.mics.placeholder')
                        "
                        min-height="80px"
                    />
                </div>
            </div>

            <div class="border-t border-r10-grey-200 pt-[22px]">
                <div
                    class="mb-2.5 font-r10-body text-xs font-bold tracking-[0.12em] text-r10-ink uppercase"
                >
                    {{ $t('technicalPlan.sound.musician.question') }}
                </div>
                <p class="-mt-1 mb-2.5 text-xs text-r10-grey-500">
                    {{ $t('technicalPlan.sound.musician.description') }}
                </p>
                <RadioPills
                    v-model="plan.sound.musicianMode"
                    :options="yesNo"
                    data-test="sound-musician-mode"
                />
                <div v-if="plan.sound.musicianMode === 'yes'" class="mt-4">
                    <R10Textarea
                        v-model="plan.sound.musicianDetail"
                        :error="showValidation ? errors.musicianDetail : ''"
                        :hint="$t('technicalPlan.sound.musician.hint')"
                        :placeholder="
                            $t('technicalPlan.sound.musician.placeholder')
                        "
                        min-height="80px"
                    />
                </div>
            </div>
        </div>
    </section>
</template>
