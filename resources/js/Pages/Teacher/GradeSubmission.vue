<template>
  <AuthenticatedLayout>
    <template #header>
      <h2 class="text-2xl font-semibold">Grade Submission</h2>
    </template>

    <form @submit.prevent="submitForm" class="mt-6 space-y-4">
      <p>
        <a :href="route('submissions.download', submission.id)" class="text-blue-600 underline">{{ submission.student.name }}</a>
        - {{ submission.assignment.title }}
      </p>
      <div>
        <label for="grade">Grade</label>
        <input id="grade" type="text" v-model="form.grade" required maxlength="20" class="w-full border px-4 py-2" />
      </div>
      <div>
        <label for="feedback">Feedback</label>
        <textarea id="feedback" v-model="form.feedback" maxlength="2000" class="w-full border px-4 py-2"></textarea>
      </div>

      <button class="bg-blue-600 text-white px-4 py-2 rounded">Save</button>
    </form>
  </AuthenticatedLayout>
</template>

<script setup>
import { ref } from 'vue'
import { router } from '@inertiajs/vue3'
import axios from 'axios'
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'

const props = defineProps({
  submission: { type: Object, required: true },
})

const form = ref({
  grade: props.submission.grade ?? '',
  feedback: props.submission.feedback ?? '',
})

const submitForm = async () => {
  try {
    await axios.put(`/api/submissions/${props.submission.id}`, form.value)
    router.visit(route('teacher.assignments.index'))
  } catch (error) {
    alert(error.response?.data?.message || 'Failed to save the grade.')
  }
}
</script>
