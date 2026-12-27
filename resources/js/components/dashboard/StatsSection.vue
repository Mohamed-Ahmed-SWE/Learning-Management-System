<script setup>
import StatCard from '@/components/dashboard/StatCard.vue';

const props = defineProps({
    stats: {
        type: Object,
        required: true
    }
});

const cards = [
    { value: props.stats.teachers, icon: 'bi-mortarboard-fill', label: 'Teachers' },
    { value: props.stats.students, icon: 'bi-people-fill', label: 'Students' },
    { value: props.stats.courses, icon: 'bi-book-fill', label: 'Courses' },
    { value: props.stats.materials, icon: 'bi-file-earmark-text-fill', label: 'Materials' }
];
</script>

<template>
    <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 gap-8 mt-16 text-center">
        <StatCard
            v-for="stat in cards"
            :key="stat.label"
            :value="stat.value"
            :icon="stat.icon"
            :label="stat.label"
        />
    </div>
</template>