<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';
import AppSettingsController from '@/actions/App/Http/Controllers/Admin/AppSettingsController';
import Heading from '@/components/Heading.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { Checkbox } from '@/components/ui/checkbox';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { edit as settingsEdit } from '@/routes/admin/settings';

const props = defineProps<{
    settings: {
        registration_allow_role_selection: boolean;
    };
}>();

const { t } = useI18n();

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'nav.settings', href: settingsEdit() }],
    },
});

const form = useForm({
    registration_allow_role_selection:
        props.settings.registration_allow_role_selection,
});

function submit(): void {
    form.put(AppSettingsController.update.url(), {
        preserveScroll: true,
    });
}
</script>

<template>
    <Head :title="t('admin.appSettingsTitle')" />

    <div class="flex flex-col gap-6 p-4 md:p-6">
        <Heading
            :title="t('admin.appSettingsTitle')"
            :description="t('admin.appSettingsDescription')"
        />

        <Card class="max-w-2xl">
            <CardHeader>
                <CardTitle>{{ t('admin.registrationSettings') }}</CardTitle>
                <CardDescription>{{
                    t('admin.registrationSettingsDescription')
                }}</CardDescription>
            </CardHeader>
            <CardContent>
                <form class="space-y-6" @submit.prevent="submit">
                    <div class="flex items-start gap-3">
                        <Checkbox
                            id="registration_allow_role_selection"
                            :checked="form.registration_allow_role_selection"
                            @update:checked="
                                (value) =>
                                    (form.registration_allow_role_selection =
                                        value === true)
                            "
                        />
                        <div class="grid gap-1.5">
                            <Label
                                for="registration_allow_role_selection"
                                class="leading-none"
                            >
                                {{ t('admin.allowRegistrationRoleSelection') }}
                            </Label>
                            <p class="text-sm text-muted-foreground">
                                {{
                                    t(
                                        'admin.allowRegistrationRoleSelectionHelp',
                                    )
                                }}
                            </p>
                            <InputError
                                :message="
                                    form.errors
                                        .registration_allow_role_selection
                                "
                            />
                        </div>
                    </div>

                    <Button type="submit" :disabled="form.processing">
                        <Spinner v-if="form.processing" />
                        {{ t('common.save') }}
                    </Button>
                </form>
            </CardContent>
        </Card>
    </div>
</template>
