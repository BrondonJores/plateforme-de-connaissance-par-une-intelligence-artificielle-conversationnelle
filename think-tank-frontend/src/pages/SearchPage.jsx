import { useEffect, useState } from 'react'
import { useSearchParams } from 'react-router-dom'
import EditorialPageHero from '@/components/ui/EditorialPageHero'
import PageState from '@/components/ui/PageState'
import AssistantInlinePromptLink from '@/features/assistant/components/AssistantInlinePromptLink'
import EventListItem from '@/features/events/components/EventListItem'
import ExpertCard from '@/features/experts/components/ExpertCard'
import PublicationListItem from '@/features/publications/components/PublicationListItem'
import useRemoteResource from '@/features/shared/useRemoteResource'
import { pageMedia } from '@/data/pageMedia'
import { searchEverything } from '@/features/search/searchService'
import { useDocumentTitle } from '@/hooks/useDocumentTitle'

function ResultSection(props) {
  return (
    <section className="overflow-hidden border-y border-[#dce6ee] bg-white">
      <div className="flex flex-wrap items-end justify-between gap-3 border-b border-[#dce6ee] px-4 py-5 sm:px-6 sm:py-6 lg:px-8">
        <div>
          <p className="text-[0.72rem] font-semibold uppercase tracking-[0.22em] text-[#31536F]">{props.eyebrow}</p>
          <h2 className="mt-3 font-serif text-[1.95rem] leading-[0.98] text-[#16324A] sm:text-[2.25rem]">{props.title}</h2>
        </div>
        <p className="text-sm font-semibold text-[#31536F]">{props.count} résultat(s)</p>
      </div>
      <div className={props.contentClassName || 'px-4 py-5 sm:px-6 sm:py-6 lg:px-8'}>{props.children}</div>
    </section>
  )
}

