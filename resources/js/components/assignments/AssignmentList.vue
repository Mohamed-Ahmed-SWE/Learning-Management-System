<template>
    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6 text-gray-900">
                    <div class="flex justify-between items-center mb-6">
                        <h2 class="text-2xl font-semibold">Assignments</h2>
                    </div>
                    
                    <div v-if="assignments.length === 0" class="text-center py-4">
                        <p class="text-gray-500">No assignments found.</p>
                    </div>

                    <div v-else class="space-y-4">
                        <div v-for="assignment in assignments" :key="assignment.id" 
                             class="border rounded-lg p-4 hover:shadow-md transition-shadow">
                            <div class="flex justify-between items-start">
                                <div>
                                    <h3 class="text-lg font-medium">{{ assignment.title }}</h3>
                                    <p class="text-sm text-gray-600 mt-1">{{ assignment.course.title }}</p>
                                    <p class="text-sm text-gray-500 mt-2">{{ assignment.description }}</p>
                                </div>
                                <div class="text-right">
                                    <p class="text-sm font-medium" :class="{
                                        'text-red-600': isOverdue(assignment.due_date),
                                        'text-green-600': !isOverdue(assignment.due_date)
                                    }">
                                        Due: {{ formatDate(assignment.due_date) }}
                                    </p>
                                    <p v-if="assignment.submissions?.length > 0" class="text-sm text-green-600 mt-1">
                                        Submitted
                                    </p>
                                </div>
                            </div>
                            
                            <div class="mt-4 flex justify-between items-center">
                                <div class="space-x-2">
                                    <Link :href="route('assignments.show', assignment.id)" 
                                          class="text-indigo-600 hover:text-indigo-800">
                                        View Details
                                    </Link>
                                    <a v-if="assignment.pdf_path" :href="route('assignments.download', assignment.id)" 
                                       class="text-indigo-600 hover:text-indigo-800">
                                        Download PDF
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Pagination -->
                    <div v-if="links.length > 3" class="mt-6">
                        <Pagination :links="links" />
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>

<script setup>
import { Link } from '@inertiajs/vue3';
import Pagination from '@/components/Pagination.vue';

const props = defineProps({
    initialAssignments: {
        type: Object,
        required: true
    }
});

const assignments = props.initialAssignments.data;
const links = props.initialAssignments.links;

const formatDate = (date) => new Date(date).toLocaleDateString();

// The assignment is open until the end of its due date.
const isOverdue = (dueDate) => {
    return new Date(`${dueDate}T23:59:59`) < new Date();
};
</script>
