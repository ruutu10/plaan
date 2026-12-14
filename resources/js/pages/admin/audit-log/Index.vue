<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import TextLink from '@/components/common/TextLink.vue';
import R10Page from '@/components/r10/R10Page.vue';
import R10Pill from '@/components/r10/R10Pill.vue';
import R10Table from '@/components/r10/R10Table.vue';
import StepHeader from '@/components/r10/StepHeader.vue';
import type { ListingColumn } from '@/composables/useListingTable';
import { instantSortValue } from '@/composables/useListingTable';
import { formatLocalTimestamp } from '@/lib/date';
import { t, te } from '@/lib/i18n';
import { index } from '@/routes/admin/audit-log';
import type { AuditLogEntry } from '@/types';

defineProps<{ entries: AuditLogEntry[] }>();

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: t('nav.auditLog'),
                href: index(),
            },
        ],
    },
});

type EventTone = 'muted' | 'neutral' | 'accent' | 'navy';

/**
 * How much an event should stand out. Its wording is under
 * `admin.auditLog.events.<event>`.
 */
const EVENT_TONES: Record<string, EventTone> = {
    created: 'navy',
    updated: 'neutral',
    deleted: 'accent',
    restored: 'neutral',
    submitted: 'navy',
    status_changed: 'neutral',
    mail_sent: 'muted',
    role_granted: 'navy',
    role_revoked: 'accent',
    staff_added: 'neutral',
    staff_removed: 'neutral',
    staff_synced: 'muted',
    commented: 'muted',
    comment_deleted: 'neutral',
    planka_reimport_requested: 'muted',
    copied: 'muted',
    plot_summary_generated: 'muted',
    plot_summary_edited: 'neutral',
    plot_summary_abandoned: 'muted',
    plot_summary_failed: 'accent',
    plot_summary_regeneration_requested: 'muted',
    password_changed: 'accent',
    password_reset: 'accent',
    two_factor_enabled: 'neutral',
    two_factor_confirmed: 'neutral',
    two_factor_disabled: 'accent',
    recovery_codes_regenerated: 'neutral',
    passkey_added: 'neutral',
    passkey_removed: 'accent',
};

function eventLabel(event: string | null): string {
    if (!event) {
        return '—';
    }

    const key = `admin.auditLog.events.${event}`;

    return te(key) ? t(key) : event;
}

function eventTone(event: string | null): EventTone {
    return (event && EVENT_TONES[event]) || 'muted';
}

/**
 * What the row's record reads by: its own name, or its bare id when the record
 * is one the feed does not name — or one since deleted.
 */
function subjectName(entry: AuditLogEntry): string {
    return (
        entry.subjectLabel ??
        (entry.subjectId ? `#${entry.subjectId}` : (entry.subjectType ?? '—'))
    );
}

function causerLabel(entry: AuditLogEntry): string {
    return entry.causerName ?? t('admin.auditLog.system');
}

/**
 * The feed holds only the latest entries, so the search and filters narrow
 * those and never reach further back.
 */
const columns: ListingColumn<AuditLogEntry>[] = [
    {
        id: 'createdAt',
        label: t('admin.auditLog.columns.time'),
        sortBy: (entry) => instantSortValue(entry.createdAt),
        sortDescFirst: true,
    },
    {
        id: 'event',
        label: t('admin.auditLog.columns.event'),
        sortBy: (entry) => eventLabel(entry.event),
        searchBy: (entry) => eventLabel(entry.event),
        filterBy: (entry) => eventLabel(entry.event),
    },
    {
        id: 'description',
        label: t('admin.auditLog.columns.description'),
        searchBy: (entry) => entry.description,
    },
    {
        id: 'subject',
        label: t('admin.auditLog.columns.subject'),
        sortBy: (entry) => entry.subjectType,
        searchBy: (entry) =>
            entry.subjectType ? [subjectName(entry), entry.subjectType] : null,
        filterBy: (entry) => entry.subjectType,
    },
    {
        id: 'causer',
        label: t('admin.auditLog.columns.causer'),
        sortBy: causerLabel,
        searchBy: causerLabel,
        filterBy: causerLabel,
    },
    {
        id: 'origin',
        label: t('admin.auditLog.columns.origin'),
        searchBy: (entry) => entry.ipAddress,
    },
];
</script>

<template>
    <Head :title="$t('nav.auditLog')" />

    <R10Page>
        <StepHeader
            :eyebrow="$t('admin.eyebrow')"
            :title="$t('nav.auditLog')"
            :lead="$t('admin.auditLog.lead')"
        />

        <R10Table
            :columns="columns"
            :rows="entries"
            :search-placeholder="$t('admin.auditLog.searchPlaceholder')"
            :no-matches-text="$t('admin.auditLog.noMatches')"
            row-test-id="audit-log-row"
            :empty-text="$t('admin.auditLog.empty')"
            :error-text="$t('admin.auditLog.error')"
        >
            <template #row="{ row: entry }">
                <td
                    class="px-5 py-4 align-top font-medium whitespace-nowrap text-r10-ink"
                >
                    {{ formatLocalTimestamp(entry.createdAt) }}
                </td>
                <td class="px-5 py-4 align-top whitespace-nowrap">
                    <R10Pill :tone="eventTone(entry.event)">
                        {{ eventLabel(entry.event) }}
                    </R10Pill>
                </td>
                <td class="px-5 py-4 align-top text-r10-ink">
                    {{ entry.description }}
                </td>
                <td class="px-5 py-4 align-top whitespace-nowrap">
                    <template v-if="entry.subjectType">
                        <!-- Through to the record itself, for a reader who may
                             open it; the ones who may not read the same name as
                             plain text. -->
                        <TextLink
                            v-if="entry.subjectUrl"
                            :href="entry.subjectUrl"
                            class="block"
                            data-test="audit-log-subject-link"
                        >
                            {{ subjectName(entry) }}
                        </TextLink>
                        <span v-else class="block text-r10-ink">
                            {{ subjectName(entry) }}
                        </span>
                        <span class="block text-r10-grey-500">
                            {{ entry.subjectType }}
                        </span>
                    </template>
                    <template v-else>
                        <span class="text-r10-grey-500">—</span>
                    </template>
                </td>
                <td class="px-5 py-4 align-top whitespace-nowrap">
                    <span v-if="entry.causerName" class="text-r10-ink">
                        {{ entry.causerName }}
                    </span>
                    <R10Pill
                        v-else
                        tone="muted"
                        data-test="audit-log-system-actor"
                    >
                        {{ $t('admin.auditLog.system') }}
                    </R10Pill>
                </td>
                <td class="px-5 py-4 align-top" data-test="audit-log-origin">
                    <template v-if="entry.ipAddress || entry.userAgent">
                        <span
                            class="block font-mono whitespace-nowrap text-r10-ink"
                        >
                            {{ entry.ipAddress ?? '—' }}
                        </span>
                        <!-- A user-agent runs long; the row shows its start and
                             the whole of it on hover. -->
                        <span
                            v-if="entry.userAgent"
                            class="block max-w-56 truncate text-r10-grey-500"
                            :title="entry.userAgent"
                        >
                            {{ entry.userAgent }}
                        </span>
                    </template>
                    <span v-else class="text-r10-grey-500">—</span>
                </td>
            </template>
        </R10Table>
    </R10Page>
</template>
