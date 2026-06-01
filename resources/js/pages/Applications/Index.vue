<script setup>
import EmptyState from '@/components/applications/EmptyState.vue';
import ApplicationPreviewDialog from '@/components/applications/ApplicationPreviewDialog.vue';
import ApplicationStatusBadge from '@/components/applications/ApplicationStatusBadge.vue';
import Pagination from '@/components/applications/Pagination.vue';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuLabel,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { Input } from '@/components/ui/input';
import AppLayout from '@/layouts/AppLayout.vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { ArrowDownUp, BriefcaseBusiness, Eye, FilePlus2, KanbanSquare, List, MoreHorizontal, Pencil, Search, Trash2, X } from 'lucide-vue-next';
import { reactive, ref } from 'vue';

const props = defineProps({
    applications: { type: Object, required: true },
    filters: { type: Object, required: true },
    sort: { type: Object, required: true },
    statusOptions: { type: Array, required: true },
    sourceOptions: { type: Array, required: true },
});

const breadcrumbs = [
    { title: 'Applications', href: '/applications' },
];

const filterForm = reactive({
    search: props.filters.search || '',
    status: props.filters.status || '',
    source: props.filters.source || '',
});

let searchFilterTimeout = null;

const deleteDialogOpen = ref(false);
const selectedApplication = ref(null);
const previewApplication = ref(null);
const previewDialogOpen = ref(false);
const previewLoading = ref(false);
const previewStartsEditing = ref(false);
const modalStatusOptions = ref([]);
const modalPriorityOptions = ref([]);
const modalSourceOptions = ref([]);
const deleteForm = useForm({});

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
    previewApplication.value = null;
    previewStartsEditing.value = startEditing;
    previewDialogOpen.value = true;
    previewLoading.value = true;

    if (updateUrl) {
        setApplicationUrl(route('applications.show', application.id));
    }

    try {
        previewApplication.value = await fetchApplicationModal(application);
    } finally {
        previewLoading.value = false;
    }
};

const openEdit = async (application) => openPreview(application, true, true);

const closePreview = () => {
    previewDialogOpen.value = false;
    previewApplication.value = null;
    previewStartsEditing.value = false;
    setApplicationUrl(route('applications.table'));
};

const refreshPreview = async () => {
    if (!previewApplication.value) {
        return;
    }

    previewApplication.value = await fetchApplicationModal(previewApplication.value);
};

const handlePreviewOpenChange = (open) => {
    if (open) {
        previewDialogOpen.value = true;
        return;
    }

    closePreview();
};

const applyFilters = () => {
    router.get(route('applications.table'), {
        ...filterForm,
        sort: props.sort.field,
        direction: props.sort.direction,
    }, {
        preserveState: true,
        replace: true,
    });
};

const queueFilterApply = () => {
    window.clearTimeout(searchFilterTimeout);
    searchFilterTimeout = window.setTimeout(() => {
        applyFilters();
    }, 350);
};

const clearFilters = () => {
    filterForm.search = '';
    filterForm.status = '';
    filterForm.source = '';
    router.get(route('applications.table'), {}, { preserveState: true, replace: true });
};

const sortBy = (field) => {
    const direction = props.sort.field === field && props.sort.direction === 'asc' ? 'desc' : 'asc';

    router.get(route('applications.table'), {
        ...filterForm,
        sort: field,
        direction,
    }, {
        preserveState: true,
        replace: true,
    });
};

const confirmDelete = (application) => {
    selectedApplication.value = application;
    deleteDialogOpen.value = true;
};

const destroyApplication = () => {
    if (!selectedApplication.value) {
        return;
    }

    deleteForm.delete(route('applications.destroy', selectedApplication.value.id), {
        preserveScroll: true,
        onSuccess: () => {
            deleteDialogOpen.value = false;
            selectedApplication.value = null;
        },
    });
};

const formatDate = (value) => {
    if (!value) {
        return 'Not set';
    }

    return new Intl.DateTimeFormat('en', { month: 'short', day: 'numeric', year: 'numeric' }).format(new Date(value));
};
</script>

