<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { Eye, LogOut, Pencil, Plus } from '@lucide/vue';
import { ref } from 'vue';
import R10Button from '@/components/r10/R10Button.vue';
import R10Page from '@/components/r10/R10Page.vue';
import R10Table from '@/components/r10/R10Table.vue';
import StepHeader from '@/components/r10/StepHeader.vue';
import CreateTeamModal from '@/components/teams/CreateTeamModal.vue';
import LeaveTeamModal from '@/components/teams/LeaveTeamModal.vue';
import { t } from '@/lib/i18n';
import { edit, index } from '@/routes/teams';
import type { Team } from '@/types';

defineProps<{ teams: Team[] }>();

const createTeamDialogOpen = ref(false);
const leaveTeamDialogOpen = ref(false);
const teamLeaving = ref<Team | null>(null);

/** An owner cannot walk out on their own team. */
const canLeaveTeam = (team: Team): boolean => team.role !== 'owner';

function openLeaveTeamDialog(team: Team): void {
    teamLeaving.value = team;
    leaveTeamDialogOpen.value = true;
}

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: t('nav.teams'),
                href: index(),
            },
        ],
    },
});
</script>

<template>
    <Head :title="$t('nav.teams')" />

    <R10Page>
        <div class="flex flex-wrap items-start justify-between gap-4">
            <StepHeader
                :eyebrow="$t('nav.teams')"
                :title="$t('teams.index.title')"
                :lead="$t('teams.index.lead')"
            />

            <R10Button
                data-test="teams-new-team-button"
                @click="createTeamDialogOpen = true"
            >
                <Plus class="h-4 w-4" />
                {{ $t('teams.create.title') }}
            </R10Button>
        </div>

        <CreateTeamModal v-model:open="createTeamDialogOpen" />

        <R10Table
            :columns="[
                { label: $t('teams.edit.eyebrow') },
                { label: $t('common.fields.role') },
                {
                    label: $t('common.table.actions'),
                    align: 'right',
                    srOnly: true,
                },
            ]"
            :rows="teams"
            row-test-id="team-row"
            :empty-text="$t('teams.index.empty')"
            :error-text="$t('teams.index.error')"
        >
            <template #row="{ row: team }">
                <td class="px-5 py-4 align-top">
                    <span
                        class="font-r10-display text-base font-semibold text-r10-ink"
                    >
                        {{ team.name }}
                    </span>
                </td>
                <td class="px-5 py-4 align-top text-r10-grey-500">
                    {{ team.roleLabel }}
                </td>
                <td class="px-5 py-4 text-right align-top">
                    <div class="inline-flex items-center justify-end gap-2">
                        <R10Button
                            variant="outline"
                            size="sm"
                            :href="edit(team.slug).url"
                            :data-test="
                                team.role === 'member'
                                    ? 'team-view-button'
                                    : 'team-edit-button'
                            "
                            class="px-4 py-2"
                        >
                            {{
                                team.role === 'member'
                                    ? $t('common.actions.view')
                                    : $t('common.actions.edit')
                            }}
                            <Eye
                                v-if="team.role === 'member'"
                                class="h-3.5 w-3.5"
                            />
                            <Pencil v-else class="h-3.5 w-3.5" />
                        </R10Button>

                        <button
                            v-if="canLeaveTeam(team)"
                            type="button"
                            :title="$t('teams.leave.title')"
                            data-test="team-leave-button"
                            class="inline-flex cursor-pointer items-center justify-center rounded-full border-2 border-r10-grey-200 bg-white p-2 text-r10-grey-500 transition hover:border-r10-error hover:text-r10-error"
                            @click="openLeaveTeamDialog(team)"
                        >
                            <LogOut class="h-3.5 w-3.5" />
                            <span class="sr-only">{{
                                $t('common.actions.leave')
                            }}</span>
                        </button>
                    </div>
                </td>
            </template>
        </R10Table>

        <LeaveTeamModal
            v-model:open="leaveTeamDialogOpen"
            :team="teamLeaving"
        />
    </R10Page>
</template>
