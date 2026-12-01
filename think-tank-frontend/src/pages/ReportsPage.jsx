import { useState } from 'react'
import { Link } from 'react-router-dom'
import EditorialPageHero from '@/components/ui/EditorialPageHero'
import PaginationControls from '@/components/ui/PaginationControls'
import ContentMeta from '@/components/ui/ContentMeta'
import PageState from '@/components/ui/PageState'
import AssistantInlinePromptLink from '@/features/assistant/components/AssistantInlinePromptLink'
import PublicationListItem from '@/features/publications/components/PublicationListItem'
import usePublicationTaxonomies from '@/features/publications/hooks/usePublicationTaxonomies'
import { listPublications } from '@/features/publications/publicationService'
import useRemoteCollection from '@/features/shared/useRemoteCollection'
import { pageMedia, pickMedia } from '@/data/pageMedia'
import { useDocumentTitle } from '@/hooks/useDocumentTitle'
import { formatDisplayDate } from '@/lib/formatters'

const formatOptions = [
  { label: 'Tous les formats', value: '' },
  { label: 'Articles', value: 'article' },
  { label: 'Rapports PDF', value: 'report' },
]

export default function ReportsPage() {
  const [searchInput, setSearchInput] = useState('')
  const [params, setParams] = useState({
    page: 1,
    perPage: 8,
    search: '',
    category: '',
    tag: '',
    format: '',
  })
  const { items, meta, isLoading, error } = useRemoteCollection(listPublications, params)
  const { categories, error: taxonomyError } = usePublicationTaxonomies()

  useDocumentTitle('Think Tank Afrique · Méditerranée - Publications')

  const featurePublication = items[0] ?? null
  const remainingPublications = items.slice(featurePublication ? 1 : 0)
  const hasActiveFilters = Boolean(params.search || params.category || params.format || params.tag)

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
    setParams((current) => ({ ...current, page: 1, search: '', category: '', tag: '', format: '' }))
  }

  return (
    <main className="page-storyflow bg-white">
      <EditorialPageHero
        className="border-b-0"
        eyebrow="Publications"
        title="Analyses, notes et rapports pour éclairer les débats publics."
        description="Retrouvez les notes, rapports et commentaires les plus récents, avec des entrées par thème, format et mots-clés pour accompagner la veille, la lecture lente et la décision."
        actions={[
          { label: 'Voir les experts', to: '/experts', variant: 'secondary' },
          { label: 'Consulter l’agenda', to: '/events', variant: 'ghost' },
        ]}
        media={{
          type: pageMedia.reports.hero.type,
          src: pageMedia.reports.hero.src,
          poster: pageMedia.reports.hero.poster,
          alt: pageMedia.reports.hero.alt,
          caption: pageMedia.reports.hero.caption,
        }}
      />

      <section className="bg-white pb-14 pt-4 sm:pb-16 sm:pt-5 lg:pb-20">
        <div className="w-full space-y-6 px-2 sm:px-3 lg:px-4">
          <div className="overflow-hidden border-y border-[#dce6ee] bg-white">

            <form className="grid gap-4 px-4 py-5 sm:px-6 sm:py-5 lg:px-8 lg:grid-cols-[minmax(0,1fr)_220px_220px_auto_auto] lg:items-end" onSubmit={handleSubmit}>
              <label className="block space-y-2">
                <span className="text-[0.72rem] font-semibold uppercase tracking-[0.22em] text-[#31536F]">{'Mot-clé'}</span>
                <input
                  className="h-12 w-full rounded-full border border-[#c7d8e8] bg-white px-5 text-sm text-[#16324A] outline-none transition focus:border-[#2E5D86]"
                  onChange={(event) => setSearchInput(event.target.value)}
                  placeholder="Thème, pays ou auteur"
                  type="search"
                  value={searchInput}
                />
              </label>

              <label className="block space-y-2">
                <span className="text-[0.72rem] font-semibold uppercase tracking-[0.22em] text-[#31536F]">{'Catégorie'}</span>
                <select
                  className="h-11 w-full rounded-[1rem] border border-[#9fb9cf] bg-white px-4 text-sm text-[#16324A] outline-none transition focus:border-[#2E5D86]"
                  onChange={(event) => updateFilters({ category: event.target.value })}
                  value={params.category}
                >
                  <option value="">{'Toutes les catégories'}</option>
                  {categories.map((category) => (
                    <option key={category.id} value={category.id}>{category.name}</option>
                  ))}
                </select>
              </label>

              <label className="block space-y-2">
                <span className="text-[0.72rem] font-semibold uppercase tracking-[0.22em] text-[#31536F]">{'Format'}</span>
                <select
                  className="h-11 w-full rounded-[1rem] border border-[#9fb9cf] bg-white px-4 text-sm text-[#16324A] outline-none transition focus:border-[#2E5D86]"
                  onChange={(event) => updateFilters({ format: event.target.value })}
                  value={params.format}
                >
                  {formatOptions.map((option) => (
                    <option key={option.value || 'all'} value={option.value}>{option.label}</option>
                  ))}
                </select>
              </label>

              <div className="flex flex-wrap gap-3 lg:justify-end">
                <button className="h-12 rounded-full border border-[#16324A] bg-[#16324A] px-5 text-sm font-semibold text-white transition hover:bg-[#214A6C]" type="submit">Lancer la recherche</button>
                <AssistantInlinePromptLink className="!h-12 !border-[#16324A] !bg-[#16324A] !px-5 !text-white !shadow-[0_16px_30px_rgba(22,50,74,0.16)] hover:!border-[#214A6C] hover:!bg-[#214A6C] hover:!text-white" label={"Construire une sélection"} seed={{ kind: 'publications', intent: 'discovery' }} />
                {hasActiveFilters ? <button className="h-12 rounded-full border border-[#16324A] bg-[#0f2437] px-5 text-sm font-semibold text-white transition hover:bg-[#16324A]" onClick={clearFilters} type="button">{"Réinitialiser"}</button> : null}
              </div>
            </form>

            {taxonomyError ? <div className="border-t border-[#dce6ee] px-6 py-4 text-sm text-[#8b4040] sm:px-8">Les filtres taxonomiques n’ont pas pu être chargés.</div> : null}
          </div>

          {isLoading && items.length === 0 ? (
            <PageState
              description="Nous préparons les dernières publications pour la consultation."
              title="Chargement des publications..."
            />
          ) : null}

          {error ? <PageState description={error} title="Impossible de charger les publications." tone="error" /> : null}

          {!isLoading && !error && items.length === 0 ? (
            <PageState
              description="Essaie avec un autre mot-clé ou ajuste les filtres pour relancer la recherche."
              title="Aucune publication ne correspond à cette sélection."
            />
          ) : null}

          {!error && items.length > 0 ? (
            <>
              {featurePublication ? (
                <article className="group relative min-h-[34rem] overflow-hidden border-y border-[#dce6ee] bg-[#10263a]">
                  <img alt={featurePublication.title} className="absolute inset-0 h-full w-full object-cover" src={featurePublication.imageUrl || pickMedia(pageMedia.reports.list, featurePublication.slug ?? featurePublication.id)} />
                  <div className="absolute inset-0 bg-[linear-gradient(180deg,rgba(9,19,31,0.14)_0%,rgba(9,19,31,0.92)_100%)]" />
                  <div className="relative flex h-full flex-col justify-end px-4 py-7 text-white sm:px-6 sm:py-9 lg:px-8">
                    <ContentMeta date={formatDisplayDate(featurePublication.publishedAt)} format={featurePublication.formatLabel} tone="inverse" type={featurePublication.category} />
                    <h2 className="mt-5 max-w-[18ch] font-serif text-[2.15rem] leading-[0.95] text-white sm:text-[2.85rem]">
                      <Link className="transition hover:text-white/84" to={'/reports/' + featurePublication.slug}>
                        {featurePublication.title}
                      </Link>
                    </h2>
                    <p className="mt-5 max-w-[48rem] text-[1rem] leading-8 text-white/84">{featurePublication.summary}</p>
                    <div className="mt-7 flex flex-wrap items-center gap-3">
                      <AssistantInlinePromptLink label={'Interroger cette publication'} seed={{ kind: 'publication', resourceId: featurePublication.id, intent: 'brief' }} />
                      <Link className="inline-flex items-center rounded-full border border-white/18 bg-white/10 px-4 py-2 text-sm font-semibold text-white transition hover:bg-white/16" to={'/reports/' + featurePublication.slug}>
                        Lire la publication
                      </Link>
                    </div>
                  </div>
                </article>
              ) : null}

              <div className="grid gap-6">
                {remainingPublications.map((publication) => (
                  <PublicationListItem className="rounded-none border-x-0 shadow-none" key={publication.id} publication={publication} />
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
