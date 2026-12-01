export function normalizeMediaUrl(value) {
  if (value === undefined || value === null) return null
  if (typeof value !== 'string') return value

  const trimmed = value.trim()

  if (!trimmed) return null

  if (/^https?:\/\/host\.docker\.internal(?::\d+)?\//i.test(trimmed)) {
    try {
      const url = new URL(trimmed)
      return url.pathname + url.search + url.hash
    } catch {
      return trimmed.replace(/^https?:\/\/host\.docker\.internal(?::\d+)?/i, '')
    }
  }

  if (trimmed.startsWith('storage/')) return '/' + trimmed

  return trimmed
}