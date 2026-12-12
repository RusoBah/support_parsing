<script setup lang="ts">
import { ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { api, type Site } from './api'

const route = useRoute()
const router = useRouter()
const search = ref('')
type Page = { data: Site[]; total: number; current_page: number; last_page: number }
const result = ref<Page>()
const error = ref('')
let seq = 0
function go(page: number) {
  router.push({ path: '/sites', query: { q: search.value, page } })
}
watch(() => route.fullPath, async () => {
  const current = ++seq
  search.value = String(route.query.q || '')
  const params = new URLSearchParams({ q: search.value, page: String(route.query.page || 1) })
  result.value = undefined
  error.value = ''
  try {
    const data = await api<Page>('sites?' + params)
    if (seq === current) result.value = data
  } catch (e) { if (seq === current) error.value = String(e) }
}, { immediate: true })
</script>
<template>
  <small>Реестр проектов</small>
  <div class="row"><h1>Сайты</h1><RouterLink class="action" to="/sites/new">+ Добавить сайт</RouterLink></div>
  <form class="row" @submit.prevent="go(1)">
    <input v-model.trim="search" aria-label="Поиск" maxlength="120" type="search" placeholder="Название или адрес">
    <button>Найти</button>
  </form>
  <p v-if="error" class="error">{{ error }}</p>
  <p v-else-if="!result">Загружаем…</p>
  <p v-else-if="!result.total">Сайтов не найдено.</p>
  <template v-else>
    <p>Всего: {{ result.total }} · Автоматические проверки ещё не запущены</p>
    <div class="scroll"><table>
      <thead><tr><th>Проект</th><th>Ответственный</th><th>Продление домена</th><th>SSL до</th><th>Последняя проверка</th></tr></thead>
      <tbody><tr v-for="site in result.data" :key="site.id">
        <td><RouterLink :to="'/sites/' + site.id">{{ site.name }}</RouterLink><div>{{ site.url }}</div></td>
        <td>{{ site.owner?.name || 'Не назначен' }}</td>
        <td>{{ site.domain.renew_on || '—' }}</td><td>{{ site.ssl_until || '—' }}</td><td>Нет данных</td>
      </tr></tbody>
    </table></div>
    <div class="row"><button :disabled="result.current_page <= 1" @click="go(result.current_page-1)">Назад</button>
      {{ result.current_page }} / {{ result.last_page }}
      <button :disabled="result.current_page >= result.last_page" @click="go(result.current_page+1)">Далее</button>
    </div>
  </template>
</template>
