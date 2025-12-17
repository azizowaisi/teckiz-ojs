import { defineStore } from 'pinia'
import { ref } from 'vue'
import api from '../services/api'

interface Submission {
  id: string
  title: string
  abstract?: string
  keywords?: string
  status: string
  journal: {
    id: string
    title: string
  }
  author: {
    id: string
    firstName?: string
    lastName?: string
  }
  createdAt: string
}

export const useSubmissionsStore = defineStore('submissions', () => {
  const submissions = ref<Submission[]>([])
  const loading = ref(false)

  async function fetchSubmissions() {
    loading.value = true
    try {
      const response = await api.get('/submissions')
      submissions.value = response.data['hydra:member'] || response.data
    } catch (error) {
      console.error('Failed to fetch submissions:', error)
    } finally {
      loading.value = false
    }
  }

  async function createSubmission(data: {
    title: string
    abstract?: string
    keywords?: string
    journal: string
  }) {
    try {
      const response = await api.post('/submissions', data)
      await fetchSubmissions()
      return response.data
    } catch (error) {
      console.error('Failed to create submission:', error)
      throw error
    }
  }

  async function updateSubmission(id: string, data: Partial<Submission>) {
    try {
      const response = await api.put(`/submissions/${id}`, data)
      await fetchSubmissions()
      return response.data
    } catch (error) {
      console.error('Failed to update submission:', error)
      throw error
    }
  }

  return {
    submissions,
    loading,
    fetchSubmissions,
    createSubmission,
    updateSubmission,
  }
})

