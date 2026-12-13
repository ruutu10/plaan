<script setup lang="ts">
import { Head, useHttp } from '@inertiajs/vue3';
import { Download } from '@lucide/vue';
import { computed, ref } from 'vue';
import { store as startDownload } from '@/actions/App/Http/Controllers/RecordingDownloadController';
import R10Button from '@/components/r10/R10Button.vue';
import R10Pill from '@/components/r10/R10Pill.vue';
import R10Layout from '@/layouts/R10Layout.vue';
import { formatLocalDate } from '@/lib/date';
import { t } from '@/lib/i18n';
import type {
    RecordingDownloadLinkSource,
    RecordingDownloadPerformance,
} from '@/types/technicalPlan';

/**
 * What a recording download link opens. Opening it downloads nothing: mail and
 * chat services open every link they carry, so only the button starts the
 * download, by asking for a short-lived address and sending the browser there.
 */
const props = defineProps<{
    /** The link's own key, which the button hands back to start the download. */
    token: string;
    performance: RecordingDownloadPerformance | null;
    /** Left out when the library could not be asked just now. */
    file: { name: string; sizeLabel: string } | null;
    /** Whether there is a video to download at all. */
    available: boolean;
    /** The topics the night touched on, as the recording's plot tags hold them. */
    plotTags: string[];
    /** Whether a model read the tags off the subtitles, rather than the crew. */
    plotTagsAreGenerated: boolean;
    /** The link holder's name, while their account still exists. */
    linkHolder: string | null;
    source: RecordingDownloadLinkSource;
    /** ISO 8601 UTC instant. */
    expiresAt: string | null;
}>();

const request = useHttp<Record<string, never>, { url: string }>();

const failure = ref<string | null>(null);
const started = ref(false);

const holderLabel = computed(() =>
    props.source === 'email'
        ? t('recordings.download.sentTo')
        : t('recordings.download.sharedBy'),
);

const when = computed(() =>
    [props.performance?.date, props.performance?.startTime]
        .filter((part) => part && part !== '—')
        .join(t('recordings.download.at')),
);

/** The server's words for why not, when it gave any. */
function refusal(error: unknown): string {
    const response = (error as { response?: { data?: unknown } }).response;

    if (typeof response?.data === 'string') {
        try {
            const body = JSON.parse(response.data) as { message?: unknown };

            if (typeof body.message === 'string') {
                return body.message;
            }
        } catch {
            // Not JSON: fall through to the general words.
        }
    }

    return t('recordings.download.failed');
}

async function begin(): Promise<void> {
    failure.value = null;

    try {
        const { url } = await request.submit(startDownload(props.token));
        started.value = true;
        window.location.assign(url);
    } catch (error) {
        failure.value = refusal(error);
    }
}
</script>

<template>
    <Head :title="$t('recordings.download.pageTitle')">
        <meta name="robots" content="noindex, nofollow" />
        <meta name="referrer" content="no-referrer" />
    </Head>

    <R10Layout :title="$t('performances.fields.recording')">
        <main class="mx-auto max-w-[640px] px-4 pt-10 pb-16 sm:px-6">
            <article
                class="space-y-6 rounded-[22px] border border-r10-grey-200 bg-white px-5 py-8 shadow-[0_6px_18px_rgba(10,14,23,0.1)] sm:px-10 sm:py-10"
                data-test="recording-download-page"
            >
                <header v-if="performance" class="space-y-1">
                    <h1
                        class="font-r10-display text-2xl font-bold text-r10-navy"
                        data-test="recording-download-title"
                    >
                        {{ performance.formatName }}
                    </h1>
                    <p class="text-[15px] text-r10-grey-500">
                        <span v-if="performance.performer !== '—'">
                            {{ performance.performer }} ·
                        </span>
                        <span v-if="when">{{ when }}</span>
                        <span v-if="performance.location">
                            · {{ performance.location }}
                        </span>
                    </p>
                </header>
                <h1
                    v-else
                    class="font-r10-display text-2xl font-bold text-r10-navy"
                >
                    {{ $t('recordings.download.title') }}
                </h1>

                <section
                    v-if="plotTags.length > 0"
                    class="space-y-2"
                    data-test="recording-download-topics"
                >
                    <h2
                        class="font-r10-display text-sm font-bold tracking-[0.04em] text-r10-ink uppercase"
                    >
                        {{ $t('recordings.download.topics') }}
                    </h2>
                    <div class="flex flex-wrap gap-1.5">
                        <R10Pill
                            v-for="tag in plotTags"
                            :key="tag"
                            tone="accent"
                            size="md"
                        >
                            {{ tag }}
                        </R10Pill>
                    </div>
                    <p
                        v-if="plotTagsAreGenerated"
                        class="text-[13px] text-r10-grey-500"
                    >
                        {{ $t('recordings.download.topicsGenerated') }}
                    </p>
                </section>

                <dl
                    class="grid grid-cols-[auto_1fr] gap-x-4 gap-y-2 text-[15px]"
                >
                    <template v-if="file">
                        <dt class="text-r10-grey-500">
                            {{ $t('recordings.download.file') }}
                        </dt>
                        <dd
                            class="font-medium break-all text-r10-ink"
                            data-test="recording-download-file"
                        >
                            {{ file.name }}
                            <span class="font-normal text-r10-grey-500">
                                ({{ file.sizeLabel }})
                            </span>
                        </dd>
                    </template>
                    <template v-if="linkHolder">
                        <dt class="text-r10-grey-500">{{ holderLabel }}</dt>
                        <dd data-test="recording-download-holder">
                            {{ linkHolder }}
                        </dd>
                    </template>
                    <template v-if="expiresAt">
                        <dt class="text-r10-grey-500">
                            {{ $t('recordings.download.validUntil') }}
                        </dt>
                        <dd>{{ formatLocalDate(expiresAt) }}</dd>
                    </template>
                </dl>

                <div v-if="available" class="space-y-3">
                    <R10Button
                        size="lg"
                        :disabled="request.processing || started"
                        data-test="recording-download-start"
                        @click="begin"
                    >
                        <Download class="h-4 w-4" />
                        {{ $t('recordings.download.start') }}
                    </R10Button>
                    <p
                        v-if="started"
                        class="text-[14px] text-r10-grey-500"
                        role="status"
                    >
                        {{ $t('recordings.download.started') }}
                    </p>
                    <p
                        v-if="failure"
                        class="text-[14px] text-r10-error"
                        role="alert"
                        data-test="recording-download-error"
                    >
                        {{ failure }}
                    </p>
                </div>
                <p
                    v-else
                    class="rounded-lg bg-r10-grey-100 p-4 text-[15px]"
                    data-test="recording-download-unavailable"
                >
                    {{ $t('recordings.download.unavailable') }}
                </p>

                <p class="text-[13px] text-r10-grey-500">
                    {{ $t('recordings.download.shareWarning') }}
                </p>
            </article>
        </main>
    </R10Layout>
</template>
