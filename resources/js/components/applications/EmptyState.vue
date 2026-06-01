<script setup>
defineProps({
    title: { type: String, required: true },
    description: { type: String, required: true },
});
</script>

<template>
    <div class="flex min-h-72 flex-col items-center justify-center rounded-lg border border-dashed px-6 py-12 text-center">
        <div class="mx-auto mb-4 flex size-12 items-center justify-center rounded-lg bg-muted">
            <slot name="icon" />
        </div>
        <h3 class="text-base font-semibold">{{ title }}</h3>
        <p class="mt-2 max-w-md text-sm text-muted-foreground">{{ description }}</p>
        <div class="mt-5">
            <slot />
        </div>
    </div>
</template>
