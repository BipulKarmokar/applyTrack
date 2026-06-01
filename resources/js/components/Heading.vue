<script setup>
import { Separator } from '@/components/ui/separator';
defineProps({
    title: { type: String, required: true },
    description: { type: String, required: false },
});
</script>

<template>
    <div class="mb-8 space-y-0.5">
        <h2 class="text-xl font-semibold tracking-tight">{{ title }}</h2>
        <p v-if="description" class="text-sm text-muted-foreground">
            {{ description }}
        </p>
    </div>
    <Separator class="my-6" />
</template>
