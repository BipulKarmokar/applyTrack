<script setup>
import ApplicationStatusBadge from '@/components/applications/ApplicationStatusBadge.vue';
import EmptyState from '@/components/applications/EmptyState.vue';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import AppLayout from '@/layouts/AppLayout.vue';
import { Head, Link } from '@inertiajs/vue3';
import {
    AlertCircle,
    BarChart3,
    BriefcaseBusiness,
    CalendarClock,
    CheckCircle2,
    Clock3,
    Plus,
    TrendingUp,
} from 'lucide-vue-next';
import { computed } from 'vue';

const props = defineProps({
    metrics: { type: Object, required: true },
    statusBreakdown: { type: Array, required: true },
    upcomingInterviews: { type: Array, required: true },
    overdueTasks: { type: Array, required: true },
    recentActivity: { type: Array, required: true },
});

const breadcrumbs = [
    { title: 'Dashboard', href: '/dashboard' },
];

const maxStatusCount = computed(() => Math.max(1, ...props.statusBreakdown.map((item) => item.count)));

const formatDateTime = (value) => {
    if (!value) {
        return 'Not scheduled';
    }

    return new Intl.DateTimeFormat('en', {
        month: 'short',
        day: 'numeric',
        hour: 'numeric',
        minute: '2-digit',
    }).format(new Date(value));
};
</script>

