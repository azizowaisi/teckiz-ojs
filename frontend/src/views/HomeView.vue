<template>
  <div class="home">
    <header>
      <h1>Teckiz OJS</h1>
      <nav>
        <router-link to="/submissions">Submissions</router-link>
        <router-link to="/journals">Journals</router-link>
        <button v-if="authStore.isAuthenticated" @click="handleLogout">Logout</button>
        <router-link v-else to="/login">Login</router-link>
      </nav>
    </header>
    <main>
      <h2>Welcome to Teckiz OJS</h2>
      <p>A modern journal management system</p>
    </main>
  </div>
</template>

<script setup lang="ts">
import { useRouter } from 'vue-router'
import { useAuthStore } from '../stores/auth'

const router = useRouter()
const authStore = useAuthStore()

async function handleLogout() {
  await authStore.logout()
  router.push('/login')
}
</script>

<style scoped>
.home {
  min-height: 100vh;
}

header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 1rem 2rem;
  background: white;
  box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
}

nav {
  display: flex;
  gap: 1rem;
  align-items: center;
}

nav a,
button {
  padding: 0.5rem 1rem;
  text-decoration: none;
  color: #007bff;
  border: 1px solid #007bff;
  border-radius: 4px;
  background: white;
  cursor: pointer;
}

main {
  padding: 2rem;
  text-align: center;
}
</style>
