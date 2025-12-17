<template>
  <div class="new-submission">
    <h1>New Submission</h1>
    <form @submit.prevent="handleSubmit">
      <div class="form-group">
        <label for="title">Title *</label>
        <input id="title" v-model="form.title" type="text" required />
      </div>
      <div class="form-group">
        <label for="abstract">Abstract</label>
        <textarea id="abstract" v-model="form.abstract" rows="5"></textarea>
      </div>
      <div class="form-group">
        <label for="keywords">Keywords</label>
        <input id="keywords" v-model="form.keywords" type="text" />
      </div>
      <div class="form-group">
        <label for="journal">Journal *</label>
        <select id="journal" v-model="form.journal" required>
          <option value="">Select a journal</option>
          <option v-for="journal in journals" :key="journal.id" :value="journal.id">
            {{ journal.title }}
          </option>
        </select>
      </div>
      <button type="submit" :disabled="loading">Submit</button>
    </form>
  </div>
</template>

<script setup lang="ts">
import { ref, onMounted } from 'vue'
import { useRouter } from 'vue-router'
import { useSubmissionsStore } from '../stores/submissions'
import api from '../services/api'

const router = useRouter()
const submissionsStore = useSubmissionsStore()

const form = ref({
  title: '',
  abstract: '',
  keywords: '',
  journal: '',
})

const journals = ref([])
const loading = ref(false)

onMounted(async () => {
  try {
    const response = await api.get('/journals')
    journals.value = response.data['hydra:member'] || response.data
  } catch (error) {
    console.error('Failed to fetch journals:', error)
  }
})

async function handleSubmit() {
  loading.value = true
  try {
    await submissionsStore.createSubmission(form.value)
    router.push('/submissions')
  } catch (error) {
    console.error('Failed to create submission:', error)
  } finally {
    loading.value = false
  }
}
</script>

<style scoped>
.new-submission {
  padding: 2rem;
  max-width: 800px;
  margin: 0 auto;
}

.form-group {
  margin-bottom: 1.5rem;
}

label {
  display: block;
  margin-bottom: 0.5rem;
  font-weight: 500;
}

input,
textarea,
select {
  width: 100%;
  padding: 0.75rem;
  border: 1px solid #ddd;
  border-radius: 4px;
  font-size: 1rem;
}

button {
  padding: 0.75rem 1.5rem;
  background: #007bff;
  color: white;
  border: none;
  border-radius: 4px;
  cursor: pointer;
}

button:disabled {
  background: #ccc;
  cursor: not-allowed;
}
</style>

