<script setup>
import ApplicationPreviewDialog from '@/components/applications/ApplicationPreviewDialog.vue';
import EmptyState from '@/components/applications/EmptyState.vue';
import { Button } from '@/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuLabel,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import AppLayout from '@/layouts/AppLayout.vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { ArrowRight, BriefcaseBusiness, KanbanSquare, List, MoreHorizontal, Plus } from 'lucide-vue-next';
import { ref, watch } from 'vue';

const props = defineProps({
    columns: { type: Array, required: true },
    initialModal: { type: Object, default: null },
    statusOptions: { type: Array, required: true },
});

const breadcrumbs = [
    { title: 'Applications', href: '/applications' },
];

const draggedApplication = ref(null);
const dragOverStatus = ref(null);
const dragOverApplicationId = ref(null);
const justDragged = ref(false);
const selectedApplication = ref(null);
const previewDialogOpen = ref(false);
const previewLoading = ref(false);
const previewStartsEditing = ref(false);
const modalStatusOptions = ref([]);
const modalPriorityOptions = ref([]);
const modalSourceOptions = ref([]);

const cloneColumns = (columns) => columns.map((column) => ({
    ...column,
    count: column.applications.length,
    applications: column.applications.map((application) => ({
        ...application,
        company: { ...application.company },
    })),
}));

const localColumns = ref(cloneColumns(props.columns));

watch(
    () => props.columns,
    (columns) => {
        localColumns.value = cloneColumns(columns);
    },
    { deep: true },
);

const setModalOptions = (payload) => {
    modalStatusOptions.value = payload?.statusOptions || [];
    modalPriorityOptions.value = payload?.priorityOptions || [];
    modalSourceOptions.value = payload?.sourceOptions || [];
};

const setApplicationUrl = (url) => {
    window.history.pushState({}, '', url);
};

const fetchApplicationModal = async (application) => {
    const response = await fetch(route('applications.modal', application.id), {
        headers: {
            Accept: 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
        },
    });

    if (!response.ok) {
        return null;
    }

    const payload = await response.json();
    setModalOptions(payload);

    return payload.application;
};

const openPreview = async (application, updateUrl = true, startEditing = false) => {
    selectedApplication.value = null;
    previewStartsEditing.value = startEditing;
    previewDialogOpen.value = true;
    previewLoading.value = true;

    if (updateUrl) {
        setApplicationUrl(route('applications.show', application.id));
    }

    try {
        selectedApplication.value = await fetchApplicationModal(application);
    } finally {
        previewLoading.value = false;
    }
};

const closePreview = () => {
    previewDialogOpen.value = false;
    selectedApplication.value = null;
    previewStartsEditing.value = false;
    setApplicationUrl(route('applications.index'));
};

const refreshPreview = async () => {
    if (!selectedApplication.value) {
        return;
    }

    selectedApplication.value = await fetchApplicationModal(selectedApplication.value);
};

const handlePreviewOpenChange = (open) => {
    if (open) {
        previewDialogOpen.value = true;
        return;
    }

    closePreview();
};

if (props.initialModal?.application) {
    setModalOptions(props.initialModal);
    selectedApplication.value = props.initialModal.application;
    previewDialogOpen.value = true;
}

const findColumn = (status) => localColumns.value.find((column) => column.status === status);

const syncColumnCounts = () => {
    localColumns.value = localColumns.value.map((column) => ({
        ...column,
        count: column.applications.length,
    }));
};

const removeApplicationFromColumns = (applicationId) => {
    for (const column of localColumns.value) {
        const index = column.applications.findIndex((application) => application.id === applicationId);

        if (index !== -1) {
            return {
                application: column.applications.splice(index, 1)[0],
            };
        }
    }

    return null;
};

const insertApplicationIntoColumn = (application, status, beforeApplicationId = null) => {
    const column = findColumn(status);

    if (!column) {
        return [];
    }

    const movedApplication = {
        ...application,
        status,
    };
    const targetIndex = beforeApplicationId
        ? column.applications.findIndex((item) => item.id === beforeApplicationId)
        : -1;

    if (targetIndex === -1) {
        column.applications.push(movedApplication);
    } else {
        column.applications.splice(targetIndex, 0, movedApplication);
    }

    return column.applications.map((item) => item.id);
};

const persistApplicationOrder = (application, status, orderedIds, fallbackColumns) => {
    router.patch(route('applications.status.update', application.id), {
        status,
        ordered_ids: orderedIds,
    }, {
        preserveScroll: true,
        onError: () => {
            localColumns.value = fallbackColumns;
        },
    });
};

