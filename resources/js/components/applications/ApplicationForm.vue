<script setup>
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Link, useForm } from '@inertiajs/vue3';
import { ArrowLeft, Save } from 'lucide-vue-next';
import { nextTick, onMounted, watch } from 'vue';

const props = defineProps({
    application: { type: Object, default: () => ({}) },
    statusOptions: { type: Array, required: true },
    priorityOptions: { type: Array, required: true },
    sourceOptions: { type: Array, default: () => [] },
    submitLabel: { type: String, required: true },
    action: { type: String, required: true },
    method: { type: String, default: 'post' },
    cancelHref: { type: String, default: null },
    autofocusField: { type: String, default: null },
});

const emit = defineEmits(['cancel', 'error', 'success']);

const value = (key, fallback = '') => props.application?.[key] ?? fallback;

const form = useForm({
    company_name: value('company_name'),
    title: value('title'),
    status: value('status', 'applied'),
    source: value('source'),
    employment_type: value('employment_type'),
    location: value('location'),
    salary_range: value('salary_range'),
    posting_url: value('posting_url'),
    priority: value('priority', 'medium'),
    applied_at: value('applied_at'),
    deadline_at: value('deadline_at'),
    description: value('description'),
});

const submit = () => {
    if (form.processing) {
        return;
    }

    const options = {
        preserveScroll: true,
        onError: () => emit('error'),
        onSuccess: () => emit('success'),
    };

    if (props.method === 'put') {
        form.put(props.action, options);
        return;
    }

    form.post(props.action, options);
};

const focusField = async (field) => {
    if (!field) {
        return;
    }

    await nextTick();

    const element = document.getElementById(field);
    element?.focus();
    element?.select?.();
    element?.showPicker?.();
};

onMounted(() => focusField(props.autofocusField));

watch(
    () => props.autofocusField,
    (field) => focusField(field),
);

defineExpose({ submit });
</script>

<template>
    <form class="space-y-6" @submit.prevent="submit">
        <Card>
            <CardHeader>
                <CardTitle>Role details</CardTitle>
            </CardHeader>
            <CardContent class="grid gap-5 md:grid-cols-2">
                <div class="space-y-2">
                    <Label for="company_name">Company</Label>
                    <Input id="company_name" v-model="form.company_name" autocomplete="organization" />
                    <InputError :message="form.errors.company_name" />
                </div>

                <div class="space-y-2">
                    <Label for="title">Job title</Label>
                    <Input id="title" v-model="form.title" autocomplete="organization-title" />
                    <InputError :message="form.errors.title" />
                </div>

                <div class="space-y-2">
                    <Label for="status">Status</Label>
                    <select
                        id="status"
                        v-model="form.status"
                        class="flex h-10 w-full rounded-md border border-input bg-background px-3 py-2 text-sm ring-offset-background focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2"
                    >
                        <option v-for="option in statusOptions" :key="option.value" :value="option.value">
                            {{ option.label }}
                        </option>
                    </select>
                    <InputError :message="form.errors.status" />
                </div>

                <div class="space-y-2">
                    <Label for="priority">Priority</Label>
                    <select
                        id="priority"
                        v-model="form.priority"
                        class="flex h-10 w-full rounded-md border border-input bg-background px-3 py-2 text-sm ring-offset-background focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2"
                    >
                        <option v-for="option in priorityOptions" :key="option.value" :value="option.value">
                            {{ option.label }}
                        </option>
                    </select>
                    <InputError :message="form.errors.priority" />
                </div>

                <div class="space-y-2">
                    <Label for="source">Source</Label>
                    <Input id="source" v-model="form.source" list="source-options" placeholder="LinkedIn, referral, company site" />
                    <datalist id="source-options">
                        <option v-for="option in sourceOptions" :key="option.value" :value="option.value" />
                    </datalist>
                    <InputError :message="form.errors.source" />
                </div>

                <div class="space-y-2">
                    <Label for="employment_type">Employment type</Label>
                    <Input id="employment_type" v-model="form.employment_type" placeholder="Full-time, contract, remote" />
                    <InputError :message="form.errors.employment_type" />
                </div>

                <div class="space-y-2">
                    <Label for="location">Location</Label>
                    <Input id="location" v-model="form.location" placeholder="Remote, New York, hybrid" />
                    <InputError :message="form.errors.location" />
                </div>

                <div class="space-y-2">
                    <Label for="salary_range">Salary range</Label>
                    <Input id="salary_range" v-model="form.salary_range" placeholder="$110k-$140k" />
                    <InputError :message="form.errors.salary_range" />
                </div>

                <div class="space-y-2 md:col-span-2">
                    <Label for="posting_url">Posting URL</Label>
                    <Input id="posting_url" v-model="form.posting_url" inputmode="url" placeholder="https://..." />
                    <InputError :message="form.errors.posting_url" />
                </div>
            </CardContent>
        </Card>

        <Card>
            <CardHeader>
                <CardTitle>Timing and notes</CardTitle>
            </CardHeader>
            <CardContent class="grid gap-5 md:grid-cols-2">
                <div class="space-y-2">
                    <Label for="applied_at">Applied date</Label>
                    <Input id="applied_at" v-model="form.applied_at" type="date" />
                    <InputError :message="form.errors.applied_at" />
                </div>

                <div class="space-y-2">
                    <Label for="deadline_at">Deadline</Label>
                    <Input id="deadline_at" v-model="form.deadline_at" type="date" />
                    <InputError :message="form.errors.deadline_at" />
                </div>

                <div class="space-y-2 md:col-span-2">
                    <Label for="description">Description or notes</Label>
                    <textarea
                        id="description"
                        v-model="form.description"
                        rows="6"
                        class="flex w-full rounded-md border border-input bg-background px-3 py-2 text-sm ring-offset-background placeholder:text-muted-foreground focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2"
                    />
                    <InputError :message="form.errors.description" />
                </div>
            </CardContent>
        </Card>

        <div class="flex flex-col-reverse gap-3 sm:flex-row sm:items-center sm:justify-between">
            <Button v-if="cancelHref" as-child variant="outline">
                <Link :href="cancelHref">
                    <ArrowLeft />
                    Cancel
                </Link>
            </Button>
            <Button v-else type="button" variant="outline" @click="emit('cancel')">
                <ArrowLeft />
                Cancel
            </Button>

            <Button type="submit" :disabled="form.processing">
                <Save />
                {{ form.processing ? 'Saving...' : submitLabel }}
            </Button>
        </div>
    </form>
</template>
