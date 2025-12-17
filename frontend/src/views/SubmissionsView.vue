<template>
  <div class="submissions">
    <header>
      <h1>Submissions</h1>
      <router-link to="/submissions/new" class="btn-primary">New Submission</router-link>
    </header>
    <div v-if="loading" class="loading">Loading...</div>
    <div v-else class="submissions-list">
      <div
        v-for="submission in submissionsStore.submissions"
        :key="submission.id"
        class="submission-card"
        @click="$router.push(`/submissions/${submission.id}`)"
      >
        <h3>{{ submission.title }}</h3>
        <p class="journal">{{ submission.journal?.title }}</p>
        <p class="status">Status: {{ submission.status }}</p>
        <p class="date">{{ formatDate(submission.createdAt) }}</p>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { onMounted } from 'vue'
import { useSubmissionsStore } from '../stores/submissions'

const submissionsStore = useSubmissionsStore()
const loading = submissionsStore.loading

onMounted(() => {
  submissionsStore.fetchSubmissions()
})

function formatDate(dateString: string) {
  return new Date(dateString).toLocaleDateString()
}
</script>

<style scoped>
.submissions {
  padding: 2rem;
}

header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 2rem;
}

.btn-primary {
  padding: 0.75rem 1.5rem;
  background: #007bff;
  color: white;
  text-decoration: none;
  border-radius: 4px;
}

.submissions-list {
  display: grid;
  gap: 1rem;
}

.submission-card {
  background: white;
  padding: 1.5rem;
  border-radius: 8px;
  box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
  cursor: pointer;
  transition: transform 0.2s;
}

.submission-card:hover {
  transform: translateY(-2px);
  box-shadow: 0 4px 8px rgba(0, 0, 0, 0.15);
}

h3 {
  margin: 0 0 0.5rem 0;
}

.journal {
  color: #666;
  margin: 0.5rem 0;
}

.status {
  font-weight: 500;
  margin: 0.5rem 0;
}

.date {
  color: #999;
  font-size: 0.9rem;
}
</style>

