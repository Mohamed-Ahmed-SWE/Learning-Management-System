<template>
    <AuthenticatedLayout>
        <Head title="Assignments" />
        <template #header>
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                Assignments
            </h2>
        </template>

        <AssignmentList :initial-assignments="assignments" />
    </AuthenticatedLayout>
</template>

<script setup>
import { Head } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import AssignmentList from '@/components/assignments/AssignmentList.vue';

defineProps({
    assignments: {
        type: Object,
        required: true
    }
});
</script>
