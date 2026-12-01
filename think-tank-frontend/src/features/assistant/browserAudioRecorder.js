export function supportsAudioRecording() {
  return typeof window !== 'undefined'
    && typeof navigator !== 'undefined'
    && Boolean(navigator.mediaDevices?.getUserMedia)
    && typeof window.MediaRecorder !== 'undefined'
}

export async function createAudioRecordingSession(callbacks = {}) {
  if (!supportsAudioRecording()) {
    throw new Error('L’enregistrement audio du navigateur n’est pas disponible ici.')
  }

  const stream = await navigator.mediaDevices.getUserMedia({ audio: true })
  const mimeType = window.MediaRecorder.isTypeSupported('audio/webm')
    ? 'audio/webm'
    : ''
  const recorder = new window.MediaRecorder(stream, mimeType ? { mimeType } : undefined)
  const chunks = []

  recorder.onstart = function () {
    callbacks.onStart?.()
  }

  recorder.ondataavailable = function (event) {
    if (event.data && event.data.size > 0) {
      chunks.push(event.data)
    }
  }

  recorder.onerror = function () {
    callbacks.onError?.()
  }

  const stopped = new Promise(function (resolve) {
    recorder.onstop = function () {
      const blob = new Blob(chunks, {
        type: mimeType || 'audio/webm',
      })

      stream.getTracks().forEach(function (track) {
        track.stop()
      })

      callbacks.onStop?.(blob)
      resolve(blob)
    }
  })

  recorder.start()

  return {
    stop: function () {
      if (recorder.state !== 'inactive') {
        recorder.stop()
      }

      return stopped
    },
  }
}
