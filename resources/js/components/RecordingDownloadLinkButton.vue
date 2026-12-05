<script setup lang="ts">
import { useHttp } from '@inertiajs/vue3';
import { Link2 } from '@lucide/vue';
import { ref } from 'vue';
import { toast } from 'vue-sonner';
import { store as createDownloadLink } from '@/actions/App/Http/Controllers/PerformanceRecordingController';
import { formatLocalDate } from '@/lib/date';

/**
 * Makes a fresh link that downloads a night's video with no login, and copies
 * it. Every press makes a new link, put down to whoever pressed it.
 */
const props = defineProps<{
    performanceId: number;
    /** How long a link made now stays good for. */
    lifetimeDays: number;
}>();

interface CreatedLink {
    url: string;
    /** ISO 8601 UTC instant. */
    expiresAt: string | null;
}

const request = useHttp<Record<string, never>, CreatedLink>();

/** The last link made here: shown in full in case the clipboard refused it. */
const created = ref<CreatedLink | null>(null);

async function copyToClipboard(url: string): Promise<boolean> {
    try {
        await navigator.clipboard.writeText(url);

        return true;
    } catch {
        return false;
    }
}

async function createAndCopy(): Promise<void> {
    let link: CreatedLink;

    try {
        link = await request.submit(createDownloadLink(props.performanceId));
    } catch {
        toast.error('Allalaadimislingi loomine ebaõnnestus.');

        return;
    }

    created.value = link;

    if (await copyToClipboard(link.url)) {
        toast.success('Allalaadimislink kopeeritud.');
    } else {
        toast.info('Link on loodud. Kopeeri see allolevast väljast.');
    }
}

function selectAll(event: FocusEvent): void {
    (event.target as HTMLInputElement).select();
}
</script>

<template>
    <div class="flex flex-col gap-1" data-test="recording-download-link">
        <button
            type="button"
            :disabled="request.processing"
            data-test="recording-download-link-copy"
            class="inline-flex w-fit cursor-pointer items-center gap-1.5 font-medium text-r10-navy underline underline-offset-2 hover:text-r10-orange-700 disabled:cursor-wait disabled:opacity-60"
            @click="createAndCopy"
        >
            <Link2 class="h-3.5 w-3.5" />
            Kopeeri allalaadimislink
        </button>
        <input
            v-if="created"
            :value="created.url"
            readonly
            aria-label="Allalaadimislink"
            data-test="recording-download-link-url"
            class="w-full max-w-md rounded border border-r10-grey-200 bg-white px-2 py-1 text-[13px] text-r10-ink"
            @focus="selectAll"
        />
        <span
            class="text-[13px] text-r10-grey-500"
            data-test="recording-download-link-note"
        >
            Selle lingiga saab videot alla laadida Plaani sisse logimata - jaga
            linki ainult esinejatega.
            <template v-if="created?.expiresAt">
                Kehtib kuni {{ formatLocalDate(created.expiresAt) }}.
            </template>
            <template v-else>Kehtib {{ lifetimeDays }} päeva.</template>
        </span>
    </div>
</template>
