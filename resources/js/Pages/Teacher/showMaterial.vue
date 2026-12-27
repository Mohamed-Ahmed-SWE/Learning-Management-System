<template>
  <AuthenticatedLayout>
    <template #header>
      <h2 class="text-2xl font-semibold">{{ material.title }}</h2>
    </template>

    <div class="mt-6 max-w-4xl mx-auto px-4 space-y-4">
      <p class="text-gray-600">Course: {{ material.course.title }}</p>
      <p class="text-gray-900 whitespace-pre-line">{{ material.content || 'No description.' }}</p>
      <div class="flex gap-4">
        <a
          v-if="material.pdf_path"
          :href="route('materials.download', material.id)"
          class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded"
        >
          Download File
        </a>
        <Link :href="route('teacher.materials.edit', material.id)" class="bg-yellow-600 text-white px-4 py-2 rounded">Edit</Link>
        <Link :href="route('teacher.materials.upload')" class="text-gray-600 hover:underline py-2">Back</Link>
      </div>
    </div>
  </AuthenticatedLayout>
</template>

<script setup>
import { Link } from '@inertiajs/vue3'
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'

defineProps({
  material: { type: Object, required: true },
})
</script>
