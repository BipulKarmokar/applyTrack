<script setup>
import { Button } from '@/components/ui/button';
import { Link } from '@inertiajs/vue3';

defineProps({
    pagination: { type: Object, required: true },
});
</script>

<template>
    <div v-if="pagination.links?.length > 3" class="flex flex-col gap-3 border-t px-4 py-3 sm:flex-row sm:items-center sm:justify-between">
        <p class="text-sm text-muted-foreground">
            Showing {{ pagination.from || 0 }} to {{ pagination.to || 0 }} of {{ pagination.total || 0 }} applications
        </p>

        <div class="flex flex-wrap gap-2">
            <template v-for="link in pagination.links" :key="link.label">
                <Button v-if="link.url" as-child :variant="link.active ? 'default' : 'outline'" size="sm">
                    <Link :href="link.url" preserve-scroll>
                        <span v-html="link.label" />
                    </Link>
                </Button>
                <Button v-else variant="outline" size="sm" disabled>
                    <span v-html="link.label" />
                </Button>
            </template>
        </div>
    </div>
</template>
