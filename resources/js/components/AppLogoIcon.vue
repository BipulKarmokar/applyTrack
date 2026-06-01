<script setup>
import { computed } from 'vue';

defineOptions({
    inheritAttrs: false,
});

const props = defineProps({
    class: { type: null, required: false },
});

const className = computed(() => props.class);
</script>

<template>
    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 40 40" :class="className" fill="none" v-bind="$attrs">
        <rect x="5" y="6" width="30" height="28" rx="6" stroke="currentColor" stroke-width="3" />
        <path d="M13 26V15h4.5c3.2 0 5.5 2.2 5.5 5.5S20.7 26 17.5 26H13Z" fill="currentColor" />
        <path d="M24 26V15h3v8h5v3h-8Z" fill="currentColor" />
    </svg>
</template>
