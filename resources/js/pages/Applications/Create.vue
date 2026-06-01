<script setup>
import ApplicationForm from '@/components/applications/ApplicationForm.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import { Head } from '@inertiajs/vue3';

defineProps({
    application: { type: Object, default: () => ({}) },
    statusOptions: { type: Array, required: true },
    priorityOptions: { type: Array, required: true },
    sourceOptions: { type: Array, required: true },
});

const breadcrumbs = [
    { title: 'Applications', href: '/applications' },
    { title: 'New', href: '/applications/create' },
];
</script>

<template>
    <Head title="New Application" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="mx-auto flex w-full max-w-5xl flex-1 flex-col gap-6 p-4 md:p-6">
            <div>
                <p class="text-sm font-medium text-muted-foreground">Pipeline intake</p>
                <h1 class="text-2xl font-semibold tracking-normal">Add application</h1>
                <p class="mt-1 max-w-2xl text-sm text-muted-foreground">
                    Capture the role, company, source, and timing details that make follow-up work easier later.
                </p>
            </div>

            <ApplicationForm
                :application="application"
                :status-options="statusOptions"
                :priority-options="priorityOptions"
                :source-options="sourceOptions"
                :action="route('applications.store')"
                :cancel-href="route('applications.index')"
                submit-label="Create application"
            />
        </div>
    </AppLayout>
</template>
