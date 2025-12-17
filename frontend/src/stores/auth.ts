import { defineStore } from 'pinia'
import { ref, computed } from 'vue'
import api from '../services/api'

interface User {
  id: string
  email: string
  firstName?: string
  lastName?: string
  roles: string[]
  company?: string
}

export const useAuthStore = defineStore('auth', () => {
  const user = ref<User | null>(null)
  const token = ref<string | null>(localStorage.getItem('auth_token'))

  const isAuthenticated = computed(() => !!token.value && !!user.value)

  async function login(email: string, password: string) {
    try {
      const response = await api.post('/login_check', { email, password })
      token.value = response.data.token
      localStorage.setItem('auth_token', token.value)
      await fetchUser()
      return true
    } catch (error) {
      console.error('Login failed:', error)
      throw error
    }
  }

  async function logout() {
    token.value = null
    user.value = null
    localStorage.removeItem('auth_token')
  }

  async function fetchUser() {
    try {
      const response = await api.get('/me')
      user.value = response.data
    } catch (error) {
      console.error('Failed to fetch user:', error)
      await logout()
    }
  }

  async function register(data: {
    email: string
    password: string
    firstName?: string
    lastName?: string
  }) {
    try {
      await api.post('/register', data)
      return true
    } catch (error) {
      console.error('Registration failed:', error)
      throw error
    }
  }

  return {
    user,
    token,
    isAuthenticated,
    login,
    logout,
    fetchUser,
    register,
  }
})

