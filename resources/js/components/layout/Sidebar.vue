<script setup>
import { usePage } from "@inertiajs/vue3";
import { computed } from 'vue';
import SidebarLink from '@/components/layout/SidebarLink.vue';
const props = defineProps({
    isOpen: {
        type: Boolean,
        required: true
    }
});

// Where Courses and Assignments lead for each role
const role = usePage().props.auth.user.role?.name;
const coursesRoute = { admin: 'courses', teacher: 'teacher.materials.upload', student: 'dashboard' }[role];
const assignmentsRoute = role === 'teacher' ? 'teacher.assignments.index' : 'assignments.index';

const navItems = [
    { name: 'Dashboard', icon: 'bi-house-fill', route: 'dashboard' },
    { name: 'Courses', icon: 'bi-book-fill', route: coursesRoute },
    { name: 'Assignments', icon: 'bi-file-earmark-text-fill', route: assignmentsRoute }
];

// Computed class for the sidebar based on open state
const sidebarClass = computed(() => {
    return props.isOpen ? 'translate-x-0' : '-translate-x-full';
});
</script>

<template>
    <div 
        class="fixed top-16 left-0 h-[calc(100vh-4rem)] w-64 bg-white shadow-lg transform transition-transform duration-300 ease-in-out z-40"
        :class="sidebarClass"
    >
        <div class="p-9">
            <div class="text-2xl font-bold text-indigo-600 mb-8"></div>
            <nav class="space-y-4">
                <SidebarLink 
                    v-for="item in navItems" 
                    :key="item.name"
                    :href="route(item.route)"
                >
                    <i :class="[item.icon, 'text-lg']"></i>
                    <span>{{ item.name }}</span>
                </SidebarLink>
            </nav>
        </div>
    </div>
</template>