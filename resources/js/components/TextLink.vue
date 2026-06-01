<script setup>
import { Link } from '@inertiajs/vue3';
defineProps({
    href: { type: String, required: true },
    tabindex: { type: Number, required: false },
    method: { type: String, required: false },
    as: { type: String, required: false },
});
</script>

<template>
    <Link
        :href="href"
        :tabindex="tabindex"
        :method="method"
        :as="as"
        class="hover:decoration-current! text-foreground underline decoration-neutral-300 underline-offset-4 transition-colors duration-300 ease-out dark:decoration-neutral-500"
    >
        <slot />
    </Link>
</template>
