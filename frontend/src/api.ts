import { ref } from 'vue'

export type Member = { id: number; name: string }
export type Site = {
  id: number; name: string; url: string; client: string | null; owner: Member | null
  domain: { name: string; registrar: string | null; renew_on: string | null }
  ssl_until: string | null; notes: string | null; hosting: string | null
  cms: string | null; stack: string | null; owner_id: number | null
  checks_enabled: boolean; interval_minutes: number; timeout_seconds: number
  expected_codes: string; crawl_enabled: boolean; page_limit: number
}
export const user = ref<Member | null>(null)
let token = ''

export async function api<T>(path: string, method = 'GET', body?: unknown): Promise<T> {
  const response = await fetch('/api/' + path, {
    method, cache: 'no-store', signal: AbortSignal.timeout(10000),
    headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': token },
    body: JSON.stringify(body),
  })
  if (response.status === 419 || (response.status === 401 && path !== 'login')) {
    user.value = null
    token = ''
    throw new Error('Сессия истекла. Войдите снова.')
  }
  if (response.status === 429) throw new Error('Слишком много попыток. Подождите минуту.')
  if (response.status === 404) throw new Error('Сайт не найден.')
  if (response.status >= 500) throw new Error('Сервер недоступен. Проверьте запуск Laravel.')
  const data = await response.json()
  if (!response.ok) throw new Error(data.message || 'Ошибка запроса')
  return data
}

export async function session(path = 'session', credentials?: {email: string; password: string}) {
  if (!token && path === 'login') await session()
  const data = await api<{ user: Member | null; token: string }>(path, path === 'session' ? 'GET' : 'POST', credentials)
  token = data.token
  user.value = data.user
}
