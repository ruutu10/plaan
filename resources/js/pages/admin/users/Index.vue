<script setup lang="ts">
import { Head, useHttp } from '@inertiajs/vue3';
import { Plus } from '@lucide/vue';
import { ref } from 'vue';
import AdminCreateUserModal from '@/components/admin/AdminCreateUserModal.vue';
import R10Button from '@/components/r10/R10Button.vue';
import R10Page from '@/components/r10/R10Page.vue';
import R10Pill from '@/components/r10/R10Pill.vue';
import R10Table from '@/components/r10/R10Table.vue';
import StepHeader from '@/components/r10/StepHeader.vue';
import type { ListingColumn } from '@/composables/useListingTable';
import { instantSortValue } from '@/composables/useListingTable';
import { useResource } from '@/composables/useResource';
import { formatLocalTimestamp } from '@/lib/date';
import { t } from '@/lib/i18n';
import { edit, index } from '@/routes/admin/users';
import { index as usersApi } from '@/routes/api/users';
import type { ManagedUser } from '@/types';

const createOpen = ref(false);

const columns: ListingColumn<ManagedUser>[] = [
    {
        id: 'name',
        label: t('admin.users.user'),
        sortBy: (user) => user.name,
        searchBy: (user) => [user.name, user.email],
    },
    {
        id: 'roles',
        label: t('admin.users.roles.title'),
        searchBy: (user) => user.roles.map((role) => role.label),
        filterBy: (user) => user.roles.map((role) => role.label),
    },
    {
        id: 'teams',
        label: t('admin.users.columns.teams'),
        sortBy: (user) => user.teamCount ?? 0,
        sortDescFirst: true,
    },
    {
        id: 'createdAt',
        label: t('admin.users.columns.joined'),
        sortBy: (user) => instantSortValue(user.createdAt),
        sortDescFirst: true,
    },
];

const http = useHttp();

const {
    data: users,
    loadFailed,
    reload: reloadUsers,
} = useResource(async () => {
    const response = (await http.submit(usersApi())) as {
        data: ManagedUser[];
    };

    return response.data;
});

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: t('nav.users'),
                href: index(),
            },
        ],
    },
});
</script>

<template>
    <Head :title="$t('nav.users')" />

    <R10Page>
        <div class="flex flex-wrap items-start justify-between gap-4">
            <StepHeader
                :eyebrow="$t('admin.eyebrow')"
                :title="$t('nav.users')"
                :lead="$t('admin.users.lead')"
            />

            <R10Button
                data-test="create-user-button"
                @click="createOpen = true"
            >
                <Plus class="h-4 w-4" />
                {{ $t('admin.createUser.title') }}
            </R10Button>
        </div>

        <R10Table
            :columns="columns"
            :rows="users"
            :search-placeholder="$t('admin.users.searchPlaceholder')"
            :no-matches-text="$t('admin.users.noMatches')"
            :row-href="(user) => edit(user.id).url"
            :load-failed="loadFailed"
            :skeleton-widths="['w-48', 'w-24', 'w-8', 'w-28']"
            row-test-id="user-row"
            skeleton-test-id="user-skeleton-row"
            :empty-text="$t('admin.users.empty')"
            :error-text="$t('admin.users.listLoadFailed')"
        >
            <template #row="{ row: user }">
                <td class="px-5 py-4 align-top">
                    <span class="font-medium text-r10-ink">
                        {{ user.name }}
                    </span>
                    <span class="mt-0.5 block text-[13px] text-r10-grey-500">
                        {{ user.email }}
                    </span>
                    <!-- An unproven address is why an account may be missing
                         rights it looks like it should have. -->
                    <R10Pill
                        v-if="!user.emailVerified"
                        class="mt-1.5"
                        tone="accent"
                        data-test="user-unverified-pill"
                    >
                        {{ $t('admin.users.emailUnverified') }}
                    </R10Pill>
                </td>
                <td class="px-5 py-4 align-top">
                    <div class="flex flex-wrap gap-1.5">
                        <R10Pill
                            v-for="role in user.roles"
                            :key="role.name"
                            tone="navy"
                            data-test="user-role-pill"
                        >
                            {{ role.label }}
                        </R10Pill>
                        <span
                            v-if="user.roles.length === 0"
                            class="text-[13px] text-r10-grey-500"
                        >
                            —
                        </span>
                    </div>
                </td>
                <td class="px-5 py-4 align-top whitespace-nowrap tabular-nums">
                    {{ user.teamCount ?? 0 }}
                </td>
                <td
                    class="px-5 py-4 align-top text-[13px] whitespace-nowrap text-r10-grey-500"
                >
                    {{ formatLocalTimestamp(user.createdAt) }}
                </td>
            </template>
        </R10Table>

        <AdminCreateUserModal
            v-model:open="createOpen"
            @created="reloadUsers"
        />
    </R10Page>
</template>
