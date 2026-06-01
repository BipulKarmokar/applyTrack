<script setup>
import ApplicationForm from '@/components/applications/ApplicationForm.vue';
import ApplicationStatusBadge from '@/components/applications/ApplicationStatusBadge.vue';
import EmptyState from '@/components/applications/EmptyState.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { router, useForm } from '@inertiajs/vue3';
import {
    Activity,
    BriefcaseBusiness,
    CalendarClock,
    CheckSquare,
    Download,
    ExternalLink,
    FileArchive,
    FileImage,
    FileSpreadsheet,
    FileText,
    Mail,
    NotebookPen,
    Paperclip,
    Pencil,
    Phone,
    Plus,
    Trash2,
    Upload,
    UserRound,
} from 'lucide-vue-next';
import { computed, nextTick, ref, watch } from 'vue';

const props = defineProps({
    application: { type: Object, default: null },
    loading: { type: Boolean, default: false },
    open: { type: Boolean, required: true },
    priorityOptions: { type: Array, default: () => [] },
    sourceOptions: { type: Array, default: () => [] },
    startEditing: { type: Boolean, default: false },
    statusOptions: { type: Array, default: () => [] },
});

const emit = defineEmits(['edit-complete', 'refresh', 'update:open']);

const manualNotes = computed(() => (props.application?.notes || []).filter((note) => note.kind !== 'activity'));
const activityEntries = computed(() => (props.application?.notes || []).filter((note) => note.kind === 'activity'));

const editing = ref(false);
const titleEditing = ref(false);
const titleInput = ref(null);
const sectionEditing = ref(null);
const applicationFormRef = ref(null);
const editFocusField = ref(null);
const closeAfterSave = ref(false);
const noteDialogOpen = ref(false);
const contactDialogOpen = ref(false);
const interviewDialogOpen = ref(false);
const taskDialogOpen = ref(false);
const attachmentDialogOpen = ref(false);
const editingNoteId = ref(null);
const editingContactId = ref(null);
const editingInterviewId = ref(null);
const editingTaskId = ref(null);
const editingAttachmentId = ref(null);
const completingTaskId = ref(null);
const deletingAttachmentId = ref(null);

const noteForm = useForm({
    kind: 'note',
    body: '',
});

const contactForm = useForm({
    name: '',
    title: '',
    email: '',
    phone: '',
    linkedin_url: '',
    notes: '',
});

const interviewForm = useForm({
    type: 'phone_screen',
    scheduled_at: '',
    location: '',
    outcome: 'pending',
    notes: '',
});

const taskForm = useForm({
    title: '',
    priority: 'medium',
    due_at: '',
    notes: '',
});

const attachmentForm = useForm({
    category: 'resume',
    file: null,
});

const noteEditForm = useForm({
    kind: 'note',
    body: '',
});

const contactEditForm = useForm({
    name: '',
    title: '',
    email: '',
    phone: '',
    linkedin_url: '',
    notes: '',
});

const interviewEditForm = useForm({
    type: 'phone_screen',
    scheduled_at: '',
    location: '',
    outcome: 'pending',
    notes: '',
});

const taskEditForm = useForm({
    title: '',
    priority: 'medium',
    status: 'open',
    due_at: '',
    notes: '',
});

const attachmentEditForm = useForm({
    category: 'resume',
});

const titleForm = useForm({
    company_name: '',
    title: '',
    status: '',
    source: '',
    employment_type: '',
    location: '',
    salary_range: '',
    posting_url: '',
    priority: 'medium',
    applied_at: '',
    deadline_at: '',
    description: '',
});

watch(
    () => [props.open, props.application?.id, props.startEditing],
    () => {
        if (props.open && props.application) {
            editing.value = props.startEditing;
            editFocusField.value = null;
            titleEditing.value = false;
            sectionEditing.value = null;
            closeAfterSave.value = false;
        }
    },
);

const fillTitleForm = (title = props.application?.title || '') => {
    titleForm.company_name = props.application?.company_name || props.application?.company?.name || '';
    titleForm.title = title;
    titleForm.status = props.application?.status || 'saved';
    titleForm.source = props.application?.source || '';
    titleForm.employment_type = props.application?.employment_type || '';
    titleForm.location = props.application?.location || '';
    titleForm.salary_range = props.application?.salary_range || '';
    titleForm.posting_url = props.application?.posting_url || '';
    titleForm.priority = props.application?.priority || 'medium';
    titleForm.applied_at = props.application?.applied_at || '';
    titleForm.deadline_at = props.application?.deadline_at || '';
    titleForm.description = props.application?.description || '';
};

const startTitleEditing = async () => {
    if (!props.application || editing.value) {
        return;
    }

    fillTitleForm();
    titleEditing.value = true;
    await nextTick();
    titleInput.value?.focus();
    titleInput.value?.select();
};

const cancelTitleEditing = () => {
    titleEditing.value = false;
    titleForm.clearErrors();
    fillTitleForm();
};

const submitTitle = () => {
    if (!props.application || titleForm.processing || !titleEditing.value) {
        return;
    }

    titleForm.title = titleForm.title.trim();

    if (!titleForm.title || titleForm.title === props.application.title) {
        cancelTitleEditing();
        return;
    }

    titleForm.put(route('applications.modal.update', props.application.id), {
        preserveScroll: true,
        onSuccess: () => {
            titleEditing.value = false;
            emit('refresh');
        },
    });
};

const startSectionEditing = async (field) => {
    if (!props.application || editing.value) {
        return;
    }

    fillTitleForm();
    titleEditing.value = false;
    sectionEditing.value = field;
    await nextTick();

    const element = document.getElementById(`preview_${field}`);
    element?.focus();
    element?.select?.();
    element?.showPicker?.();
};

const cancelSectionEditing = () => {
    sectionEditing.value = null;
    titleForm.clearErrors();
    fillTitleForm();
};

const submitSection = () => {
    const field = sectionEditing.value;

    if (!props.application || titleForm.processing || !field) {
        return;
    }

    if (['company_name', 'employment_type', 'source', 'salary_range', 'description'].includes(field)) {
        titleForm[field] = titleForm[field]?.trim() || '';
    }

    if ((titleForm[field] || '') === (props.application[field] || '')) {
        cancelSectionEditing();
        return;
    }

    titleForm.put(route('applications.modal.update', props.application.id), {
        preserveScroll: true,
        onSuccess: () => {
            sectionEditing.value = null;
            emit('refresh');
        },
    });
};

