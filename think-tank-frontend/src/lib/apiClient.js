import { API_BASE_URL } from '@/config/api'
import { getStoredAuthToken } from '@/features/auth/authStorage'

function normalizeBaseUrl() {
  return API_BASE_URL.endsWith('/') ? API_BASE_URL.slice(0, -1) : API_BASE_URL
}

function buildQueryString(query = {}) {
  const params = new URLSearchParams()

  Object.entries(query).forEach(([key, value]) => {
    if (value === undefined || value === null || value === '') {
      return
    }

    params.set(key, String(value))
  })

  const queryString = params.toString()

  return queryString ? '?' + queryString : ''
}

export function buildApiUrl(path, query = {}) {
  const normalizedPath = path.startsWith('/') ? path : '/' + path
  const baseUrl = normalizeBaseUrl()
  const queryString = buildQueryString(query)

  if (/^https?:\/\//.test(baseUrl)) {
    const url = new URL(baseUrl + normalizedPath)
    Object.entries(query).forEach(([key, value]) => {
      if (value === undefined || value === null || value === '') {
        return
      }

      url.searchParams.set(key, String(value))
    })

    return url.toString()
  }

  return baseUrl + normalizedPath + queryString
}

export async function fetchJson(path, { query, method = 'GET', body, headers = {}, signal } = {}) {
  const authToken = getStoredAuthToken()

  const response = await fetch(buildApiUrl(path, query), {
    method,
    headers: {
      Accept: 'application/json',
      ...(body !== undefined ? { 'Content-Type': 'application/json' } : {}),
      ...(authToken ? { Authorization: 'Bearer ' + authToken } : {}),
      ...headers,
    },
    body: body !== undefined ? JSON.stringify(body) : undefined,
    signal,
  })

  const payload = await response.json().catch(() => null)

  if (!response.ok) {
    const error = new Error(payload?.message ?? 'La requête a échoué (' + response.status + ').')
    error.status = response.status
    error.payload = payload
    throw error
  }

  return payload
}
