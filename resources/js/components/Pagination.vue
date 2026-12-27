<script setup>
import { Link } from '@inertiajs/vue3';

defineProps({
    links: {
        type: Array,
        required: true
    }
});
</script>

<template>
    <div class="flex flex-wrap gap-2">
        <component
            :is="link.url ? Link : 'span'"
            v-for="link in links"
            :key="link.label"
            :href="link.url || undefined"
            class="px-3 py-1 rounded border text-sm"
            :class="link.active ? 'bg-indigo-600 text-white' : link.url ? 'bg-white text-gray-700' : 'bg-white text-gray-400'"
        ><span v-html="link.label"></span></component>
    </div>
</template>
