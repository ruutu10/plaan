<script setup lang="ts">
import { Form } from '@inertiajs/vue3';
import { ShieldCheck } from '@lucide/vue';
import { onUnmounted, ref } from 'vue';
import TwoFactorRecoveryCodes from '@/components/account/two-factor/TwoFactorRecoveryCodes.vue';
import TwoFactorSetupModal from '@/components/account/two-factor/TwoFactorSetupModal.vue';
import Heading from '@/components/common/Heading.vue';
import R10Button from '@/components/r10/R10Button.vue';
import { useTwoFactorAuth } from '@/composables/useTwoFactorAuth';
import { disable, enable } from '@/routes/two-factor';

export type Props = {
    canManageTwoFactor?: boolean;
    requiresConfirmation?: boolean;
    twoFactorEnabled?: boolean;
};

withDefaults(defineProps<Props>(), {
    canManageTwoFactor: false,
    requiresConfirmation: false,
    twoFactorEnabled: false,
});

const { hasSetupData, clearTwoFactorAuthData } = useTwoFactorAuth();
const showSetupModal = ref<boolean>(false);

onUnmounted(() => clearTwoFactorAuthData());
</script>

<template>
    <div v-if="canManageTwoFactor" class="space-y-6">
        <Heading
            variant="small"
            title="Kaheastmeline autentimine"
            description="Halda oma kaheastmelise autentimise seadeid"
        />

        <div
            v-if="!twoFactorEnabled"
            class="flex flex-col items-start justify-start space-y-4"
        >
            <p class="text-sm text-muted-foreground">
                Kui lülitad kaheastmelise autentimise sisse, küsitakse
                sisselogimisel sinult turvakoodi. Selle koodi leiad oma telefoni
                TOTP-autentimisrakendusest.
            </p>

            <div>
                <R10Button v-if="hasSetupData" @click="showSetupModal = true">
                    <ShieldCheck class="h-4 w-4" />Jätka seadistamist
                </R10Button>
                <Form
                    v-else
                    v-bind="enable.form()"
                    @success="showSetupModal = true"
                    #default="{ processing }"
                >
                    <R10Button type="submit" :disabled="processing">
                        Luba 2FA
                    </R10Button>
                </Form>
            </div>
        </div>

        <div v-else class="flex flex-col items-start justify-start space-y-4">
            <p class="text-sm text-muted-foreground">
                Sisselogimisel küsitakse sinult juhuslikku turvakoodi, mille
                leiad oma telefoni TOTP-autentimisrakendusest.
            </p>

            <div class="relative inline">
                <Form v-bind="disable.form()" #default="{ processing }">
                    <R10Button
                        variant="danger"
                        type="submit"
                        :disabled="processing"
                    >
                        Keela 2FA
                    </R10Button>
                </Form>
            </div>

            <TwoFactorRecoveryCodes />
        </div>

        <TwoFactorSetupModal
            v-model:isOpen="showSetupModal"
            :requiresConfirmation="requiresConfirmation"
            :twoFactorEnabled="twoFactorEnabled"
        />
    </div>
</template>
