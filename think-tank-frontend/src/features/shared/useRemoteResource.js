import { useEffect, useState } from 'react'

export default function useRemoteResource(loader, param) {
  const [state, setState] = useState({
    item: null,
    error: null,
    requestKey: '',
    status: 'pending',
  })

  const requestKey = JSON.stringify(param)
  const isLoading = state.requestKey !== requestKey || state.status === 'pending'
  const error = state.requestKey === requestKey ? state.error : null

  useEffect(() => {
    let isCancelled = false
    const controller = new AbortController()

    loader(param, controller.signal)
      .then((item) => {
        if (isCancelled) {
          return
        }

        setState({
          item,
          error: null,
          requestKey,
          status: 'success',
        })
      })
      .catch((requestError) => {
        if (isCancelled || requestError.name === 'AbortError') {
          return
        }

        setState((currentState) => ({
          ...currentState,
          error: requestError.message ?? 'Une erreur est survenue.',
          requestKey,
          status: 'error',
        }))
      })

    return () => {
      isCancelled = true
      controller.abort()
    }
  }, [loader, param, requestKey])

  return {
    item: state.item,
    error,
    isLoading,
  }
}