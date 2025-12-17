<template>
  <div class="submission-detail">
    <h1>{{ submission?.title }}</h1>
    <div v-if="submission">
      <p><strong>Status:</strong> {{ submission.status }}</p>
      <p><strong>Journal:</strong> {{ submission.journal?.title }}</p>
      <p v-if="submission.abstract"><strong>Abstract:</strong> {{ submission.abstract }}</p>
      <p v-if="submission.keywords"><strong>Keywords:</strong> {{ submission.keywords }}</p>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, onMounted } from 'vue'
import { useRoute } from 'vue-router'
import api from '../services/api'

const route = useRoute()
const submission = ref(null)

onMounted(async () => {
  try {
    const response = await api.get(`/submissions/${route.params.id}`)
    submission.value = response.data
  } catch (error) {
    console.error('Failed to fetch submission:', error)
  }
})
</script>

<style scoped>
.submission-detail {
  padding: 2rem;
  max-width: 800px;
  margin: 0 auto;
}
</style>

