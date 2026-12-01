const AUTH_STORAGE_KEY = 'think-tank.auth.session'

function getStorage() {
  if (typeof window === 'undefined') {
    return null
  }

  return window.localStorage
}

export function getStoredAuthSession() {
  const storage = getStorage()

  if (!storage) {
    return null
  }

  try {
    const rawValue = storage.getItem(AUTH_STORAGE_KEY)
    return rawValue ? JSON.parse(rawValue) : null
  } catch {
    return null
  }
}

export function getStoredAuthToken() {
  return getStoredAuthSession()?.token ?? null
}

export function setStoredAuthSession(session) {
  const storage = getStorage()

  if (!storage) {
    return
  }

  storage.setItem(AUTH_STORAGE_KEY, JSON.stringify(session))
}

export function clearStoredAuthSession() {
  const storage = getStorage()

  if (!storage) {
    return
  }

  storage.removeItem(AUTH_STORAGE_KEY)
}
