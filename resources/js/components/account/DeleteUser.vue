<script setup lang="ts">
import { Form } from '@inertiajs/vue3';
import { TriangleAlert } from '@lucide/vue';
import { ref, useTemplateRef } from 'vue';
import ProfileController from '@/actions/App/Http/Controllers/Settings/ProfileController';
import Heading from '@/components/common/Heading.vue';
import PasswordInput from '@/components/common/PasswordInput.vue';
import R10Button from '@/components/r10/R10Button.vue';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';

const passwordInput = useTemplateRef('passwordInput');
const open = ref(false);
</script>

<template>
    <div class="space-y-6">
        <Heading
            variant="small"
            :title="$t('account.delete.title')"
            :description="$t('account.delete.description')"
        />

        <div
            class="space-y-4 rounded-lg border-2 border-r10-orange bg-r10-orange-100 p-4"
        >
            <div class="flex gap-3 text-r10-grey-700">
                <TriangleAlert
                    class="mt-0.5 h-5 w-5 shrink-0 text-r10-orange-700"
                />
                <div class="space-y-0.5">
                    <p class="font-bold text-r10-ink">
                        {{ $t('account.delete.warningTitle') }}
                    </p>
                    <p class="text-sm">
                        {{ $t('account.delete.warning') }}
                    </p>
                </div>
            </div>

            <R10Button
                variant="danger"
                data-test="delete-user-button"
                @click="open = true"
            >
                {{ $t('account.delete.title') }}
            </R10Button>
        </div>

        <Dialog :open="open" @update:open="open = $event">
            <DialogContent class="bg-r10-paper font-r10-body text-r10-grey-700">
                <Form
                    v-bind="ProfileController.destroy.form()"
                    reset-on-success
                    @error="() => passwordInput?.focus()"
                    :options="{
                        preserveScroll: true,
                    }"
                    class="flex flex-col gap-6"
                    v-slot="{ errors, processing, reset, clearErrors }"
                >
                    <DialogHeader>
                        <DialogTitle
                            class="font-r10-display text-xl font-bold tracking-[0.02em] text-r10-ink uppercase"
                        >
                            {{ $t('account.delete.confirmTitle') }}
                        </DialogTitle>
                        <DialogDescription
                            class="text-[15px] text-r10-grey-500"
                        >
                            {{ $t('account.delete.confirmDescription') }}
                        </DialogDescription>
                    </DialogHeader>

                    <PasswordInput
                        id="password"
                        name="password"
                        ref="passwordInput"
                        :label="$t('common.fields.password')"
                        :placeholder="$t('common.fields.password')"
                        :error="errors.password"
                    />

                    <div class="flex items-center justify-end gap-3">
                        <R10Button
                            variant="outline"
                            @click="
                                () => {
                                    clearErrors();
                                    reset();
                                    open = false;
                                }
                            "
                        >
                            {{ $t('common.actions.cancel') }}
                        </R10Button>

                        <R10Button
                            type="submit"
                            variant="danger"
                            :disabled="processing"
                            data-test="confirm-delete-user-button"
                        >
                            {{ $t('account.delete.title') }}
                        </R10Button>
                    </div>
                </Form>
            </DialogContent>
        </Dialog>
    </div>
</template>
