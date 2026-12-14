<script setup lang="ts">
import { Form } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import R10Button from '@/components/r10/R10Button.vue';
import R10Input from '@/components/r10/R10Input.vue';
import R10Select from '@/components/r10/R10Select.vue';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { store as storeInvitation } from '@/routes/teams/invitations';
import type { RoleOption, Team } from '@/types';

const props = defineProps<{ team: Team; availableRoles: RoleOption[] }>();

const open = defineModel<boolean>('open', { required: true });

const inviteRole = ref<string | number>('member');
/** Bumped to remount the form, which is how a closed dialog forgets what was typed. */
const formKey = ref(0);

const roleOptions = computed(() =>
    props.availableRoles.map((role) => ({
        value: role.value,
        label: role.label,
    })),
);

function change(value: boolean): void {
    open.value = value;

    if (!value) {
        inviteRole.value = 'member';
        formKey.value++;
    }
}
</script>

<template>
    <Dialog :open="open" @update:open="change">
        <DialogContent class="bg-r10-paper font-r10-body text-r10-grey-700">
            <Form
                :key="formKey"
                v-bind="storeInvitation.form(team.slug)"
                v-slot="{ errors, processing }"
                class="flex flex-col gap-6"
                @success="open = false"
            >
                <DialogHeader>
                    <DialogTitle
                        class="font-r10-display text-xl font-bold tracking-[0.02em] text-r10-ink uppercase"
                    >
                        {{ $t('teams.invite.title') }}
                    </DialogTitle>
                    <DialogDescription class="text-[15px] text-r10-grey-500">
                        {{ $t('teams.invite.description') }}
                    </DialogDescription>
                </DialogHeader>

                <R10Input
                    name="email"
                    type="email"
                    :label="$t('common.fields.email')"
                    required
                    :placeholder="$t('common.fields.emailPlaceholder')"
                    data-test="invite-email"
                    :error="errors.email"
                />

                <R10Select
                    v-model="inviteRole"
                    name="role"
                    :label="$t('common.fields.role')"
                    required
                    :options="roleOptions"
                    :error="errors.role"
                    data-test="invite-role"
                />

                <div class="flex items-center justify-end gap-3">
                    <R10Button variant="outline" @click="change(false)">
                        {{ $t('common.actions.cancel') }}
                    </R10Button>

                    <R10Button
                        type="submit"
                        data-test="invite-submit"
                        :disabled="processing"
                    >
                        {{ $t('teams.invite.submit') }}
                    </R10Button>
                </div>
            </Form>
        </DialogContent>
    </Dialog>
</template>
