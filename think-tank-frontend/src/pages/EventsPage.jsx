import { useState } from 'react'
import EditorialPageHero from '@/components/ui/EditorialPageHero'
import PaginationControls from '@/components/ui/PaginationControls'
import PageState from '@/components/ui/PageState'
import AssistantInlinePromptLink from '@/features/assistant/components/AssistantInlinePromptLink'
import { useAuth } from '@/features/auth/useAuth'
import EventListItem from '@/features/events/components/EventListItem'
import { listEvents } from '@/features/events/eventService'
import useRemoteCollection from '@/features/shared/useRemoteCollection'
import { pageMedia } from '@/data/pageMedia'
import { useDocumentTitle } from '@/hooks/useDocumentTitle'

export default function EventsPage() {
  const auth = useAuth()
  const [searchInput, setSearchInput] = useState('')
  const [params, setParams] = useState({
    page: 1,
    perPage: 8,
    filter: 'all',
    search: '',
    type: '',
  })
  const collectionParams = {
    ...params,
    viewerKey: auth.token ? 'auth:' + auth.token : auth.status,
  }
  const { items, meta, isLoading, error } = useRemoteCollection(listEvents, collectionParams)

  useDocumentTitle('Think Tank Afrique · Méditerranée - Événements')

  const hasActiveFilters = Boolean(params.search)

  function updateFilters(nextValues) {
    setParams((current) => ({
      ...current,
      ...nextValues,
      page: 1,
    }))
  }

  function handleSubmit(event) {
    event.preventDefault()
    updateFilters({ search: searchInput.trim() })
  }

  function clearFilters() {
    setSearchInput('')
    setParams((current) => ({
      ...current,
      page: 1,
      search: '',
    }))
  }

  return (
    <main className="page-storyflow bg-white">
      <EditorialPageHero
        className="border-b-0"
        eyebrow="Agenda"
        title={'Briefings, conférences et rencontres pour prolonger la recherche.'}
        description={'L’agenda ne sert pas seulement à annoncer des dates. Il aide à voir où les débats se tiennent, sous quelle forme et autour de quelles questions publiques ils prennent corps.'}
        actions={[{ label: 'Voir les publications', to: '/reports', variant: 'secondary' }]}
        media={{
          type: pageMedia.events.hero.type,
          src: pageMedia.events.hero.src,
          poster: pageMedia.events.hero.poster,
          alt: pageMedia.events.hero.alt,
          caption: pageMedia.events.hero.caption,
        }}
      />

      <section className="bg-white pb-14 pt-4 sm:pb-16 sm:pt-5 lg:pb-20">
        <div className="w-full space-y-6 px-2 sm:px-3 lg:px-4">
          <div className="overflow-hidden border-y border-[#dce6ee] bg-white">
            <form className="grid gap-4 px-4 py-5 sm:px-6 sm:py-5 lg:px-8 lg:grid-cols-[minmax(0,1fr)_auto_auto_auto] lg:items-end" onSubmit={handleSubmit}>
              <label className="block space-y-2">
                <span className="text-[0.72rem] font-semibold uppercase tracking-[0.22em] text-[#31536F]">Mot-clé</span>
                <input
                  className="h-12 w-full rounded-full border border-[#c7d8e8] bg-white px-5 text-sm text-[#16324A] outline-none transition focus:border-[#2E5D86]"
                  onChange={(event) => setSearchInput(event.target.value)}
                  placeholder="Rechercher un événement, un lieu ou un sujet"
                  type="search"
                  value={searchInput}
                />
              </label>

              <div className="flex flex-wrap gap-3 lg:justify-end">
                <button className="h-12 rounded-full border border-[#16324A] bg-[#16324A] px-5 text-sm font-semibold text-white transition hover:bg-[#214A6C]" type="submit">
                  Lancer la recherche
                </button>
                <AssistantInlinePromptLink
                  className="!h-12 !border-[#16324A] !bg-[#16324A] !px-5 !text-white !shadow-[0_16px_30px_rgba(22,50,74,0.16)] hover:!border-[#214A6C] hover:!bg-[#214A6C] hover:!text-white"
                  label="Préparer un parcours"
                  seed={{ kind: 'events', intent: 'discovery' }}
                />
                {hasActiveFilters ? (
                  <button className="h-12 rounded-full border border-[#16324A] bg-[#0f2437] px-5 text-sm font-semibold text-white transition hover:bg-[#16324A]" onClick={clearFilters} type="button">
                    Réinitialiser
                  </button>
                ) : null}
              </div>
            </form>
          </div>

          {isLoading && items.length === 0 ? (
            <PageState description="Nous préparons l’agenda et les prochains rendez-vous." title="Chargement des événements..." />
          ) : null}

          {error ? <PageState description={error} title="Impossible de charger les événements." tone="error" /> : null}

          {!isLoading && !error && items.length === 0 ? (
            <PageState description="Aucun événement ne correspond à cette recherche pour le moment." title="Agenda vide." />
          ) : null}

          {!error && items.length > 0 ? (
            <>
              <div className="grid gap-6">
                {items.map((item) => (
                  <EventListItem event={item} key={item.id} />
                ))}
              </div>

              <PaginationControls meta={meta} onPageChange={(page) => setParams((current) => ({ ...current, page }))} />
            </>
          ) : null}
        </div>
      </section>
    </main>
  )
}