const startEditingDetails = (field = null) => {
    editFocusField.value = field;
    editing.value = true;
    titleEditing.value = false;
};

const stopEditingDetails = () => {
    editing.value = false;
    emit('edit-complete');
};

const handleApplicationSaved = () => {
    editing.value = false;
    emit('edit-complete');
    emit('refresh');

    if (closeAfterSave.value) {
        closeAfterSave.value = false;
        emit('update:open', false);
    }
};

const handleApplicationSaveError = () => {
    closeAfterSave.value = false;
};

const handleOpenChange = (open) => {
    if (open) {
        emit('update:open', true);
        return;
    }

    if (editing.value) {
        closeAfterSave.value = true;
        applicationFormRef.value?.submit();
        return;
    }

    emit('update:open', false);
};

const submitNote = () => {
    noteForm.post(route('applications.notes.store', props.application.id), {
        preserveScroll: true,
        onSuccess: () => {
            noteForm.reset('body');
            noteDialogOpen.value = false;
            emit('refresh');
        },
    });
};

const submitContact = () => {
    contactForm.post(route('applications.contacts.store', props.application.id), {
        preserveScroll: true,
        onSuccess: () => {
            contactForm.reset();
            contactDialogOpen.value = false;
            emit('refresh');
        },
    });
};

const submitInterview = () => {
    interviewForm.post(route('applications.interviews.store', props.application.id), {
        preserveScroll: true,
        onSuccess: () => {
            interviewForm.reset();
            interviewForm.type = 'phone_screen';
            interviewForm.outcome = 'pending';
            interviewDialogOpen.value = false;
            emit('refresh');
        },
    });
};

const submitTask = () => {
    taskForm.post(route('applications.tasks.store', props.application.id), {
        preserveScroll: true,
        onSuccess: () => {
            taskForm.reset();
            taskForm.priority = 'medium';
            taskDialogOpen.value = false;
            emit('refresh');
        },
    });
};

const submitAttachment = () => {
    attachmentForm.post(route('applications.attachments.store', props.application.id), {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => {
            attachmentForm.reset();
            attachmentForm.category = 'resume';
            attachmentDialogOpen.value = false;
            emit('refresh');
        },
    });
};

const selectAttachmentFile = (event) => {
    attachmentForm.file = event.target.files?.[0] || null;
};

const toDateTimeInput = (value) => {
    if (!value) {
        return '';
    }

    return value.replace(' ', 'T').slice(0, 16);
};

const startNoteEdit = (note) => {
    editingNoteId.value = note.id;
    noteEditForm.kind = note.kind || 'note';
    noteEditForm.body = note.body || '';
    noteEditForm.clearErrors();
};

const submitNoteEdit = (note) => {
    noteEditForm.patch(route('notes.update', note.id), {
        preserveScroll: true,
        onSuccess: () => {
            editingNoteId.value = null;
            emit('refresh');
        },
    });
};

const startContactEdit = (contact) => {
    editingContactId.value = contact.id;
    contactEditForm.name = contact.name || '';
    contactEditForm.title = contact.title || '';
    contactEditForm.email = contact.email || '';
    contactEditForm.phone = contact.phone || '';
    contactEditForm.linkedin_url = contact.linkedin_url || '';
    contactEditForm.notes = contact.notes || '';
    contactEditForm.clearErrors();
};

const submitContactEdit = (contact) => {
    contactEditForm.patch(route('contacts.update', contact.id), {
        preserveScroll: true,
        onSuccess: () => {
            editingContactId.value = null;
            emit('refresh');
        },
    });
};

const startInterviewEdit = (interview) => {
    editingInterviewId.value = interview.id;
    interviewEditForm.type = interview.type || 'phone_screen';
    interviewEditForm.scheduled_at = toDateTimeInput(interview.scheduled_at);
    interviewEditForm.location = interview.location || '';
    interviewEditForm.outcome = interview.outcome || 'pending';
    interviewEditForm.notes = interview.notes || '';
    interviewEditForm.clearErrors();
};

const submitInterviewEdit = (interview) => {
    interviewEditForm.patch(route('interviews.update', interview.id), {
        preserveScroll: true,
        onSuccess: () => {
            editingInterviewId.value = null;
            emit('refresh');
        },
    });
};

const startTaskEdit = (task) => {
    editingTaskId.value = task.id;
    taskEditForm.title = task.title || '';
    taskEditForm.priority = task.priority || 'medium';
    taskEditForm.status = task.completed_at ? 'completed' : 'open';
    taskEditForm.due_at = toDateTimeInput(task.due_at);
    taskEditForm.notes = task.notes || '';
    taskEditForm.clearErrors();
};

const submitTaskEdit = (task) => {
    taskEditForm.patch(route('tasks.update', task.id), {
        preserveScroll: true,
        onSuccess: () => {
            editingTaskId.value = null;
            emit('refresh');
        },
    });
};

const completeTask = (task) => {
    completingTaskId.value = task.id;

    router.patch(
        route('tasks.complete', task.id),
        {},
        {
            preserveScroll: true,
            onFinish: () => {
                completingTaskId.value = null;
            },
            onSuccess: () => emit('refresh'),
        },
    );
};

const reopenTask = (task) => {
    completingTaskId.value = task.id;

    router.patch(
        route('tasks.update', task.id),
        {
            title: task.title,
            priority: task.priority || 'medium',
            status: 'open',
            due_at: toDateTimeInput(task.due_at),
            notes: task.notes || '',
        },
        {
            preserveScroll: true,
            onFinish: () => {
                completingTaskId.value = null;
            },
            onSuccess: () => emit('refresh'),
        },
    );
};

const toggleTaskCompletion = (task) => {
    if (task.completed_at) {
        reopenTask(task);

        return;
    }

    completeTask(task);
};

const startAttachmentEdit = (attachment) => {
    editingAttachmentId.value = attachment.id;
    attachmentEditForm.category = attachment.category || 'other';
    attachmentEditForm.clearErrors();
};

const submitAttachmentEdit = (attachment) => {
    attachmentEditForm.patch(route('attachments.update', attachment.id), {
        preserveScroll: true,
        onSuccess: () => {
            editingAttachmentId.value = null;
            emit('refresh');
        },
    });
};

const deleteAttachment = (attachment) => {
    if (!window.confirm(`Delete ${attachment.original_name}?`)) {
        return;
    }

    deletingAttachmentId.value = attachment.id;

    router.delete(route('attachments.destroy', attachment.id), {
        preserveScroll: true,
        onFinish: () => {
            deletingAttachmentId.value = null;
        },
        onSuccess: () => emit('refresh'),
    });
};

