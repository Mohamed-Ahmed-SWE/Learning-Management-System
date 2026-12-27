<template>
  <AuthenticatedLayout>
    <template #header>
      <h2 class="text-2xl font-semibold">Edit Material</h2>
    </template>

    <form @submit.prevent="submitForm" class="mt-6 space-y-4">
      <div>
        <label for="title">Title</label>
        <input id="title" type="text" v-model="form.title" required class="w-full border px-4 py-2" />
      </div>
      <div>
        <label for="content">Content</label>
        <textarea id="content" v-model="form.content" class="w-full border px-4 py-2"></textarea>
      </div>
      <div>
        <label for="file">Replace File (optional)</label>
        <input id="file" type="file" accept="application/pdf,video/*" @change="handleFile" class="w-full" />
      </div>

      <button class="bg-yellow-600 text-white px-4 py-2 rounded">Update</button>
    </form>
  </AuthenticatedLayout>
</template>

<script setup>
import { ref } from 'vue'
import { router } from '@inertiajs/vue3'
import axios from 'axios'
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'

const props = defineProps({
  material: { type: Object, required: true },
})

const form = ref({
  title: props.material.title,
  content: props.material.content ?? '',
  file: null,
})

const handleFile = (e) => {
  form.value.file = e.target.files[0]
}

const submitForm = async () => {
  const data = new FormData()
  for (let key in form.value) {
    if (form.value[key]) data.append(key, form.value[key])
    else if (key === 'content') data.append(key, '')
  }

  try {
    await axios.post(`/api/materials/${props.material.id}?_method=PUT`, data)
    router.visit(route('teacher.materials.upload'))
  } catch (error) {
    alert(error.response?.data?.message || 'Failed to update material.')
  }
}
</script>