const moveApplication = (application, status, beforeApplicationId = null) => {
    const fallbackColumns = cloneColumns(localColumns.value);
    const removed = removeApplicationFromColumns(application.id);

    if (!removed) {
        return;
    }

    const orderedIds = insertApplicationIntoColumn(removed.application, status, beforeApplicationId);

    syncColumnCounts();
    persistApplicationOrder(removed.application, status, orderedIds, fallbackColumns);
};

const moveApplicationToStatus = (application, status) => {
    if (application.status === status) {
        return;
    }

    moveApplication(application, status);
};

const startDrag = (application, event) => {
    draggedApplication.value = application;
    event.dataTransfer.effectAllowed = 'move';
    event.dataTransfer.setData('text/plain', String(application.id));
};

const enterColumn = (status) => {
    dragOverStatus.value = status;
    dragOverApplicationId.value = null;
};

const enterApplication = (application, status) => {
    dragOverStatus.value = status;
    dragOverApplicationId.value = application.id;
};

const leaveColumn = (status, event) => {
    if (!event.currentTarget.contains(event.relatedTarget)) {
        dragOverStatus.value = dragOverStatus.value === status ? null : dragOverStatus.value;
        dragOverApplicationId.value = null;
    }
};

const dropOnColumn = (status) => {
    if (draggedApplication.value) {
        moveApplication(draggedApplication.value, status);
        justDragged.value = true;
    }

    draggedApplication.value = null;
    dragOverStatus.value = null;
    dragOverApplicationId.value = null;
};

const dropOnApplication = (targetApplication, status) => {
    if (draggedApplication.value && draggedApplication.value.id !== targetApplication.id) {
        moveApplication(draggedApplication.value, status, targetApplication.id);
        justDragged.value = true;
    }

    draggedApplication.value = null;
    dragOverStatus.value = null;
    dragOverApplicationId.value = null;
};

const endDrag = () => {
    draggedApplication.value = null;
    dragOverStatus.value = null;
    dragOverApplicationId.value = null;

    window.setTimeout(() => {
        justDragged.value = false;
    }, 0);
};

const openCardPreview = (application) => {
    if (justDragged.value) {
        return;
    }

    openPreview(application);
};

const formatDate = (value) => {
    if (!value) {
        return 'No deadline';
    }

    return new Intl.DateTimeFormat('en', { month: 'short', day: 'numeric' }).format(new Date(value));
};
</script>

