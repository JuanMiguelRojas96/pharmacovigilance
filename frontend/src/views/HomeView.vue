<script setup lang="ts">
import { onMounted, ref } from 'vue'
import axios from 'axios'

type ApiStatus = 'checking' | 'up' | 'down'

const apiStatus = ref<ApiStatus>('checking')

onMounted(async () => {
  try {
    await axios.get('/api/v1/health')
    apiStatus.value = 'up'
  } catch {
    apiStatus.value = 'down'
  }
})
</script>

<template>
  <main class="flex min-h-screen items-center justify-center bg-slate-50 p-4">
    <section class="w-full max-w-md rounded-lg bg-white p-6 text-center shadow">
      <h1 class="text-xl font-semibold text-slate-800">Pharmacovigilance</h1>
      <p class="mt-2 text-slate-600">
        API status:
        <strong data-testid="api-status">{{ apiStatus }}</strong>
      </p>
    </section>
  </main>
</template>
