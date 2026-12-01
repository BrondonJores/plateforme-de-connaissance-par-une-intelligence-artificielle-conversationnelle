import { useEffect, useState } from 'react'

const defaultMeta = {
  total: 0,
  perPage: 0,
  currentPage: 1,
  lastPage: 1,
}

export default function useRemoteCollection(loader, params) {
  const [state, setState] = useState({
    items: [],
    meta: defaultMeta,
    error: null,
    requestKey: '',
    status: 'pending',
  })

  const requestKey = JSON.stringify(params)
  const isLoading = state.requestKey !== requestKey || state.status === 'pending'
  const error = state.requestKey === requestKey ? state.error : null

  useEffect(() => {
    let isCancelled = false
    const controller = new AbortController()

    loader(params, controller.signal)
      .then((result) => {
        if (isCancelled) {
          return
        }

        setState({
          items: result.items,
          meta: result.meta,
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
  }, [loader, params, requestKey])

  return {
    items: state.items,
    meta: state.meta,
    error,
    isLoading,
  }
}