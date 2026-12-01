import { useState } from 'react'
import { Link } from 'react-router-dom'
import EditorialPageHero from '@/components/ui/EditorialPageHero'
import PaginationControls from '@/components/ui/PaginationControls'
import PageState from '@/components/ui/PageState'
import AssistantInlinePromptLink from '@/features/assistant/components/AssistantInlinePromptLink'
import ExpertCard from '@/features/experts/components/ExpertCard'
import { listExperts } from '@/features/experts/expertService'
import useRemoteCollection from '@/features/shared/useRemoteCollection'
import { pageMedia, pickMedia } from '@/data/pageMedia'
import { useDocumentTitle } from '@/hooks/useDocumentTitle'

export default function ExpertsPage() {
  const [searchInput, setSearchInput] = useState('')
  const [params, setParams] = useState({ page: 1, perPage: 12, search: '' })
  const { items, meta, isLoading, error } = useRemoteCollection(listExperts, params)

  useDocumentTitle('Think Tank Afrique · Méditerranée - Experts')

  const leadExpert = items[0] ?? null
  const remainingExperts = items.slice(leadExpert ? 1 : 0)
  const hasActiveFilters = Boolean(params.search)

  function handleSubmit(event) {
    event.preventDefault()
    setParams((current) => ({
      ...current,
      page: 1,
      search: searchInput.trim(),
    }))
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
        eyebrow={'Experts'}
        title={'Chercheurs, analystes et voix associées de l’institut.'}
        description={'L’annuaire rassemble les domaines de recherche, les repères biographiques et les profils qui prolongent nos publications, nos débats et nos prises de parole publiques.'}
        actions={[{ label: 'Voir les publications', to: '/reports', variant: 'secondary' }]}
        media={{
          type: pageMedia.experts.hero.type,
          src: pageMedia.experts.hero.src,
          poster: pageMedia.experts.hero.poster,
          alt: pageMedia.experts.hero.alt,
          caption: pageMedia.experts.hero.caption,
        }}
      />

      <section className="bg-white pb-14 pt-4 sm:pb-16 sm:pt-5 lg:pb-20">
        <div className="w-full space-y-6 px-2 sm:px-3 lg:px-4">
          <div className="overflow-hidden border-y border-[#dce6ee] bg-white">
            <form className="grid gap-4 px-4 py-5 sm:px-6 sm:py-5 lg:px-8 lg:grid-cols-[minmax(0,1fr)_auto_auto_auto] lg:items-end" onSubmit={handleSubmit}>
              <label className="block space-y-2">
                <span className="text-[0.72rem] font-semibold uppercase tracking-[0.22em] text-[#31536F]">{'Nom ou spécialisation'}</span>
                <input
                  className="h-12 w-full rounded-full border border-[#c7d8e8] bg-white px-5 text-sm text-[#16324A] outline-none transition focus:border-[#2E5D86]"
                  onChange={(event) => setSearchInput(event.target.value)}
                  placeholder={'Rechercher un expert ou une spécialisation'}
                  type="search"
                  value={searchInput}
                />
              </label>

              <div className="flex flex-wrap gap-3 lg:justify-end">
                <button className="h-12 rounded-full border border-[#16324A] bg-[#16324A] px-5 text-sm font-semibold text-white transition hover:bg-[#214A6C]" type="submit">
                  {'Lancer la recherche'}
                </button>
                <AssistantInlinePromptLink
                  className="!h-12 !border-[#16324A] !bg-[#16324A] !px-5 !text-white !shadow-[0_16px_30px_rgba(22,50,74,0.16)] hover:!border-[#214A6C] hover:!bg-[#214A6C] hover:!text-white"
                  label={'Explorer les expertises'}
                  seed={{ kind: 'experts', intent: 'discovery' }}
                />
                {hasActiveFilters ? (
                  <button className="h-12 rounded-full border border-[#16324A] bg-[#0f2437] px-5 text-sm font-semibold text-white transition hover:bg-[#16324A]" onClick={clearFilters} type="button">
                    {'Réinitialiser'}
                  </button>
                ) : null}
              </div>
            </form>
          </div>

          {isLoading && items.length === 0 ? (
            <PageState description={'Nous préparons les profils et les domaines de travail.'} title={'Chargement des experts...'} />
          ) : null}

          {error ? <PageState description={error} title={'Impossible de charger les experts.'} tone="error" /> : null}

          {!isLoading && !error && items.length === 0 ? (
            <PageState
              description={'Essaie un autre mot-clé pour retrouver l’ensemble des profils publics disponibles.'}
              title={'Aucun expert ne correspond à cette recherche.'}
            />
          ) : null}

          {!error && items.length > 0 ? (
            <>
              {leadExpert ? (
                <article className="group relative min-h-[34rem] overflow-hidden border-y border-[#dce6ee] bg-[#10263a]">
                  <img
                    alt={leadExpert.fullName}
                    className="absolute inset-0 h-full w-full object-cover"
                    src={leadExpert.avatarUrl || pickMedia(pageMedia.experts.list, leadExpert.id)}
                  />
                  <div className="absolute inset-0 bg-[linear-gradient(180deg,rgba(11,24,38,0.18)_0%,rgba(11,24,38,0.9)_100%)]" />
                  <div className="relative flex h-full flex-col justify-end px-4 py-7 text-white sm:px-6 sm:py-9 lg:px-8">
                    <p className="text-[0.72rem] font-semibold uppercase tracking-[0.24em] text-white/68">{'Expert en ouverture'}</p>
                    <h2 className="mt-5 max-w-[16ch] font-serif text-[2.15rem] leading-[0.95] text-white sm:text-[2.85rem]">
                      <Link className="transition hover:text-white/84" to={'/experts/' + leadExpert.id}>
                        {leadExpert.fullName}
                      </Link>
                    </h2>
                    <p className="mt-4 text-[0.8rem] font-semibold uppercase tracking-[0.22em] text-white/68">{leadExpert.specialization}</p>
                    <p className="mt-5 max-w-[52rem] text-[1rem] leading-8 text-white/84">{leadExpert.bio}</p>
                    <div className="mt-7 flex flex-wrap items-center gap-3">
                      <AssistantInlinePromptLink label={'Interroger cet expert'} seed={{ kind: 'expert', resourceId: leadExpert.id, intent: 'brief' }} />
                      <Link className="inline-flex items-center rounded-full border border-white/18 bg-white/10 px-4 py-2 text-sm font-semibold text-white transition hover:bg-white/16" to={'/experts/' + leadExpert.id}>
                        {'Voir le profil'}
                      </Link>
                    </div>
                  </div>
                </article>
              ) : null}

              {remainingExperts.length ? (
                <div className="grid gap-5 md:grid-cols-2 xl:grid-cols-3">
                  {remainingExperts.map((expert) => (
                    <ExpertCard expert={expert} key={expert.id} />
                  ))}
                </div>
              ) : null}

              <PaginationControls meta={meta} onPageChange={(page) => setParams((current) => ({ ...current, page }))} />
            </>
          ) : null}
        </div>
      </section>
    </main>
  )
}
