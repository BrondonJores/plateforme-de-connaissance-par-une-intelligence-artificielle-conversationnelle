import { useEffect, useState } from 'react'
import { listCategories, listPopularTags } from '@/features/publications/publicationService'

export default function usePublicationTaxonomies() {
  const [state, setState] = useState({
    categories: [],
    tags: [],
    isLoading: true,
    error: null,
  })

  useEffect(() => {
    let isCancelled = false
    const controller = new AbortController()

    Promise.all([
      listCategories(controller.signal),
      listPopularTags(controller.signal),
    ])
      .then(([categories, tags]) => {
        if (isCancelled) {
          return
        }

        setState({
          categories,
          tags,
          isLoading: false,
          error: null,
        })
      })
      .catch((error) => {
        if (isCancelled || error.name === 'AbortError') {
          return
        }

        setState({
          categories: [],
          tags: [],
          isLoading: false,
          error: error.message ?? 'Impossible de charger les filtres.',
        })
      })

    return () => {
      isCancelled = true
      controller.abort()
    }
  }, [])

  return state
}