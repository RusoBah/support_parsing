<script setup lang="ts">
import { onMounted, ref } from 'vue'

const state = ref<'loading' | 'ok' | 'error'>('loading')
const labels = { loading: 'Проверяем связь…', ok: 'API отвечает', error: 'Нет связи с API' }

async function check() {
  state.value = 'loading'
  try {
    const response = await fetch('/api/health', { signal: AbortSignal.timeout(6000), cache: 'no-store' })
    if (!response.ok || (await response.json()).status !== 'ok') throw new Error()
    state.value = 'ok'
  } catch {
    state.value = 'error'
  }
}
onMounted(check)
</script>
<template>
  <small>Техническая поддержка</small>
  <h1>Обзор</h1>
  <section>
    <h2>Соединение с сервисом</h2>
    <p role="status" :class="state">{{ labels[state] }}</p>
    <button :disabled="state === 'loading'" @click="check">Проверить связь</button>
  </section>
  <p>Проверки сайтов ещё не запущены. <RouterLink to="/sites">Перейти к списку →</RouterLink></p>
</template>
