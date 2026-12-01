const longDateFormatter = new Intl.DateTimeFormat('fr-FR', {
  day: 'numeric',
  month: 'long',
  year: 'numeric',
})

const shortDateFormatter = new Intl.DateTimeFormat('fr-FR', {
  day: 'numeric',
  month: 'short',
})

const timeFormatter = new Intl.DateTimeFormat('fr-FR', {
  hour: '2-digit',
  minute: '2-digit',
})

function toDate(value) {
  if (!value) {
    return null
  }

  const normalizedValue = typeof value === 'string' ? value.replace(' ', 'T') : value
  const parsed = new Date(normalizedValue)

  return Number.isNaN(parsed.getTime()) ? null : parsed
}

function toDisplayFallback(value, fallback) {
  if (typeof value === 'string' && value.trim().length > 0) {
    return value.trim()
  }

  return fallback
}

export function formatDisplayDate(value, fallback = 'Date à confirmer') {
  const date = toDate(value)

  return date ? longDateFormatter.format(date) : toDisplayFallback(value, fallback)
}

export function formatShortDate(value, fallback = 'Date à confirmer') {
  const date = toDate(value)

  return date ? shortDateFormatter.format(date) : toDisplayFallback(value, fallback)
}

export function formatDisplayTime(value, fallback = 'Heure à confirmer') {
  const date = toDate(value)

  return date ? timeFormatter.format(date) : toDisplayFallback(value, fallback)
}
