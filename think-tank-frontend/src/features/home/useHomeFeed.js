import { useEffect, useState } from 'react'
import { getHomeFeed } from '@/features/home/homeService'

export default function useHomeFeed() {
  const [state, setState] = useState({
    data: null,
    isLoading: true,
    error: null,
  })

  useEffect(() => {
    let isCancelled = false
    const controller = new AbortController()

    getHomeFeed(controller.signal)
      .then((data) => {
        if (isCancelled) {
          return
        }

        setState({
          data,
          isLoading: false,
          error: null,
        })
      })
      .catch((error) => {
        if (isCancelled || error.name === 'AbortError') {
          return
        }

        setState({
          data: null,
          isLoading: false,
          error: error.message ?? 'Impossible de charger les contenus dynamiques.',
        })
      })

    return () => {
      isCancelled = true
      controller.abort()
    }
  }, [])

  return state
}