const formatDate = (value) => {
    if (!value) {
        return 'Not set';
    }

    return new Intl.DateTimeFormat('en', { month: 'short', day: 'numeric', year: 'numeric' }).format(new Date(value));
};

const formatDateTime = (value) => {
    if (!value) {
        return 'Not set';
    }

    return new Intl.DateTimeFormat('en', {
        month: 'short',
        day: 'numeric',
        year: 'numeric',
        hour: 'numeric',
        minute: '2-digit',
    }).format(new Date(value));
};

const formatAttachmentCategory = (category) => {
    const labels = {
        resume: 'Resume',
        cover_letter: 'Cover letter',
        job_description: 'Job description',
        other: 'Other',
    };

    return labels[category] || 'Other';
};

const attachmentIcon = (attachment) => {
    const mimeType = attachment.mime_type || '';
    const extension = attachment.original_name?.split('.').pop()?.toLowerCase() || '';

    if (mimeType.startsWith('image/') || ['jpg', 'jpeg', 'png', 'gif', 'webp'].includes(extension)) {
        return FileImage;
    }

    if (['zip', 'rar', '7z'].includes(extension)) {
        return FileArchive;
    }

    if (['xls', 'xlsx', 'csv'].includes(extension)) {
        return FileSpreadsheet;
    }

    return FileText;
};

const formatBytes = (size) => {
    if (!size) {
        return '0 KB';
    }

    return `${Math.ceil(size / 1024)} KB`;
};
</script>

