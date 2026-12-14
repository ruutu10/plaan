<script setup lang="ts">
import { Head, useHttp } from '@inertiajs/vue3';
import { Plus, Trash2 } from '@lucide/vue';
import { ref } from 'vue';
import AdminCreateTeamModal from '@/components/admin/AdminCreateTeamModal.vue';
import AdminDeleteTeamModal from '@/components/admin/AdminDeleteTeamModal.vue';
import R10Button from '@/components/r10/R10Button.vue';
import R10Page from '@/components/r10/R10Page.vue';
import R10Table from '@/components/r10/R10Table.vue';
import StepHeader from '@/components/r10/StepHeader.vue';
import type { ListingColumn } from '@/composables/useListingTable';
import { useResource } from '@/composables/useResource';
import { t } from '@/lib/i18n';
import { edit, index } from '@/routes/admin/teams';
import { index as teamsApi } from '@/routes/api/teams';
import type { ManagedTeam } from '@/types';

const createOpen = ref(false);

const columns: ListingColumn<ManagedTeam>[] = [
    {
        id: 'name',
        label: t('teams.edit.eyebrow'),
        sortBy: (team) => team.name,
        searchBy: (team) => team.name,
    },
    {
        id: 'members',
        label: t('admin.teams.columns.members'),
        sortBy: (team) => team.memberCount ?? 0,
        sortDescFirst: true,
    },
    {
        id: 'formats',
        label: t('admin.teams.columns.formats'),
        sortBy: (team) => team.formatCount ?? 0,
        sortDescFirst: true,
    },
    { label: t('common.table.actions'), align: 'right', srOnly: true },
];
const deleteOpen = ref(false);
/** The team the delete dialog is asking about. */
const teamToDelete = ref<ManagedTeam | null>(null);

const http = useHttp();

const {
    data: teams,
    loadFailed,
    reload: reloadTeams,
} = useResource(async () => {
    const response = (await http.submit(teamsApi())) as {
        data: ManagedTeam[];
    };

    return response.data;
});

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

function openDelete(team: ManagedTeam): void {
    teamToDelete.value = team;
    deleteOpen.value = true;
}
</script>

<template>
    <Head :title="$t('nav.teams')" />

    <R10Page>
        <div class="flex flex-wrap items-start justify-between gap-4">
            <StepHeader
                :eyebrow="$t('admin.eyebrow')"
                :title="$t('nav.teams')"
                :lead="$t('admin.teams.lead')"
            />

            <R10Button
                data-test="create-team-button"
                @click="createOpen = true"
            >
                <Plus class="h-4 w-4" />
                {{ $t('teams.create.title') }}
            </R10Button>
        </div>

        <R10Table
            :columns="columns"
            :rows="teams"
            :search-placeholder="$t('admin.teams.searchPlaceholder')"
            :no-matches-text="$t('admin.teams.noMatches')"
            :row-href="(team) => edit(team.id).url"
            :load-failed="loadFailed"
            row-test-id="team-row"
            skeleton-test-id="team-skeleton-row"
            :empty-text="$t('admin.teams.empty')"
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
                <td class="px-5 py-4 align-top whitespace-nowrap tabular-nums">
                    {{ team.memberCount ?? 0 }}
                </td>
                <td class="px-5 py-4 align-top whitespace-nowrap tabular-nums">
                    {{ team.formatCount ?? 0 }}
                </td>
                <td class="px-5 py-4 text-right align-top">
                    <div class="inline-flex items-center justify-end gap-2">
                        <button
                            type="button"
                            :title="$t('teams.delete.title')"
                            data-test="delete-team-button"
                            class="inline-flex cursor-pointer items-center justify-center rounded-full border-2 border-r10-grey-200 bg-white p-2 text-r10-grey-500 transition hover:border-r10-error hover:text-r10-error"
                            @click="openDelete(team)"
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

        <AdminCreateTeamModal
            v-model:open="createOpen"
            @created="reloadTeams"
        />

        <AdminDeleteTeamModal
            v-model:open="deleteOpen"
            :team="teamToDelete"
            @deleted="reloadTeams"
        />
    </R10Page>
</template>