<template>
    <Head title="Dashboard" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex flex-1 flex-col gap-5 p-4 md:gap-6 md:p-6">
            <div class="flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
                <div>
                    <p class="text-sm font-medium text-muted-foreground">ApplyTrack CRM</p>
                    <h1 class="text-2xl font-semibold tracking-normal">Dashboard</h1>
                    <p class="mt-1 max-w-2xl text-sm text-muted-foreground">
                        A focused command center for active roles, interview prep, and follow-up work.
                    </p>
                </div>

                <div class="flex w-full flex-wrap gap-2 sm:w-auto">
                    <Button as-child class="w-full sm:w-auto">
                        <Link :href="route('applications.create')">
                            <Plus />
                            New application
                        </Link>
                    </Button>
                </div>
            </div>

            <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-4">
                <Card>
                    <CardHeader class="flex flex-row items-center justify-between space-y-0 pb-2">
                        <CardTitle class="text-sm font-medium text-muted-foreground">Active applications</CardTitle>
                        <BriefcaseBusiness class="size-4 text-muted-foreground" />
                    </CardHeader>
                    <CardContent>
                        <div class="text-2xl font-semibold">{{ metrics.activeApplications }}</div>
                        <p class="text-xs text-muted-foreground">Saved through offer stages</p>
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader class="flex flex-row items-center justify-between space-y-0 pb-2">
                        <CardTitle class="text-sm font-medium text-muted-foreground">Interviews this week</CardTitle>
                        <CalendarClock class="size-4 text-muted-foreground" />
                    </CardHeader>
                    <CardContent>
                        <div class="text-2xl font-semibold">{{ metrics.interviewsThisWeek }}</div>
                        <p class="text-xs text-muted-foreground">Scheduled in the next 7 days</p>
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader class="flex flex-row items-center justify-between space-y-0 pb-2">
                        <CardTitle class="text-sm font-medium text-muted-foreground">Overdue tasks</CardTitle>
                        <AlertCircle class="size-4 text-muted-foreground" />
                    </CardHeader>
                    <CardContent>
                        <div class="text-2xl font-semibold">{{ metrics.overdueTasks }}</div>
                        <p class="text-xs text-muted-foreground">Open follow-ups past due</p>
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader class="flex flex-row items-center justify-between space-y-0 pb-2">
                        <CardTitle class="text-sm font-medium text-muted-foreground">Response rate</CardTitle>
                        <TrendingUp class="size-4 text-muted-foreground" />
                    </CardHeader>
                    <CardContent>
                        <div class="text-2xl font-semibold">{{ metrics.responseRate }}%</div>
                        <p class="text-xs text-muted-foreground">Applications with recruiter response</p>
                    </CardContent>
                </Card>
            </div>

            <div class="grid min-w-0 gap-6 xl:grid-cols-[minmax(0,1fr)_380px]">
                <Card>
                    <CardHeader>
                        <CardTitle class="flex items-center gap-2">
                            <BarChart3 class="size-5" />
                            Pipeline by status
                        </CardTitle>
                    </CardHeader>
                    <CardContent class="space-y-4">
                        <div v-for="status in statusBreakdown" :key="status.status" class="grid gap-2 sm:grid-cols-[120px_1fr_48px] sm:items-center">
                            <ApplicationStatusBadge :status="status.status" />
                            <div class="h-2 overflow-hidden rounded-full bg-muted">
                                <div class="h-full rounded-full bg-primary" :style="{ width: `${(status.count / maxStatusCount) * 100}%` }" />
                            </div>
                            <div class="text-sm font-medium sm:text-right">{{ status.count }}</div>
                        </div>
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader>
                        <CardTitle class="flex items-center gap-2">
                            <Clock3 class="size-5" />
                            Recent activity
                        </CardTitle>
                    </CardHeader>
                    <CardContent>
                        <div v-if="recentActivity.length" class="space-y-4">
                            <Link
                                v-for="item in recentActivity"
                                :key="item.id"
                                :href="route('applications.show', item.application_id)"
                                class="block rounded-lg border p-3 transition-colors hover:bg-muted/50"
                            >
                                <div class="flex items-start justify-between gap-3">
                                    <div class="min-w-0">
                                        <p class="truncate text-sm font-medium">{{ item.title }}</p>
                                        <p class="text-xs text-muted-foreground">{{ item.company }}</p>
                                    </div>
                                    <ApplicationStatusBadge :status="item.status" />
                                </div>
                                <p class="mt-2 text-sm text-muted-foreground">{{ item.description }}</p>
                                <p class="mt-2 text-xs text-muted-foreground">{{ formatDateTime(item.updated_at) }}</p>
                            </Link>
                        </div>
                        <EmptyState v-else title="No activity yet" description="Application updates will appear here once your pipeline starts moving.">
                            <template #icon>
                                <Clock3 class="size-5 text-muted-foreground" />
                            </template>
                        </EmptyState>
                    </CardContent>
                </Card>
            </div>

            <div class="grid gap-6 xl:grid-cols-2">
                <Card>
                    <CardHeader>
                        <CardTitle class="flex items-center gap-2">
                            <CalendarClock class="size-5" />
                            Upcoming interviews
                        </CardTitle>
                    </CardHeader>
                    <CardContent>
                        <div v-if="upcomingInterviews.length" class="divide-y">
                            <Link
                                v-for="interview in upcomingInterviews"
                                :key="interview.id"
                                :href="route('applications.show', interview.application.id)"
                                class="flex flex-col gap-1 py-3 first:pt-0 last:pb-0 sm:flex-row sm:items-center sm:justify-between"
                            >
                                <div>
                                    <p class="font-medium">{{ interview.application.title }}</p>
                                    <p class="text-sm text-muted-foreground">{{ interview.application.company }} / {{ interview.type.replace('_', ' ') }}</p>
                                </div>
                                <div class="text-sm text-muted-foreground sm:text-right">
                                    <p>{{ formatDateTime(interview.scheduled_at) }}</p>
                                    <p>{{ interview.location || 'Location not set' }}</p>
                                </div>
                            </Link>
                        </div>
                        <EmptyState v-else title="No interviews this week" description="Scheduled interviews in the next seven days will show up here.">
                            <template #icon>
                                <CalendarClock class="size-5 text-muted-foreground" />
                            </template>
                        </EmptyState>
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader>
                        <CardTitle class="flex items-center gap-2">
                            <CheckCircle2 class="size-5" />
                            Overdue tasks
                        </CardTitle>
                    </CardHeader>
                    <CardContent>
                        <div v-if="overdueTasks.length" class="divide-y">
                            <Link
                                v-for="task in overdueTasks"
                                :key="task.id"
                                :href="route('applications.show', task.application.id)"
                                class="flex flex-col gap-1 py-3 first:pt-0 last:pb-0 sm:flex-row sm:items-center sm:justify-between"
                            >
                                <div>
                                    <p class="font-medium">{{ task.title }}</p>
                                    <p class="text-sm text-muted-foreground">{{ task.application.title }} / {{ task.application.company }}</p>
                                </div>
                                <div class="text-sm text-muted-foreground sm:text-right">
                                    <p>Due {{ formatDateTime(task.due_at) }}</p>
                                    <p class="capitalize">{{ task.priority }} priority</p>
                                </div>
                            </Link>
                        </div>
                        <EmptyState v-else title="No overdue tasks" description="Open tasks past their due date will appear here for quick triage.">
                            <template #icon>
                                <CheckCircle2 class="size-5 text-muted-foreground" />
                            </template>
                        </EmptyState>
                    </CardContent>
                </Card>
            </div>
        </div>
    </AppLayout>
</template>
