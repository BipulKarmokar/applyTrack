<script setup>
import { Head, Link } from '@inertiajs/vue3';
import { BriefcaseBusiness, LogIn } from 'lucide-vue-next';
</script>

<template>
    <Head title="ApplyTrack CRM" />

    <main class="flex min-h-screen items-center justify-center bg-background px-6 py-12 text-foreground">
        <section class="w-full max-w-3xl text-center">
            <div class="mx-auto flex size-14 items-center justify-center rounded-xl bg-primary text-primary-foreground">
                <BriefcaseBusiness class="size-7" />
            </div>
            <p class="mt-6 text-sm font-medium text-muted-foreground">Candidate pipeline workspace</p>
            <h1 class="mt-3 text-4xl font-semibold tracking-normal">ApplyTrack CRM</h1>
            <p class="mx-auto mt-4 max-w-2xl text-base text-muted-foreground">
                Track applications, interviews, contacts, tasks, notes, deadlines, and private resume files from one focused dashboard.
            </p>
            <div class="mt-8 flex justify-center">
                <Link
                    :href="route('login')"
                    class="inline-flex h-10 items-center justify-center gap-2 rounded-md bg-primary px-4 py-2 text-sm font-medium text-primary-foreground hover:bg-primary/90"
                >
                    <LogIn class="size-4" />
                    Sign in
                </Link>
            </div>
        </section>
    </main>
</template>
