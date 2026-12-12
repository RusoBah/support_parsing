<script setup lang="ts">
import { ref, onMounted } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { api, type Site, type Member } from './api'

const id = useRoute().params.id
const router = useRouter()
const team = ref<Member[]>([])
const ready = ref(false)
const busy = ref(false)
const error = ref('')
const saved = ref(false)
const form = ref({
  name: '', url: '', domain: '', registrar: '', renew_on: '', ssl_until: '',
  client: '', owner_id: null as number | null, hosting: '', cms: '', stack: '', notes: '',
  checks_enabled: false, interval_minutes: 5, timeout_seconds: 10, expected_codes: '200',
  crawl_enabled: false, page_limit: 100,
})
function fill(site: Site) {
  const { domain, ...data } = site
  for (const key of Object.keys(form.value)) {
    if (key in data) Object.assign(form.value, { [key]: data[key as keyof typeof data] })
  }
  Object.assign(form.value, {domain: domain.name, registrar: domain.registrar, renew_on: domain.renew_on})
}
onMounted(async () => {
  try {
    team.value = await api<Member[]>('team')
    if (id) fill(await api<Site>('sites/' + id))
    ready.value = true
  } catch (e) { error.value = String(e) }
})
async function submit() {
  error.value = ''
  busy.value = true
  saved.value = false
  try {
    const site = await api<Site>(id ? 'sites/' + id : 'sites', id ? 'PATCH' : 'POST', form.value)
    if (!id) await router.replace('/sites/' + site.id)
    else { fill(site); saved.value = true }
  } catch (e) { error.value = String(e) }
  finally { busy.value = false }
}
</script>
<template>
  <RouterLink to="/sites">← Все сайты</RouterLink>
  <h1>{{ id ? form.name : 'Новый сайт' }}</h1>
  <p v-if="!ready">{{ error || 'Загрузка…' }}</p>
  <form v-else @submit.prevent="submit" @input="saved=false">
    <section>
      <h2>Проект</h2>
      <div class="grid">
        <label>Название *<input v-model.trim="form.name" required maxlength="255"></label>
        <label>URL *<input v-model.trim="form.url" type="url" required placeholder="https://shop.example.org"></label>
        <label>Клиент<input v-model="form.client"></label>
        <label>Ответственный<select v-model="form.owner_id"><option :value="null">Не назначен</option><option v-for="person in team" :key="person.id" :value="person.id">{{ person.name }}</option></select></label>
        <label>CMS<input v-model="form.cms"></label>
        <label>Стек<input v-model="form.stack"></label>
        <label>Хостинг<input v-model="form.hosting"></label>
        <label>SSL действует до<input v-model="form.ssl_until" type="date"></label>
      </div>
      <label>Заметки без паролей<textarea v-model="form.notes" maxlength="5000" /></label>
    </section>
    <section>
      <h2>Домен</h2>
      <p>При привязке существующего домена загрузятся его данные. Изменения регистратора и срока в сохранённой карточке действуют для всех его сайтов.</p>
      <div class="grid">
        <label>Домен без схемы *<input v-model.trim="form.domain" required placeholder="example.org"></label>
        <label>Регистратор<input v-model="form.registrar"></label>
        <label>Продление (вручную)<input v-model="form.renew_on" type="date"></label>
      </div>
    </section>
    <section>
      <h2>Параметры мониторинга</h2>
      <p>Настройки сохраняются. Автоматический запуск проверок и история обходов появятся позже.</p>
      <div class="grid">
        <label><input v-model="form.checks_enabled" type="checkbox"> Проверять URL</label>
        <label><input v-model="form.crawl_enabled" type="checkbox"> Обходить страницы</label>
        <label>Интервал, мин<input v-model.number="form.interval_minutes" type="number" min="1" max="1440" required></label>
        <label>Таймаут, сек<input v-model.number="form.timeout_seconds" type="number" min="1" max="60" required></label>
        <label>Ожидаемые коды через запятую<input v-model="form.expected_codes" required></label>
        <label>Лимит страниц<input v-model.number="form.page_limit" type="number" min="1" max="10000" required></label>
      </div>
    </section>
    <p v-if="error" role="alert" class="error">{{ error }}</p>
    <p v-if="saved" role="status" class="ok">Изменения сохранены</p>
    <button :disabled="busy">{{ busy ? 'Сохранение…' : 'Сохранить' }}</button>
  </form>
</template>
