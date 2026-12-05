<script setup lang="ts">
import R10Notice from '@/components/r10/R10Notice.vue';

/**
 * The editor's reminder that the plan on screen is ahead of the one the server
 * holds: until it is saved, nobody else sees these changes, and the PDF and
 * the share link stay shut so no copy of them leaves this browser. See
 * docs/adr/0004-guarding-against-unsaved-plan-copies.md.
 */
</script>

<template>
    <R10Notice data-test="unsaved-changes" role="status">
        <div class="mb-0.5 font-r10-body text-sm font-bold">
            Salvestamata muudatused
        </div>
        <div class="text-[13px] leading-normal">
            Teised ei näe neid enne salvestamist. Vajuta salvestamise nuppu
            "Ülevaade" lehel.
        </div>
    </R10Notice>
</template>
