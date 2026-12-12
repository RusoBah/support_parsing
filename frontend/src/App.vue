<script setup lang="ts">
import { onMounted, ref } from 'vue'
import { session, user } from './api'

const busy = ref(true)
const email = ref('')
const password = ref('')
const error = ref('')
async function auth(path: string) {
  busy.value = true
  error.value = ''
  try {
    await session(path, path === 'login' ? { email: email.value, password: password.value } : undefined)
  } catch (e) {
    error.value = String(e instanceof Error ? e.message : e)
  } finally {
    password.value = ''
    busy.value = false
  }
}
onMounted(() => auth('session'))
</script>
<template>
  <header><nav>
    <strong><svg width="32" height="32" viewBox="0 0 32 32" aria-hidden="true"><rect width="32" height="32" rx="9" fill="#14675c"/><path d="M4 17h7l4-9 4 16 3-7h6" stroke="white" fill="none" stroke-width="2"/></svg>Пульс</strong>
    <template v-if="user">
      <RouterLink to="/">Обзор</RouterLink>
      <RouterLink to="/sites">Сайты</RouterLink>
      <button class="plain" :disabled="busy" @click="auth('logout')">Выйти · {{ user.name }}</button>
    </template>
  </nav></header>
  <main>
    <p v-if="error" role="alert" class="error">{{ error }}</p>
    <RouterView v-if="user" :key="$route.path" />
    <p v-else-if="busy">Проверяем сессию…</p>
    <section v-else class="login">
      <small>Техническая поддержка</small><h1>Вход в команду</h1>
      <form @submit.prevent="auth('login')">
        <label>Почта<input v-model.trim="email" type="email" autocomplete="username" required></label>
        <label>Пароль<input v-model="password" type="password" autocomplete="current-password" required></label>
        <button>Войти</button>
      </form>
    </section>
  </main>
</template>