<template>
    <Head title="Kanban Board" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex min-w-0 flex-1 flex-col gap-5 overflow-hidden p-4 md:gap-6 md:p-5 xl:p-6">
            <div class="flex w-full min-w-0 flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
                <div class="min-w-0">
                    <p class="text-sm font-medium text-muted-foreground">Pipeline board</p>
                    <h1 class="text-2xl font-semibold tracking-normal">Applications</h1>
                </div>

                <div class="flex w-full shrink-0 flex-col gap-2 sm:w-auto sm:flex-row sm:flex-wrap">
                    <div class="grid h-10 grid-cols-2 rounded-md border bg-background p-0.5 sm:flex">
                        <Button variant="secondary" size="sm" disabled>
                            <KanbanSquare />
                            Kanban
                        </Button>
                        <Button as-child variant="ghost" size="sm">
                            <Link :href="route('applications.table')">
                                <List />
                                Table
                            </Link>
                        </Button>
                    </div>
                    <Button as-child class="w-full sm:w-auto">
                        <Link :href="route('applications.create')">
                            <Plus />
                            New application
                        </Link>
                    </Button>
                </div>
            </div>

            <EmptyState
                v-if="localColumns.every((column) => column.count === 0)"
                title="No applications on the board"
                description="Add an application to start building your job-search pipeline."
            >
                <template #icon>
                    <KanbanSquare class="size-5 text-muted-foreground" />
                </template>
                <Button as-child>
                    <Link :href="route('applications.create')">Add application</Link>
                </Button>
            </EmptyState>

            <div v-else class="w-full max-w-full overflow-x-auto pb-3">
                <div class="grid w-full grid-cols-1 gap-4 xl:w-[2000px] xl:grid-cols-7">
                    <section
                        v-for="column in localColumns"
                        :key="column.status"
                        :class="[
                            'rounded-lg border bg-muted/25 transition-colors',
                            dragOverStatus === column.status ? 'border-primary bg-primary/5' : '',
                        ]"
                        @dragenter.prevent="enterColumn(column.status)"
                        @dragover.prevent
                        @dragleave="leaveColumn(column.status, $event)"
                        @drop.prevent="dropOnColumn(column.status)"
                    >
                        <header class="flex items-center justify-between border-b px-3 py-3">
                            <div>
                                <h2 class="text-sm font-semibold">{{ column.label }}</h2>
                                <p class="text-xs text-muted-foreground">{{ column.count }} roles</p>
                            </div>
                            <Button as-child variant="ghost" size="icon-sm" :aria-label="`Add application to ${column.label}`">
                                <Link :href="route('applications.create', { status: column.status })">
                                    <Plus />
                                </Link>
                            </Button>
                        </header>

                        <div class="min-h-40 space-y-3 p-3 xl:min-h-96">
                            <article
                                v-for="application in column.applications"
                                :key="application.id"
                                draggable="true"
                                role="button"
                                tabindex="0"
                                :aria-grabbed="draggedApplication?.id === application.id"
                                :class="[
                                    'cursor-pointer rounded-lg border bg-card p-3 text-left shadow-sm transition-colors hover:bg-accent/25 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring active:cursor-grabbing',
                                    draggedApplication?.id === application.id ? 'opacity-50 ring-2 ring-primary' : '',
                                    dragOverApplicationId === application.id && draggedApplication?.id !== application.id ? 'ring-2 ring-primary/60' : '',
                                ]"
                                @dragstart="startDrag(application, $event)"
                                @dragenter.prevent.stop="enterApplication(application, column.status)"
                                @dragover.prevent.stop
                                @drop.prevent.stop="dropOnApplication(application, column.status)"
                                @dragend="endDrag"
                                @click="openCardPreview(application)"
                                @keydown.enter="openCardPreview(application)"
                                @keydown.space.prevent="openCardPreview(application)"
                            >
                                <div class="flex items-start justify-between gap-2">
                                    <div class="min-w-0">
                                        <p class="font-medium leading-snug">
                                            {{ application.title }}
                                        </p>
                                        <p class="mt-1 truncate text-sm text-muted-foreground">{{ application.company.name }}</p>
                                    </div>

                                    <DropdownMenu>
                                        <DropdownMenuTrigger as-child>
                                            <Button variant="ghost" size="icon-sm" aria-label="Move application" @click.stop>
                                                <MoreHorizontal />
                                            </Button>
                                        </DropdownMenuTrigger>
                                        <DropdownMenuContent align="end" class="w-44">
                                            <DropdownMenuLabel>Move to</DropdownMenuLabel>
                                            <DropdownMenuItem
                                                v-for="status in statusOptions"
                                                :key="status.value"
                                                :disabled="status.value === application.status"
                                                @click.stop="moveApplicationToStatus(application, status.value)"
                                            >
                                                <ArrowRight />
                                                {{ status.label }}
                                            </DropdownMenuItem>
                                        </DropdownMenuContent>
                                    </DropdownMenu>
                                </div>

                                <div class="mt-3 flex flex-wrap items-center gap-2 text-xs text-muted-foreground">
                                    <span class="rounded-md bg-muted px-2 py-1 capitalize">{{ application.priority }}</span>
                                    <span>{{ application.source || 'No source' }}</span>
                                </div>

                                <div class="mt-3 flex items-center justify-between text-xs text-muted-foreground">
                                    <span>{{ application.open_tasks_count }} open tasks</span>
                                    <span>{{ formatDate(application.deadline_at) }}</span>
                                </div>
                            </article>

                            <div v-if="column.applications.length === 0" class="flex min-h-40 flex-col items-center justify-center rounded-lg border border-dashed bg-background/60 px-3 text-center">
                                <BriefcaseBusiness class="mb-2 size-5 text-muted-foreground" />
                                <p class="text-xs text-muted-foreground">No roles here</p>
                            </div>
                        </div>
                    </section>
                </div>
            </div>

            <ApplicationPreviewDialog
                :open="previewDialogOpen"
                :application="selectedApplication"
                :loading="previewLoading"
                :status-options="modalStatusOptions"
                :priority-options="modalPriorityOptions"
                :source-options="modalSourceOptions"
                :start-editing="previewStartsEditing"
                @edit-complete="previewStartsEditing = false"
                @refresh="refreshPreview"
                @update:open="handlePreviewOpenChange"
            />
        </div>
    </AppLayout>
</template>