<template>
    <Dialog :open="open" @update:open="handleOpenChange">
        <DialogContent class="max-h-[94dvh] w-[calc(100vw-1rem)] overflow-y-auto p-4 sm:max-w-5xl sm:p-6">
            <div v-if="loading" class="space-y-4">
                <div class="h-6 w-36 rounded-md bg-muted" />
                <div class="h-9 w-2/3 rounded-md bg-muted" />
                <div class="grid gap-3 sm:grid-cols-4">
                    <div v-for="item in 4" :key="item" class="h-24 rounded-lg border bg-muted/35" />
                </div>
                <div class="grid gap-4 lg:grid-cols-[1fr_320px]">
                    <div class="h-80 rounded-lg border bg-muted/35" />
                    <div class="h-80 rounded-lg border bg-muted/35" />
                </div>
            </div>

            <template v-else-if="application">
                <DialogHeader class="border-b pb-5">
                    <div class="flex min-w-0 flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-3">
                                <ApplicationStatusBadge :status="application.status" />
                                <div class="flex items-center gap-1">
                                    <select
                                        v-if="sectionEditing === 'priority'"
                                        id="preview_priority"
                                        v-model="titleForm.priority"
                                        class="h-8 rounded-md border border-input bg-background px-2 text-sm capitalize ring-offset-background focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2"
                                        aria-label="Priority"
                                        @blur="submitSection"
                                        @change="submitSection"
                                        @keydown.escape.prevent="cancelSectionEditing"
                                    >
                                        <option v-for="option in priorityOptions" :key="option.value" :value="option.value">
                                            {{ option.label }}
                                        </option>
                                    </select>
                                    <button
                                        v-else
                                        class="rounded-sm text-sm capitalize text-muted-foreground hover:bg-muted/60 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring"
                                        type="button"
                                        @click="startSectionEditing('priority')"
                                    >
                                        {{ application.priority }} priority
                                    </button>
                                </div>
                            </div>
                            <DialogTitle class="mt-3 text-2xl leading-tight md:text-3xl">
                                <Input
                                    v-if="titleEditing"
                                    ref="titleInput"
                                    v-model="titleForm.title"
                                    class="h-auto border-0 px-0 py-0 text-2xl font-semibold leading-tight shadow-none focus-visible:ring-0 md:text-3xl"
                                    aria-label="Application title"
                                    @blur="submitTitle"
                                    @keydown.enter.prevent="submitTitle"
                                    @keydown.escape.prevent="cancelTitleEditing"
                                />
                                <button
                                    v-else
                                    class="rounded-sm text-left hover:bg-muted/60 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring"
                                    type="button"
                                    @click="startTitleEditing"
                                >
                                    {{ application.title }}
                                </button>
                            </DialogTitle>
                            <InputError v-if="titleEditing" :message="titleForm.errors.title" />
                            <DialogDescription class="mt-2 flex min-w-0 flex-wrap items-center gap-2">
                                <BriefcaseBusiness class="size-4" />
                                <button
                                    v-if="sectionEditing !== 'company_name'"
                                    class="rounded-sm hover:bg-muted/60 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring"
                                    type="button"
                                    @click="startSectionEditing('company_name')"
                                >
                                    {{ application.company.name }}
                                </button>
                                <span v-else class="inline-flex max-w-72 items-center">
                                    <Input
                                        id="preview_company_name"
                                        v-model="titleForm.company_name"
                                        class="h-8"
                                        aria-label="Company name"
                                        @blur="submitSection"
                                        @keydown.enter.prevent="submitSection"
                                        @keydown.escape.prevent="cancelSectionEditing"
                                    />
                                </span>
                                <span>/</span>
                                <button
                                    v-if="sectionEditing !== 'employment_type'"
                                    class="rounded-sm hover:bg-muted/60 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring"
                                    type="button"
                                    @click="startSectionEditing('employment_type')"
                                >
                                    {{ application.employment_type || 'Job type not set' }}
                                </button>
                                <span v-else class="inline-flex max-w-56 items-center">
                                    <Input
                                        id="preview_employment_type"
                                        v-model="titleForm.employment_type"
                                        class="h-8"
                                        aria-label="Job type"
                                        placeholder="Full-time, contract, remote"
                                        @blur="submitSection"
                                        @keydown.enter.prevent="submitSection"
                                        @keydown.escape.prevent="cancelSectionEditing"
                                    />
                                </span>
                                <span v-if="application.location">/ {{ application.location }}</span>
                            </DialogDescription>
                            <InputError :message="titleForm.errors.company_name" />
                            <InputError :message="titleForm.errors.employment_type" />
                            <InputError :message="titleForm.errors.priority" />
                        </div>

                        <div class="flex flex-wrap gap-2">
                            <Button v-if="application.posting_url" as-child variant="outline">
                                <a :href="application.posting_url" target="_blank" rel="noreferrer">
                                    <ExternalLink />
                                    Posting
                                </a>
                            </Button>
                        </div>
                    </div>
                </DialogHeader>

                <ApplicationForm
                    v-if="editing"
                    ref="applicationFormRef"
                    :key="application.id"
                    :application="application"
                    :status-options="statusOptions"
                    :priority-options="priorityOptions"
                    :source-options="sourceOptions"
                    :autofocus-field="editFocusField"
                    :action="route('applications.modal.update', application.id)"
                    method="put"
                    submit-label="Save changes"
                    @cancel="stopEditingDetails"
                    @error="handleApplicationSaveError"
                    @success="handleApplicationSaved"
                />

                <div v-else class="space-y-6">
                    <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
                        <Card>
                            <CardHeader class="flex flex-row items-center justify-between space-y-0 pb-2">
                                <CardTitle class="text-sm font-medium text-muted-foreground">Applied</CardTitle>
                                <Button
                                    v-if="sectionEditing !== 'applied_at'"
                                    variant="ghost"
                                    size="icon-sm"
                                    aria-label="Edit applied date"
                                    @click.stop="startSectionEditing('applied_at')"
                                >
                                    <Pencil />
                                </Button>
                            </CardHeader>
                            <CardContent class="text-lg font-semibold">
                                <Input
                                    v-if="sectionEditing === 'applied_at'"
                                    id="preview_applied_at"
                                    v-model="titleForm.applied_at"
                                    type="date"
                                    class="max-w-48"
                                    aria-label="Applied date"
                                    @click.stop
                                    @blur="submitSection"
                                    @change="submitSection"
                                    @keydown.escape.prevent="cancelSectionEditing"
                                />
                                <span v-else>{{ formatDate(application.applied_at) }}</span>
                                <InputError :message="titleForm.errors.applied_at" />
                            </CardContent>
                        </Card>
                        <Card>
                            <CardHeader class="flex flex-row items-center justify-between space-y-0 pb-2">
                                <CardTitle class="text-sm font-medium text-muted-foreground">Deadline</CardTitle>
                                <Button
                                    v-if="sectionEditing !== 'deadline_at'"
                                    variant="ghost"
                                    size="icon-sm"
                                    aria-label="Edit deadline"
                                    @click.stop="startSectionEditing('deadline_at')"
                                >
                                    <Pencil />
                                </Button>
                            </CardHeader>
                            <CardContent class="text-lg font-semibold">
                                <Input
                                    v-if="sectionEditing === 'deadline_at'"
                                    id="preview_deadline_at"
                                    v-model="titleForm.deadline_at"
                                    type="date"
                                    class="max-w-48"
                                    aria-label="Deadline date"
                                    @click.stop
                                    @blur="submitSection"
                                    @change="submitSection"
                                    @keydown.escape.prevent="cancelSectionEditing"
                                />
                                <span v-else>{{ formatDate(application.deadline_at) }}</span>
                                <InputError :message="titleForm.errors.deadline_at" />
                            </CardContent>
                        </Card>
                        <Card>
                            <CardHeader class="flex flex-row items-center justify-between space-y-0 pb-2">
                                <CardTitle class="text-sm font-medium text-muted-foreground">Source</CardTitle>
                                <Button
                                    v-if="sectionEditing !== 'source'"
                                    variant="ghost"
                                    size="icon-sm"
                                    aria-label="Edit source"
                                    @click.stop="startSectionEditing('source')"
                                >
                                    <Pencil />
                                </Button>
                            </CardHeader>
                            <CardContent class="text-lg font-semibold">
                                <Input
                                    v-if="sectionEditing === 'source'"
                                    id="preview_source"
                                    v-model="titleForm.source"
                                    list="preview-source-options"
                                    aria-label="Source"
                                    @blur="submitSection"
                                    @keydown.enter.prevent="submitSection"
                                    @keydown.escape.prevent="cancelSectionEditing"
                                />
                                <template v-else>{{ application.source || 'Untracked' }}</template>
                                <datalist id="preview-source-options">
                                    <option v-for="option in sourceOptions" :key="option.value" :value="option.value" />
                                </datalist>
                                <InputError :message="titleForm.errors.source" />
                            </CardContent>
                        </Card>
                        <Card>
                            <CardHeader class="flex flex-row items-center justify-between space-y-0 pb-2">
                                <CardTitle class="text-sm font-medium text-muted-foreground">Salary</CardTitle>
                                <Button
                                    v-if="sectionEditing !== 'salary_range'"
                                    variant="ghost"
                                    size="icon-sm"
                                    aria-label="Edit salary"
                                    @click.stop="startSectionEditing('salary_range')"
                                >
                                    <Pencil />
                                </Button>
                            </CardHeader>
                            <CardContent class="text-lg font-semibold">
                                <Input
                                    v-if="sectionEditing === 'salary_range'"
                                    id="preview_salary_range"
                                    v-model="titleForm.salary_range"
                                    aria-label="Salary range"
                                    placeholder="$110k-$140k"
                                    @blur="submitSection"
                                    @keydown.enter.prevent="submitSection"
                                    @keydown.escape.prevent="cancelSectionEditing"
                                />
                                <template v-else>{{ application.salary_range || 'Not set' }}</template>
                                <InputError :message="titleForm.errors.salary_range" />
                            </CardContent>
                        </Card>
                    </div>

                    <div class="grid min-w-0 gap-5 xl:grid-cols-[minmax(0,1fr)_340px]">
                        <div class="space-y-5">
                            <Card>
                                <CardHeader class="flex flex-row items-center justify-between space-y-0">
                                    <CardTitle class="flex items-center gap-2">
                                        <FileText class="size-5" />
                                        Role details
                                    </CardTitle>
                                    <Button
                                        v-if="sectionEditing !== 'description'"
                                        variant="ghost"
                                        size="icon-sm"
                                        aria-label="Edit role details"
                                        @click.stop="startSectionEditing('description')"
                                    >
                                        <Pencil />
                                    </Button>
                                </CardHeader>
                                <CardContent>
                                    <textarea
                                        v-if="sectionEditing === 'description'"
                                        id="preview_description"
                                        v-model="titleForm.description"
                                        rows="5"
                                        class="flex w-full rounded-md border border-input bg-background px-3 py-2 text-sm ring-offset-background placeholder:text-muted-foreground focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2"
                                        aria-label="Role details"
                                        @blur="submitSection"
                                        @keydown.escape.prevent="cancelSectionEditing"
                                    />
                                    <p v-else class="whitespace-pre-line text-sm leading-6 text-muted-foreground">
                                        {{ application.description || 'No role details added yet.' }}
                                    </p>
                                    <InputError :message="titleForm.errors.description" />
                                </CardContent>
                            </Card>

                            <Card>
                                <CardHeader class="flex flex-row items-center justify-between space-y-0">
                                    <CardTitle class="flex items-center gap-2">
                                        <NotebookPen class="size-5" />
                                        Notes
                                    </CardTitle>
                                    <Button size="sm" @click="noteDialogOpen = true">
                                        <Plus />
                                        Add
                                    </Button>
                                </CardHeader>
                                <CardContent>
                                    <div v-if="manualNotes.length" class="space-y-4">
                                        <div v-for="note in manualNotes" :key="note.id" class="border-l-2 pl-4">
                                            <form v-if="editingNoteId === note.id" class="space-y-3" @submit.prevent="submitNoteEdit(note)">
                                                <textarea
                                                    v-model="noteEditForm.body"
                                                    rows="4"
                                                    class="flex w-full rounded-md border border-input bg-background px-3 py-2 text-sm ring-offset-background focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2"
                                                    aria-label="Note"
                                                    @keydown.escape.prevent="editingNoteId = null"
                                                />
                                                <InputError :message="noteEditForm.errors.body" />
                                                <div class="flex justify-end gap-2">
                                                    <Button type="button" variant="outline" size="sm" @click="editingNoteId = null">Cancel</Button>
                                                    <Button type="submit" size="sm" :disabled="noteEditForm.processing">
                                                        {{ noteEditForm.processing ? 'Saving...' : 'Save' }}
                                                    </Button>
                                                </div>
                                            </form>
                                            <div v-else>
                                                <div class="flex items-start justify-between gap-3">
                                                    <p class="text-sm">{{ note.body }}</p>
                                                    <Button variant="ghost" size="icon-sm" aria-label="Edit note" @click="startNoteEdit(note)">
                                                        <Pencil />
                                                    </Button>
                                                </div>
                                                <p class="mt-1 text-xs text-muted-foreground">{{ formatDateTime(note.created_at) }} / note</p>
                                            </div>
                                        </div>
                                    </div>
                                    <EmptyState v-else title="No notes yet" description="Recruiter feedback, research, and follow-up context will appear here.">
                                        <template #icon>
                                            <NotebookPen class="size-5 text-muted-foreground" />
                                        </template>
                                    </EmptyState>
                                </CardContent>
                            </Card>

                            <Card>
                                <CardHeader class="flex flex-row items-center justify-between space-y-0">
                                    <CardTitle class="flex items-center gap-2">
                                        <CalendarClock class="size-5" />
                                        Interviews
                                    </CardTitle>
                                    <Button size="sm" @click="interviewDialogOpen = true">
                                        <Plus />
                                        Add
                                    </Button>
                                </CardHeader>
                                <CardContent>
                                    <div v-if="application.interviews.length" class="divide-y">
                                        <div
                                            v-for="interview in application.interviews"
                                            :key="interview.id"
                                            class="flex flex-col gap-1 py-3 first:pt-0 last:pb-0 sm:flex-row sm:items-center sm:justify-between"
                                        >
                                            <form v-if="editingInterviewId === interview.id" class="w-full space-y-3" @submit.prevent="submitInterviewEdit(interview)">
                                                <div class="grid gap-3 sm:grid-cols-2">
                                                    <select
                                                        v-model="interviewEditForm.type"
                                                        class="h-10 rounded-md border border-input bg-background px-3 text-sm"
                                                        aria-label="Interview type"
                                                    >
                                                        <option value="phone_screen">Phone screen</option>
                                                        <option value="technical">Technical</option>
                                                        <option value="behavioral">Behavioral</option>
                                                        <option value="onsite">Onsite</option>
                                                        <option value="final">Final</option>
                                                    </select>
                                                    <Input v-model="interviewEditForm.scheduled_at" type="datetime-local" aria-label="Scheduled time" />
                                                    <select
                                                        v-model="interviewEditForm.outcome"
                                                        class="h-10 rounded-md border border-input bg-background px-3 text-sm"
                                                        aria-label="Interview outcome"
                                                    >
                                                        <option value="pending">Pending</option>
                                                        <option value="passed">Passed</option>
                                                        <option value="failed">Failed</option>
                                                        <option value="rescheduled">Rescheduled</option>
                                                    </select>
                                                    <Input v-model="interviewEditForm.location" class="sm:col-span-2" placeholder="Location or link" aria-label="Location or link" />
                                                </div>
                                                <InputError :message="interviewEditForm.errors.type" />
                                                <InputError :message="interviewEditForm.errors.scheduled_at" />
                                                <InputError :message="interviewEditForm.errors.outcome" />
                                                <InputError :message="interviewEditForm.errors.location" />
                                                <div class="flex justify-end gap-2">
                                                    <Button type="button" variant="outline" size="sm" @click="editingInterviewId = null">Cancel</Button>
                                                    <Button type="submit" size="sm" :disabled="interviewEditForm.processing">
                                                        {{ interviewEditForm.processing ? 'Saving...' : 'Save' }}
                                                    </Button>
                                                </div>
                                            </form>
                                            <template v-else>
                                                <div>
                                                    <p class="font-medium capitalize">{{ interview.type.replace('_', ' ') }}</p>
                                                    <p class="text-sm text-muted-foreground">{{ interview.location || 'Location not set' }}</p>
                                                </div>
                                                <div class="flex items-start gap-2 text-sm text-muted-foreground sm:text-right">
                                                    <div>
                                                        <p>{{ formatDateTime(interview.scheduled_at) }}</p>
                                                        <p class="capitalize">{{ interview.outcome || 'pending' }}</p>
                                                    </div>
                                                    <Button variant="ghost" size="icon-sm" aria-label="Edit interview" @click="startInterviewEdit(interview)">
                                                        <Pencil />
                                                    </Button>
                                                </div>
                                            </template>
                                        </div>
                                    </div>
                                    <EmptyState v-else title="No interviews scheduled" description="No interview rounds are attached to this role yet.">
                                        <template #icon>
                                            <CalendarClock class="size-5 text-muted-foreground" />
                                        </template>
                                    </EmptyState>
                                </CardContent>
                            </Card>

                            <Card>
                                <CardHeader class="flex flex-row items-center justify-between space-y-0">
                                    <CardTitle class="flex items-center gap-2">
                                        <CheckSquare class="size-5" />
                                        Tasks
                                    </CardTitle>
                                    <Button size="sm" @click="taskDialogOpen = true">
                                        <Plus />
                                        Add
                                    </Button>
                                </CardHeader>
                                <CardContent>
                                    <div v-if="application.tasks.length" class="divide-y">
                                        <div
                                            v-for="task in application.tasks"
                                            :key="task.id"
                                            class="flex flex-col gap-1 py-3 first:pt-0 last:pb-0 sm:flex-row sm:items-center sm:justify-between"
                                        >
                                            <form v-if="editingTaskId === task.id" class="w-full space-y-3" @submit.prevent="submitTaskEdit(task)">
                                                <div class="grid gap-3 sm:grid-cols-2">
                                                    <Input v-model="taskEditForm.title" class="sm:col-span-2" aria-label="Task title" />
                                                    <select
                                                        v-model="taskEditForm.priority"
                                                        class="h-10 rounded-md border border-input bg-background px-3 text-sm"
                                                        aria-label="Task priority"
                                                    >
                                                        <option value="low">Low</option>
                                                        <option value="medium">Medium</option>
                                                        <option value="high">High</option>
                                                    </select>
                                                    <select
                                                        v-model="taskEditForm.status"
                                                        class="h-10 rounded-md border border-input bg-background px-3 text-sm"
                                                        aria-label="Task status"
                                                    >
                                                        <option value="open">Open</option>
                                                        <option value="completed">Completed</option>
                                                    </select>
                                                    <Input v-model="taskEditForm.due_at" type="datetime-local" aria-label="Due date" />
                                                </div>
                                                <InputError :message="taskEditForm.errors.title" />
                                                <InputError :message="taskEditForm.errors.priority" />
                                                <InputError :message="taskEditForm.errors.status" />
                                                <InputError :message="taskEditForm.errors.due_at" />
                                                <div class="flex justify-end gap-2">
                                                    <Button type="button" variant="outline" size="sm" @click="editingTaskId = null">Cancel</Button>
                                                    <Button type="submit" size="sm" :disabled="taskEditForm.processing">
                                                        {{ taskEditForm.processing ? 'Saving...' : 'Save' }}
                                                    </Button>
                                                </div>
                                            </form>
                                            <template v-else>
                                                <div>
                                                    <p class="font-medium" :class="{ 'text-muted-foreground line-through': task.completed_at }">{{ task.title }}</p>
                                                    <p class="text-sm text-muted-foreground">{{ task.priority }} priority / due {{ formatDateTime(task.due_at) }}</p>
                                                </div>
                                                <div class="flex flex-wrap items-center gap-2">
                                                    <Button
                                                        variant="outline"
                                                        size="sm"
                                                        :disabled="completingTaskId === task.id"
                                                        :aria-label="task.completed_at ? `Reopen ${task.title}` : `Complete ${task.title}`"
                                                        @click="toggleTaskCompletion(task)"
                                                    >
                                                        <CheckSquare />
                                                        <span>{{ task.completed_at ? 'Reopen' : 'Complete' }}</span>
                                                    </Button>
                                                    <span class="text-sm text-muted-foreground">{{ task.completed_at ? 'Completed' : 'Open' }}</span>
                                                    <Button variant="ghost" size="icon-sm" aria-label="Edit task" @click="startTaskEdit(task)">
                                                        <Pencil />
                                                    </Button>
                                                </div>
                                            </template>
                                        </div>
                                    </div>
                                    <EmptyState v-else title="No tasks yet" description="No follow-up tasks are attached to this role yet.">
                                        <template #icon>
                                            <CheckSquare class="size-5 text-muted-foreground" />
                                        </template>
                                    </EmptyState>
                                </CardContent>
                            </Card>
                        </div>

                        <div class="space-y-5">
                            <Card>
                                <CardHeader class="flex flex-row items-center justify-between space-y-0">
                                    <CardTitle class="flex items-center gap-2">
                                        <UserRound class="size-5" />
                                        Contacts
                                    </CardTitle>
                                    <Button size="sm" @click="contactDialogOpen = true">
                                        <Plus />
                                        Add
                                    </Button>
                                </CardHeader>
                                <CardContent>
                                    <div v-if="application.contacts.length" class="space-y-4">
                                        <div v-for="contact in application.contacts" :key="contact.id" class="rounded-lg border p-3">
                                            <form v-if="editingContactId === contact.id" class="space-y-3" @submit.prevent="submitContactEdit(contact)">
                                                <div class="grid gap-3">
                                                    <Input v-model="contactEditForm.name" aria-label="Contact name" />
                                                    <Input v-model="contactEditForm.title" aria-label="Contact title" placeholder="Title" />
                                                    <Input v-model="contactEditForm.email" type="email" aria-label="Contact email" placeholder="Email" />
                                                    <Input v-model="contactEditForm.phone" aria-label="Contact phone" placeholder="Phone" />
                                                </div>
                                                <InputError :message="contactEditForm.errors.name" />
                                                <InputError :message="contactEditForm.errors.email" />
                                                <InputError :message="contactEditForm.errors.phone" />
                                                <div class="flex justify-end gap-2">
                                                    <Button type="button" variant="outline" size="sm" @click="editingContactId = null">Cancel</Button>
                                                    <Button type="submit" size="sm" :disabled="contactEditForm.processing">
                                                        {{ contactEditForm.processing ? 'Saving...' : 'Save' }}
                                                    </Button>
                                                </div>
                                            </form>
                                            <template v-else>
                                                <div class="flex items-start justify-between gap-3">
                                                    <div>
                                                        <p class="font-medium">{{ contact.name }}</p>
                                                        <p class="text-sm text-muted-foreground">{{ contact.title || 'Recruiting contact' }}</p>
                                                    </div>
                                                    <Button variant="ghost" size="icon-sm" aria-label="Edit contact" @click="startContactEdit(contact)">
                                                        <Pencil />
                                                    </Button>
                                                </div>
                                                <div class="mt-3 space-y-2 text-sm">
                                                    <a v-if="contact.email" class="flex items-center gap-2 hover:underline" :href="`mailto:${contact.email}`">
                                                        <Mail class="size-4 text-muted-foreground" />
                                                        {{ contact.email }}
                                                    </a>
                                                    <a v-if="contact.phone" class="flex items-center gap-2 hover:underline" :href="`tel:${contact.phone}`">
                                                        <Phone class="size-4 text-muted-foreground" />
                                                        {{ contact.phone }}
                                                    </a>
                                                </div>
                                            </template>
                                        </div>
                                    </div>
                                    <EmptyState v-else title="No contacts" description="No recruiter or hiring team contacts are attached.">
                                        <template #icon>
                                            <UserRound class="size-5 text-muted-foreground" />
                                        </template>
                                    </EmptyState>
                                </CardContent>
                            </Card>

                            <Card>
                                <CardHeader class="flex flex-row items-center justify-between space-y-0">
                                    <CardTitle class="flex items-center gap-2">
                                        <Paperclip class="size-5" />
                                        Attachments
                                    </CardTitle>
                                    <Button size="sm" @click="attachmentDialogOpen = true">
                                        <Upload />
                                        Upload
                                    </Button>
                                </CardHeader>
                                <CardContent>
                                    <div v-if="application.attachments.length" class="space-y-3">
                                        <div
                                            v-for="attachment in application.attachments"
                                            :key="attachment.id"
                                            class="flex flex-col gap-3 rounded-lg border p-3 text-sm sm:flex-row sm:items-center sm:justify-between"
                                        >
                                            <div class="flex min-w-0 items-start gap-3">
                                                <div class="rounded-md bg-muted p-2">
                                                    <component :is="attachmentIcon(attachment)" class="size-4 text-muted-foreground" />
                                                </div>
                                                <div class="min-w-0 space-y-1">
                                                    <p class="truncate font-medium">{{ attachment.original_name }}</p>
                                                    <p class="text-xs text-muted-foreground">
                                                        {{ formatAttachmentCategory(attachment.category) }} / {{ formatBytes(attachment.size) }} / uploaded {{ formatDateTime(attachment.uploaded_at) }}
                                                    </p>
                                                    <form v-if="editingAttachmentId === attachment.id" class="flex flex-col gap-2 pt-2 sm:flex-row sm:items-start" @submit.prevent="submitAttachmentEdit(attachment)">
                                                        <select
                                                            v-model="attachmentEditForm.category"
                                                            class="h-9 rounded-md border border-input bg-background px-3 text-sm"
                                                            aria-label="Attachment category"
                                                        >
                                                            <option value="resume">Resume</option>
                                                            <option value="cover_letter">Cover letter</option>
                                                            <option value="job_description">Job description</option>
                                                            <option value="other">Other</option>
                                                        </select>
                                                        <div class="flex gap-2">
                                                            <Button type="button" variant="outline" size="sm" @click="editingAttachmentId = null">Cancel</Button>
                                                            <Button type="submit" size="sm" :disabled="attachmentEditForm.processing">
                                                                {{ attachmentEditForm.processing ? 'Saving...' : 'Save' }}
                                                            </Button>
                                                        </div>
                                                    </form>
                                                    <InputError v-if="editingAttachmentId === attachment.id" :message="attachmentEditForm.errors.category" />
                                                </div>
                                            </div>

                                            <div class="flex flex-wrap items-center gap-2 sm:justify-end">
                                                <Button v-if="editingAttachmentId !== attachment.id" variant="outline" size="sm" @click="startAttachmentEdit(attachment)">
                                                    <Pencil />
                                                    Category
                                                </Button>
                                                <Button as-child variant="outline" size="sm">
                                                    <a :href="route('attachments.download', attachment.id)">
                                                        <Download />
                                                        Download
                                                    </a>
                                                </Button>
                                                <Button
                                                    variant="ghost"
                                                    size="icon-sm"
                                                    :disabled="deletingAttachmentId === attachment.id"
                                                    :aria-label="`Delete ${attachment.original_name}`"
                                                    @click="deleteAttachment(attachment)"
                                                >
                                                    <Trash2 />
                                                </Button>
                                            </div>
                                        </div>
                                    </div>
                                    <EmptyState v-else title="No files" description="No resumes, cover letters, or job descriptions are attached.">
                                        <template #icon>
                                            <Paperclip class="size-5 text-muted-foreground" />
                                        </template>
                                    </EmptyState>
                                </CardContent>
                            </Card>

                            <Card>
                                <CardHeader class="flex flex-row items-center justify-between space-y-0">
                                    <CardTitle class="flex items-center gap-2">
                                        <Activity class="size-5" />
                                        Activity
                                    </CardTitle>
                                </CardHeader>
                                <CardContent>
                                    <div v-if="activityEntries.length" class="space-y-4">
                                        <div v-for="activity in activityEntries" :key="activity.id" class="border-l-2 pl-4">
                                            <p class="text-sm text-muted-foreground">{{ activity.body }}</p>
                                            <p class="mt-1 text-xs text-muted-foreground">{{ formatDateTime(activity.created_at) }} / activity</p>
                                        </div>
                                    </div>
                                    <EmptyState v-else title="No activity yet" description="Task changes, interview updates, and status moves will appear here automatically.">
                                        <template #icon>
                                            <Activity class="size-5 text-muted-foreground" />
                                        </template>
                                    </EmptyState>
                                </CardContent>
                            </Card>
                        </div>
                    </div>
                </div>

                <DialogFooter v-if="!editing">
                    <Button variant="outline" @click="$emit('update:open', false)">Close</Button>
                </DialogFooter>
            </template>
        </DialogContent>
    </Dialog>

    <Dialog v-model:open="noteDialogOpen">
        <DialogContent>
            <form class="space-y-4" @submit.prevent="submitNote">
                <DialogHeader>
                    <DialogTitle>Add note</DialogTitle>
                    <DialogDescription>Save recruiter feedback, research, or follow-up context.</DialogDescription>
                </DialogHeader>
                <div class="space-y-2">
                    <Label for="modal_note_body">Note</Label>
                    <textarea
                        id="modal_note_body"
                        v-model="noteForm.body"
                        rows="5"
                        class="flex w-full rounded-md border border-input bg-background px-3 py-2 text-sm ring-offset-background focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2"
                    />
                    <InputError :message="noteForm.errors.body" />
                </div>
                <DialogFooter>
                    <Button type="button" variant="outline" @click="noteDialogOpen = false">Cancel</Button>
                    <Button type="submit" :disabled="noteForm.processing">
                        {{ noteForm.processing ? 'Saving...' : 'Save note' }}
                    </Button>
                </DialogFooter>
            </form>
        </DialogContent>
    </Dialog>

    <Dialog v-model:open="contactDialogOpen">
        <DialogContent>
            <form class="space-y-4" @submit.prevent="submitContact">
                <DialogHeader>
                    <DialogTitle>Add contact</DialogTitle>
                    <DialogDescription>Attach a recruiter, hiring manager, or referral contact to this application.</DialogDescription>
                </DialogHeader>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div class="space-y-2">
                        <Label for="modal_contact_name">Name</Label>
                        <Input id="modal_contact_name" v-model="contactForm.name" />
                        <InputError :message="contactForm.errors.name" />
                    </div>
                    <div class="space-y-2">
                        <Label for="modal_contact_title">Title</Label>
                        <Input id="modal_contact_title" v-model="contactForm.title" />
                        <InputError :message="contactForm.errors.title" />
                    </div>
                    <div class="space-y-2">
                        <Label for="modal_contact_email">Email</Label>
                        <Input id="modal_contact_email" v-model="contactForm.email" type="email" />
                        <InputError :message="contactForm.errors.email" />
                    </div>
                    <div class="space-y-2">
                        <Label for="modal_contact_phone">Phone</Label>
                        <Input id="modal_contact_phone" v-model="contactForm.phone" />
                        <InputError :message="contactForm.errors.phone" />
                    </div>
                    <div class="space-y-2 sm:col-span-2">
                        <Label for="modal_contact_linkedin">LinkedIn URL</Label>
                        <Input id="modal_contact_linkedin" v-model="contactForm.linkedin_url" />
                        <InputError :message="contactForm.errors.linkedin_url" />
                    </div>
                </div>
                <DialogFooter>
                    <Button type="button" variant="outline" @click="contactDialogOpen = false">Cancel</Button>
                    <Button type="submit" :disabled="contactForm.processing">
                        {{ contactForm.processing ? 'Saving...' : 'Save contact' }}
                    </Button>
                </DialogFooter>
            </form>
        </DialogContent>
    </Dialog>

    <Dialog v-model:open="interviewDialogOpen">
        <DialogContent>
            <form class="space-y-4" @submit.prevent="submitInterview">
                <DialogHeader>
                    <DialogTitle>Schedule interview</DialogTitle>
                    <DialogDescription>Add the next interview round and preparation context.</DialogDescription>
                </DialogHeader>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div class="space-y-2">
                        <Label for="modal_interview_type">Type</Label>
                        <select id="modal_interview_type" v-model="interviewForm.type" class="h-10 w-full rounded-md border border-input bg-background px-3 text-sm">
                            <option value="phone_screen">Phone screen</option>
                            <option value="technical">Technical</option>
                            <option value="behavioral">Behavioral</option>
                            <option value="onsite">Onsite</option>
                            <option value="final">Final</option>
                        </select>
                        <InputError :message="interviewForm.errors.type" />
                    </div>
                    <div class="space-y-2">
                        <Label for="modal_interview_scheduled_at">Scheduled time</Label>
                        <Input id="modal_interview_scheduled_at" v-model="interviewForm.scheduled_at" type="datetime-local" />
                        <InputError :message="interviewForm.errors.scheduled_at" />
                    </div>
                    <div class="space-y-2 sm:col-span-2">
                        <Label for="modal_interview_location">Location or link</Label>
                        <Input id="modal_interview_location" v-model="interviewForm.location" placeholder="Zoom, Google Meet, onsite address" />
                        <InputError :message="interviewForm.errors.location" />
                    </div>
                </div>
                <DialogFooter>
                    <Button type="button" variant="outline" @click="interviewDialogOpen = false">Cancel</Button>
                    <Button type="submit" :disabled="interviewForm.processing">
                        {{ interviewForm.processing ? 'Saving...' : 'Save interview' }}
                    </Button>
                </DialogFooter>
            </form>
        </DialogContent>
    </Dialog>

    <Dialog v-model:open="taskDialogOpen">
        <DialogContent>
            <form class="space-y-4" @submit.prevent="submitTask">
                <DialogHeader>
                    <DialogTitle>Add task</DialogTitle>
                    <DialogDescription>Create a follow-up with priority and an optional due date.</DialogDescription>
                </DialogHeader>
                <div class="space-y-2">
                    <Label for="modal_task_title">Task</Label>
                    <Input id="modal_task_title" v-model="taskForm.title" />
                    <InputError :message="taskForm.errors.title" />
                </div>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div class="space-y-2">
                        <Label for="modal_task_priority">Priority</Label>
                        <select id="modal_task_priority" v-model="taskForm.priority" class="h-10 w-full rounded-md border border-input bg-background px-3 text-sm">
                            <option value="low">Low</option>
                            <option value="medium">Medium</option>
                            <option value="high">High</option>
                        </select>
                        <InputError :message="taskForm.errors.priority" />
                    </div>
                    <div class="space-y-2">
                        <Label for="modal_task_due_at">Due date</Label>
                        <Input id="modal_task_due_at" v-model="taskForm.due_at" type="datetime-local" />
                        <InputError :message="taskForm.errors.due_at" />
                    </div>
                </div>
                <DialogFooter>
                    <Button type="button" variant="outline" @click="taskDialogOpen = false">Cancel</Button>
                    <Button type="submit" :disabled="taskForm.processing">
                        {{ taskForm.processing ? 'Saving...' : 'Save task' }}
                    </Button>
                </DialogFooter>
            </form>
        </DialogContent>
    </Dialog>

    <Dialog v-model:open="attachmentDialogOpen">
        <DialogContent>
            <form class="space-y-4" @submit.prevent="submitAttachment">
                <DialogHeader>
                    <DialogTitle>Upload attachment</DialogTitle>
                    <DialogDescription>Attach a private resume, cover letter, or job description to this application.</DialogDescription>
                </DialogHeader>
                <div class="space-y-2">
                    <Label for="modal_attachment_category">Category</Label>
                    <select id="modal_attachment_category" v-model="attachmentForm.category" class="h-10 w-full rounded-md border border-input bg-background px-3 text-sm">
                        <option value="resume">Resume</option>
                        <option value="cover_letter">Cover letter</option>
                        <option value="job_description">Job description</option>
                        <option value="other">Other</option>
                    </select>
                    <InputError :message="attachmentForm.errors.category" />
                </div>
                <div class="space-y-2">
                    <Label for="modal_attachment_file">File</Label>
                    <Input id="modal_attachment_file" type="file" @change="selectAttachmentFile" />
                    <InputError :message="attachmentForm.errors.file" />
                </div>
                <DialogFooter>
                    <Button type="button" variant="outline" @click="attachmentDialogOpen = false">Cancel</Button>
                    <Button type="submit" :disabled="attachmentForm.processing">
                        <Upload />
                        {{ attachmentForm.processing ? 'Uploading...' : 'Upload' }}
                    </Button>
                </DialogFooter>
            </form>
        </DialogContent>
    </Dialog>
</template>