export default function SearchPage() {
  const [searchParams, setSearchParams] = useSearchParams()
  const query = searchParams.get('q') ?? ''
  const [inputValue, setInputValue] = useState(query)
  const { item: results, isLoading, error } = useRemoteResource(searchEverything, query)

  useDocumentTitle(query ? `Think Tank Afrique · Méditerranée - Recherche : ${query}` : 'Think Tank Afrique · Méditerranée - Recherche globale')

  useEffect(() => {
    setInputValue(query)
  }, [query])

  function handleSubmit(event) {
    event.preventDefault()
    const nextQuery = inputValue.trim()

    if (nextQuery === '') {
      setSearchParams({})
      return
    }

    setSearchParams({ q: nextQuery })
  }

  function clearQuery() {
    setInputValue('')
    setSearchParams({})
  }

  return (
    <main className="page-storyflow bg-white">
      <EditorialPageHero
        className="border-b-0"
        eyebrow="Recherche globale"
        title="Explorer l'ensemble du site depuis une seule entrée."
        description="Cette recherche agrège les publications, les experts et l'agenda pour offrir une navigation transversale à travers tout le corpus public du think tank."
        media={pageMedia.search.hero}
      />

      <section className="bg-white pb-14 pt-4 sm:pb-16 sm:pt-5 lg:pb-20">
        <div className="w-full space-y-6 px-2 sm:px-3 lg:px-4">
          <div className="overflow-hidden border-y border-[#dce6ee] bg-white">
            <form className="grid gap-4 px-4 py-5 sm:px-6 sm:py-5 lg:grid-cols-[minmax(0,1fr)_auto_auto_auto] lg:items-end lg:px-8" onSubmit={handleSubmit}>
              <label className="block space-y-2">
                <span className="text-[0.72rem] font-semibold uppercase tracking-[0.22em] text-[#31536F]">Mot-clé</span>
                <input
                  className="h-12 w-full rounded-full border border-[#c7d8e8] bg-white px-5 text-sm text-[#16324A] outline-none transition focus:border-[#2E5D86]"
                  onChange={(event) => setInputValue(event.target.value)}
                  placeholder="Énergie, Russie, Sarah Mansouri"
                  type="search"
                  value={inputValue}
                />
              </label>

              <div className="flex flex-wrap gap-3 lg:justify-end">
                <button className="h-12 rounded-full border border-[#16324A] bg-[#16324A] px-5 text-sm font-semibold text-white transition hover:bg-[#214A6C]" type="submit">
                  Rechercher
                </button>
                <AssistantInlinePromptLink
                  className="!h-12 !border-[#16324A] !bg-[#16324A] !px-5 !text-white !shadow-[0_16px_30px_rgba(22,50,74,0.16)] hover:!border-[#214A6C] hover:!bg-[#214A6C] hover:!text-white"
                  label="Préparer une recherche"
                  seed={{ kind: 'none', intent: 'search' }}
                />
                {query ? (
                  <button className="h-12 rounded-full border border-[#16324A] bg-[#0f2437] px-5 text-sm font-semibold text-white transition hover:bg-[#16324A]" onClick={clearQuery} type="button">
                    Réinitialiser
                  </button>
                ) : null}
              </div>
            </form>
          </div>

          {!query ? (
            <div className="overflow-hidden border-y border-[#dce6ee] bg-white px-4 py-8 sm:px-6 lg:px-8">
              <PageState
                description="Saisis un mot-clé pour explorer les publications, les experts et les événements depuis une seule page."
                title="Commence une recherche"
              />
            </div>
          ) : null}

          {query && isLoading && !results ? (
            <div className="overflow-hidden border-y border-[#dce6ee] bg-white px-4 py-8 sm:px-6 lg:px-8">
              <PageState description="Nous interrogeons le corpus public du site." title="Recherche en cours..." />
            </div>
          ) : null}

          {query && error ? (
            <div className="overflow-hidden border-y border-[#dce6ee] bg-white px-4 py-8 sm:px-6 lg:px-8">
              <PageState description={error} title="Impossible de lancer la recherche." tone="error" />
            </div>
          ) : null}

          {query && results && results.total === 0 ? (
            <div className="overflow-hidden border-y border-[#dce6ee] bg-white px-4 py-8 sm:px-6 lg:px-8">
              <PageState
                description="Essaie un autre mot-clé, une formulation plus large ou un nom complet pour retrouver des résultats pertinents."
                title="Aucun résultat trouvé"
              />
            </div>
          ) : null}

          {results && results.total > 0 ? (
            <>
              <div className="overflow-hidden border-y border-[#dce6ee] bg-white px-4 py-4 sm:px-6 sm:py-5 lg:px-8">
                <div className="flex flex-wrap items-center justify-between gap-3">
                  <div>
                    <p className="text-[0.72rem] font-semibold uppercase tracking-[0.22em] text-[#31536F]">Recherche active</p>
                    <p className="mt-2 text-[1.05rem] leading-7 text-[#4f6474]">
                      <span className="font-semibold text-[#16324A]">{results.total}</span> résultat(s) pour <span className="font-semibold text-[#16324A]">{results.query}</span>
                    </p>
                  </div>
                  <div className="flex flex-wrap gap-2 text-xs font-semibold uppercase tracking-[0.18em] text-[#31536F]">
                    <span className="rounded-full bg-[#eef5fb] px-3 py-2">Publications {results.publicationsTotal}</span>
                    <span className="rounded-full bg-[#eef5fb] px-3 py-2">Experts {results.expertsTotal}</span>
                    <span className="rounded-full bg-[#eef5fb] px-3 py-2">Événements {results.eventsTotal}</span>
                  </div>
                </div>
              </div>

              <ResultSection count={results.publicationsTotal} eyebrow="Publications" title="Les textes qui répondent à la requête.">
                <div className="grid gap-6">
                  {results.publications.length > 0 ? results.publications.map((publication) => (
                    <PublicationListItem className="rounded-none border-x-0 shadow-none" key={publication.id} publication={publication} />
                  )) : <PageState description="Aucune publication ne correspond à cette requête." title="Pas de publication correspondante" />}
                </div>
              </ResultSection>

              <ResultSection count={results.expertsTotal} eyebrow="Experts" title="Les profils les plus proches du sujet." contentClassName="grid gap-5 px-4 py-5 sm:grid-cols-2 sm:px-6 sm:py-6 xl:grid-cols-3 lg:px-8">
                {results.experts.length > 0 ? results.experts.map((expert) => (
                  <ExpertCard expert={expert} key={expert.id} />
                )) : <div className="sm:col-span-2 xl:col-span-3"><PageState description="Aucun profil expert ne correspond à cette requête." title="Pas de profil correspondant" /></div>}
              </ResultSection>

              <ResultSection count={results.eventsTotal} eyebrow="Événements" title="Les rendez-vous liés à cette recherche.">
                <div className="grid gap-6">
                  {results.events.length > 0 ? results.events.map((event) => (
                    <EventListItem event={event} key={event.id} />
                  )) : <PageState description="Aucun événement public ne correspond à cette requête." title="Pas d'événement correspondant" />}
                </div>
              </ResultSection>
            </>
          ) : null}
        </div>
      </section>
    </main>
  )
}
