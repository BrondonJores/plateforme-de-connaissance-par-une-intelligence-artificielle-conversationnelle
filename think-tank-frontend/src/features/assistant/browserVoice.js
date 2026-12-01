function getSpeechRecognitionConstructor() {
  if (typeof window === 'undefined') {
    return null
  }

  return window.SpeechRecognition || window.webkitSpeechRecognition || null
}

export function supportsBrowserSpeechRecognition() {
  return Boolean(getSpeechRecognitionConstructor())
}

export function supportsBrowserSpeechSynthesis() {
  return typeof window !== 'undefined' && 'speechSynthesis' in window && 'SpeechSynthesisUtterance' in window
}

export function createSpeechRecognition(callbacks = {}, options = {}) {
  const Recognition = getSpeechRecognitionConstructor()
  if (!Recognition) {
    return null
  }

  const recognition = new Recognition()
  recognition.lang = typeof options.language === 'string' && options.language.trim() ? options.language.trim() : 'fr-FR'
  recognition.continuous = options.continuous === true
  recognition.interimResults = options.interimResults !== false
  recognition.maxAlternatives = Number.isInteger(options.maxAlternatives) && options.maxAlternatives > 0
    ? options.maxAlternatives
    : 1

  recognition.onstart = function () {
    callbacks.onStart?.()
  }

  recognition.onresult = function (event) {
    let transcript = ''
    let confidence = 0
    let isFinal = false

    for (let index = event.resultIndex; index < event.results.length; index += 1) {
      const result = event.results[index]
      transcript += result[0]?.transcript || ''
      confidence = Math.max(confidence, Number(result[0]?.confidence || 0))
      if (result.isFinal) {
        isFinal = true
      }
    }

    callbacks.onResult?.({
      confidence,
      isFinal,
      transcript: transcript.trim(),
    })
  }

  recognition.onerror = function (event) {
    callbacks.onError?.(event.error || 'speech-error')
  }

  recognition.onend = function () {
    callbacks.onEnd?.()
  }

  return recognition
}

export function speakText(text, callbacks = {}) {
  if (!supportsBrowserSpeechSynthesis()) {
    return false
  }

  const content = String(text || '').trim()
  if (!content) {
    return false
  }

  window.speechSynthesis.cancel()

  const utterance = new window.SpeechSynthesisUtterance(content)
  utterance.lang = 'fr-FR'
  utterance.rate = 1
  utterance.pitch = 1

  utterance.onstart = function () {
    callbacks.onStart?.()
  }

  utterance.onend = function () {
    callbacks.onEnd?.()
  }

  utterance.onerror = function () {
    callbacks.onError?.()
  }

  window.speechSynthesis.speak(utterance)
  return true
}

export function stopSpeaking() {
  if (supportsBrowserSpeechSynthesis()) {
    window.speechSynthesis.cancel()
  }
}
