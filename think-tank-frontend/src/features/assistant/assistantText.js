const NARROW_NBSP = '\u202F'
const TIME_COLON_TOKEN = '[[time-colon]]'

export function sanitizeAssistantText(input) {
  const text = typeof input === 'string' ? input.replace(/\r\n?/g, '\n').trim() : ''

  if (!text) {
    return ''
  }

  const lines = text.split('\n')
  const cleaned = []
  let droppingMetadataBlock = false

  lines.forEach(function (rawLine) {
    const line = rawLine.trim()

    if (!line) {
      if (!droppingMetadataBlock && cleaned[cleaned.length - 1] !== '') {
        cleaned.push('')
      }
      return
    }

    if (isMetadataHeaderLine(line)) {
      droppingMetadataBlock = true
      return
    }

    if (droppingMetadataBlock) {
      if (isLikelyMetadataLine(line)) {
        return
      }

      droppingMetadataBlock = false
    }

    if (isLikelyMetadataLine(line)) {
      return
    }

    cleaned.push(line)
  })

  return normalizeFrenchDisplayText(cleaned.join('\n').replace(/\n{3,}/g, '\n\n').trim())
}

export function normalizeFrenchDisplayText(input) {
  return normalizeFrenchText(input, {
    capitalize: false,
    inferTerminalPunctuation: false,
  })
}

export function normalizeFrenchTranscript(input, options = {}) {
  return normalizeFrenchText(input, {
    capitalize: true,
    inferTerminalPunctuation: Boolean(options.isFinal),
  })
}

function isMetadataHeaderLine(line) {
  const normalized = line.trim().toLowerCase()

  return normalized === 'recherche web utilisée'
    || normalized === 'sources'
    || normalized === 'source'
}

function isLikelyMetadataLine(line) {
  const normalized = line.trim().toLowerCase()

  if (!normalized) {
    return true
  }

  if (/^\d+\s+référence\(s\)$/u.test(normalized)) {
    return true
  }

  if (/^\d+\s+source\(s\)$/u.test(normalized)) {
    return true
  }

  if (/^https?:\/\/\S+$/iu.test(line)) {
    return true
  }

  if (/^\|.+\|$/u.test(line)) {
    return true
  }

  if ((line.match(/\|/g) || []).length >= 4) {
    return true
  }

  if (/^\d+\s*\|\s*/u.test(line)) {
    return true
  }

  if (/^[-*]?\s*(source|sources|référence|références)\s*:?\s*$/u.test(normalized)) {
    return true
  }

  return false
}

function normalizeFrenchText(input, options = {}) {
  const text = typeof input === 'string' ? input : ''
  if (!text.trim()) {
    return ''
  }

  const capitalize = options.capitalize !== false
  const inferTerminalPunctuation = options.inferTerminalPunctuation === true

  let normalized = text.replace(/\r\n?/g, '\n').trim()

  normalized = protectTimeColons(normalized)
  normalized = normalized.replace(/[ \t]*\n[ \t]*/g, '\n')
  normalized = normalized.replace(/[ \t]{2,}/g, ' ')
  normalized = normalized.replace(/\u00A0/g, ' ')

  normalized = normalized.replace(/[ \t]*([,;!?])/g, '$1')
  normalized = normalized.replace(/[ \t]*:[ \t]*/g, ': ')
  normalized = normalized.replace(/[ \t]*\.[ \t]*/g, '. ')
  normalized = normalized.replace(/[ \t]*,[ \t]*/g, ', ')
  normalized = normalized.replace(/[ \t]*;[ \t]*/g, '; ')
  normalized = normalized.replace(/[ \t]*![ \t]*/g, '! ')
  normalized = normalized.replace(/[ \t]*\?[ \t]*/g, '? ')

  normalized = normalized.replace(/ ?([;!?])/g, NARROW_NBSP + '$1')
  normalized = normalized.replace(/ ?: /g, NARROW_NBSP + ': ')
  normalized = normalized.replaceAll(TIME_COLON_TOKEN, ':')

  normalized = normalized.replace(/[ ]+\n/g, '\n')
  normalized = normalized.replace(/\n{3,}/g, '\n\n')
  normalized = normalized.replace(/[ ]{2,}/g, ' ')

  if (capitalize) {
    normalized = normalized.replace(/(^|[\n.!?]\s+)([a-zà-öø-ÿ])/gu, function (match, prefix, letter) {
      return prefix + letter.toUpperCase()
    })
  }

  normalized = normalized.trim()

  if (inferTerminalPunctuation && normalized && !/[.!?…]$/.test(normalized)) {
    normalized += '.'
  }

  return normalized
}

function protectTimeColons(input) {
  return input.replace(/\b(\d{1,2}):(\d{2})\b/g, '$1' + TIME_COLON_TOKEN + '$2')
}