<template>
    <Head title="Applications" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex flex-1 flex-col gap-5 p-4 md:gap-6 md:p-5 xl:p-6">
            <div class="flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
                <div>
                    <p class="text-sm font-medium text-muted-foreground">Pipeline</p>
                    <h1 class="text-2xl font-semibold tracking-normal">Applications</h1>
                    <p class="mt-1 max-w-2xl text-sm text-muted-foreground">
                        Track each role from saved posting to final decision with recruiter-grade context.
                    </p>
                </div>

                <div class="flex w-full flex-col gap-2 sm:w-auto sm:flex-row sm:flex-wrap">
                    <div class="grid h-10 grid-cols-2 rounded-md border bg-background p-0.5 sm:flex">
                        <Button as-child variant="ghost" size="sm">
                            <Link :href="route('applications.index')">
                                <KanbanSquare />
                                Kanban
                            </Link>
                        </Button>
                        <Button variant="secondary" size="sm" disabled>
                            <List />
                            Table
                        </Button>
                    </div>
                    <Button as-child class="w-full sm:w-auto">
                        <Link :href="route('applications.create')">
                            <FilePlus2 />
                            New application
                        </Link>
                    </Button>
                </div>
            </div>

            <form class="grid gap-3 rounded-lg border bg-card p-3 sm:grid-cols-2 xl:grid-cols-[1fr_180px_180px_auto]" @submit.prevent="applyFilters">
                <div class="relative">
                    <Search class="pointer-events-none absolute left-3 top-1/2 size-4 -translate-y-1/2 text-muted-foreground" />
                    <Input v-model="filterForm.search" class="pl-9" placeholder="Search title or company" @input="queueFilterApply" />
                </div>

                <select
                    v-model="filterForm.status"
                    class="h-10 rounded-md border border-input bg-background px-3 text-sm focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring"
                    aria-label="Filter by status"
                    @change="applyFilters"
                >
                    <option value="">All statuses</option>
                    <option v-for="option in statusOptions" :key="option.value" :value="option.value">
                        {{ option.label }}
                    </option>
                </select>

                <select
                    v-model="filterForm.source"
                    class="h-10 rounded-md border border-input bg-background px-3 text-sm focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring"
                    aria-label="Filter by source"
                    @change="applyFilters"
                >
                    <option value="">All sources</option>
                    <option v-for="option in sourceOptions" :key="option.value" :value="option.value">
                        {{ option.label }}
                    </option>
                </select>

                <Button type="button" variant="ghost" @click="clearFilters">
                    <X />
                    Clear
                </Button>
            </form>

            <EmptyState
                v-if="applications.data.length === 0"
                title="No applications match this view"
                description="Create your first opportunity or clear the filters to return to the full pipeline."
            >
                <template #icon>
                    <BriefcaseBusiness class="size-5 text-muted-foreground" />
                </template>
                <Button as-child>
                    <Link :href="route('applications.create')">Add application</Link>
                </Button>
            </EmptyState>

            <div v-else class="space-y-3 xl:space-y-0 xl:overflow-hidden xl:rounded-lg xl:border xl:bg-card">
                <div class="space-y-3 xl:hidden">
                    <article
                        v-for="application in applications.data"
                        :key="application.id"
                        class="rounded-lg border bg-card p-4 shadow-sm"
                        @click="openPreview(application)"
                    >
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <h2 class="font-medium leading-snug">{{ application.title }}</h2>
                                <p class="mt-1 text-sm text-muted-foreground">{{ application.company.name }}</p>
                            </div>
                            <DropdownMenu>
                                <DropdownMenuTrigger as-child>
                                    <Button variant="ghost" size="icon-sm" aria-label="Open application actions" @click.stop>
                                        <MoreHorizontal />
                                    </Button>
                                </DropdownMenuTrigger>
                                <DropdownMenuContent align="end" class="w-44">
                                    <DropdownMenuLabel>Actions</DropdownMenuLabel>
                                    <DropdownMenuItem as-child>
                                        <button class="flex w-full items-center gap-2" type="button" @click.stop="openPreview(application)">
                                            <Eye />
                                            View details
                                        </button>
                                    </DropdownMenuItem>
                                    <DropdownMenuItem as-child>
                                        <button class="flex w-full items-center gap-2" type="button" @click.stop="openEdit(application)">
                                            <Pencil />
                                            Edit
                                        </button>
                                    </DropdownMenuItem>
                                    <DropdownMenuSeparator />
                                    <DropdownMenuItem class="text-destructive focus:text-destructive" @click.stop="confirmDelete(application)">
                                        <Trash2 />
                                        Delete
                                    </DropdownMenuItem>
                                </DropdownMenuContent>
                            </DropdownMenu>
                        </div>

                        <div class="mt-3 flex flex-wrap items-center gap-2">
                            <ApplicationStatusBadge :status="application.status" />
                            <span class="rounded-md bg-muted px-2 py-1 text-xs text-muted-foreground">{{ application.source || 'Untracked' }}</span>
                        </div>

                        <div class="mt-4 grid gap-2 text-sm text-muted-foreground">
                            <div class="flex items-center justify-between gap-3">
                                <span>Applied</span>
                                <span class="font-medium text-foreground">{{ formatDate(application.applied_at) }}</span>
                            </div>
                            <div class="flex items-center justify-between gap-3">
                                <span>Deadline</span>
                                <span class="font-medium text-foreground">{{ formatDate(application.deadline_at) }}</span>
                            </div>
                            <div class="flex items-center justify-between gap-3">
                                <span>Tasks</span>
                                <span class="font-medium text-foreground">{{ application.open_tasks_count }} open</span>
                            </div>
                        </div>
                    </article>
                </div>

                <div class="hidden overflow-x-auto xl:block">
                    <table class="w-full min-w-[920px] text-sm">
                        <thead class="border-b bg-muted/50 text-left text-xs uppercase text-muted-foreground">
                            <tr>
                                <th class="px-4 py-3 font-medium">
                                    <button class="inline-flex items-center gap-1" type="button" @click="sortBy('title')">
                                        Role
                                        <ArrowDownUp class="size-3.5" />
                                    </button>
                                </th>
                                <th class="px-4 py-3 font-medium">
                                    <button class="inline-flex items-center gap-1" type="button" @click="sortBy('company')">
                                        Company
                                        <ArrowDownUp class="size-3.5" />
                                    </button>
                                </th>
                                <th class="px-4 py-3 font-medium">
                                    <button class="inline-flex items-center gap-1" type="button" @click="sortBy('status')">
                                        Status
                                        <ArrowDownUp class="size-3.5" />
                                    </button>
                                </th>
                                <th class="px-4 py-3 font-medium">Source</th>
                                <th class="px-4 py-3 font-medium">
                                    <button class="inline-flex items-center gap-1" type="button" @click="sortBy('applied_at')">
                                        Applied
                                        <ArrowDownUp class="size-3.5" />
                                    </button>
                                </th>
                                <th class="px-4 py-3 font-medium">
                                    <button class="inline-flex items-center gap-1" type="button" @click="sortBy('deadline_at')">
                                        Deadline
                                        <ArrowDownUp class="size-3.5" />
                                    </button>
                                </th>
                                <th class="px-4 py-3 text-right font-medium">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y">
                            <tr
                                v-for="application in applications.data"
                                :key="application.id"
                                class="cursor-pointer hover:bg-muted/35"
                                @click="openPreview(application)"
                            >
                                <td class="px-4 py-3">
                                    <button class="text-left font-medium hover:underline" type="button" @click.stop="openPreview(application)">
                                        {{ application.title }}
                                    </button>
                                    <p class="mt-1 text-xs text-muted-foreground">
                                        {{ application.open_tasks_count }} open tasks
                                    </p>
                                </td>
                                <td class="px-4 py-3">
                                    <div class="font-medium">{{ application.company.name }}</div>
                                    <div class="text-xs text-muted-foreground">{{ application.location || application.company.industry || 'No location set' }}</div>
                                </td>
                                <td class="px-4 py-3">
                                    <ApplicationStatusBadge :status="application.status" />
                                </td>
                                <td class="px-4 py-3 text-muted-foreground">{{ application.source || 'Untracked' }}</td>
                                <td class="px-4 py-3 text-muted-foreground">{{ formatDate(application.applied_at) }}</td>
                                <td class="px-4 py-3 text-muted-foreground">{{ formatDate(application.deadline_at) }}</td>
                                <td class="px-4 py-3 text-right">
                                    <DropdownMenu>
                                        <DropdownMenuTrigger as-child>
                                            <Button variant="ghost" size="icon-sm" aria-label="Open application actions" @click.stop>
                                                <MoreHorizontal />
                                            </Button>
                                        </DropdownMenuTrigger>
                                        <DropdownMenuContent align="end" class="w-44">
                                            <DropdownMenuLabel>Actions</DropdownMenuLabel>
                                            <DropdownMenuItem as-child>
                                                <button class="flex w-full items-center gap-2" type="button" @click="openPreview(application)">
                                                    <Eye />
                                                    View details
                                                </button>
                                            </DropdownMenuItem>
                                            <DropdownMenuItem as-child>
                                                <button class="flex w-full items-center gap-2" type="button" @click.stop="openEdit(application)">
                                                    <Pencil />
                                                    Edit
                                                </button>
                                            </DropdownMenuItem>
                                            <DropdownMenuSeparator />
                                            <DropdownMenuItem class="text-destructive focus:text-destructive" @click="confirmDelete(application)">
                                                <Trash2 />
                                                Delete
                                            </DropdownMenuItem>
                                        </DropdownMenuContent>
                                    </DropdownMenu>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <Pagination :pagination="applications" />
            </div>
        </div>

        <Dialog v-model:open="deleteDialogOpen">
            <DialogContent>
                <DialogHeader>
                    <DialogTitle>Delete application?</DialogTitle>
                    <DialogDescription>
                        This removes {{ selectedApplication?.title }} at {{ selectedApplication?.company?.name }} and its related workspace data.
                    </DialogDescription>
                </DialogHeader>
                <DialogFooter>
                    <Button variant="outline" @click="deleteDialogOpen = false">Cancel</Button>
                    <Button variant="destructive" :disabled="deleteForm.processing" @click="destroyApplication">
                        <Trash2 />
                        {{ deleteForm.processing ? 'Deleting...' : 'Delete' }}
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>

        <ApplicationPreviewDialog
            :open="previewDialogOpen"
            :application="previewApplication"
            :loading="previewLoading"
            :status-options="modalStatusOptions"
            :priority-options="modalPriorityOptions"
            :source-options="modalSourceOptions"
            :start-editing="previewStartsEditing"
            @edit-complete="previewStartsEditing = false"
            @refresh="refreshPreview"
            @update:open="handlePreviewOpenChange"
        />
    </AppLayout>
</template>
