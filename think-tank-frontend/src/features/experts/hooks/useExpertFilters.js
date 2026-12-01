import { useEffect, useState } from 'react'
import { listExpertSpecializations } from '@/features/experts/expertService'

export default function useExpertFilters() {
  const [state, setState] = useState({
    specializations: [],
    isLoading: true,
    error: null,
  })

  useEffect(() => {
    let isCancelled = false
    const controller = new AbortController()

    listExpertSpecializations(controller.signal)
      .then((specializations) => {
        if (isCancelled) {
          return
        }

        setState({
          specializations,
          isLoading: false,
          error: null,
        })
      })
      .catch((error) => {
        if (isCancelled || error.name === 'AbortError') {
          return
        }

        setState({
          specializations: [],
          isLoading: false,
          error: error.message ?? 'Impossible de charger les filtres experts.',
        })
      })

    return () => {
      isCancelled = true
      controller.abort()
    }
  }, [])

  return state
}