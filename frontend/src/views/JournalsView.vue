<template>
  <div class="journals">
    <h1>Journals</h1>
    <div v-if="loading">Loading...</div>
    <div v-else class="journals-list">
      <div v-for="journal in journals" :key="journal.id" class="journal-card">
        <h3>{{ journal.title }}</h3>
        <p v-if="journal.description">{{ journal.description }}</p>
        <p v-if="journal.issn">ISSN: {{ journal.issn }}</p>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, onMounted } from 'vue'
import api from '../services/api'

const journals = ref([])
const loading = ref(false)

onMounted(async () => {
  loading.value = true
  try {
    const response = await api.get('/journals')
    journals.value = response.data['hydra:member'] || response.data
  } catch (error) {
    console.error('Failed to fetch journals:', error)
  } finally {
    loading.value = false
  }
})
</script>

<style scoped>
.journals {
  padding: 2rem;
}

.journals-list {
  display: grid;
  gap: 1rem;
}

.journal-card {
  background: white;
  padding: 1.5rem;
  border-radius: 8px;
  box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
}
</style>

