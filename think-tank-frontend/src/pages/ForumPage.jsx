import { useEffect, useState } from 'react'
import { Link, useLocation, useNavigate } from 'react-router-dom'
import EditorialPageHero from '@/components/ui/EditorialPageHero'
import PaginationControls from '@/components/ui/PaginationControls'
import PageState from '@/components/ui/PageState'
import { useAuth } from '@/features/auth/useAuth'
import { createForumTopic, listForumTopics } from '@/features/forum/forumService'
import { listCategories } from '@/features/publications/publicationService'
import useRemoteCollection from '@/features/shared/useRemoteCollection'
import { useDocumentTitle } from '@/hooks/useDocumentTitle'
import { formatDisplayDate } from '@/lib/formatters'

function TopicMetaPill({ children, tone = 'light' }) {
  const classes = tone === 'dark'
    ? 'rounded-full border border-white/14 bg-white/10 px-3 py-1 text-[0.68rem] font-semibold uppercase tracking-[0.2em] text-white/76'
    : 'rounded-full border border-[#c8d8e6] bg-[#f7fbfe] px-3 py-1 text-[0.68rem] font-semibold uppercase tracking-[0.2em] text-[#31536F]'

  return <span className={classes}>{children}</span>
}

function ForumTopicCard({ topic }) {
  return (
    <article className="flex h-full flex-col justify-between rounded-[1.6rem] border border-[#dce6ee] bg-white p-6 shadow-[0_18px_40px_rgba(15,36,55,0.06)] sm:p-7">
      <div>
        <div className="flex flex-wrap items-center gap-2">
          <TopicMetaPill>{topic.categoryName}</TopicMetaPill>
          {topic.isPinned ? <TopicMetaPill>Épinglé</TopicMetaPill> : null}
        </div>

        <h2 className="mt-5 max-w-[20ch] font-serif text-[1.9rem] leading-[0.98] text-[#16324A] sm:text-[2.15rem]">
          <Link className="transition hover:text-[#2E5D86]" to={'/forum/' + topic.id}>{topic.title}</Link>
        </h2>

        <p className="mt-4 text-[0.98rem] leading-8 text-[#4f6474]">{topic.excerpt}</p>

        <dl className="mt-6 grid gap-3 sm:grid-cols-2">
          <div className="rounded-[1.2rem] bg-[#f7fafc] px-4 py-3">
            <dt className="text-[0.68rem] font-semibold uppercase tracking-[0.2em] text-[#2E5D86]">Auteur</dt>
            <dd className="mt-2 text-sm font-semibold leading-6 text-[#16324A]">{topic.creatorName}</dd>
          </div>
          <div className="rounded-[1.2rem] bg-[#f7fafc] px-4 py-3">
            <dt className="text-[0.68rem] font-semibold uppercase tracking-[0.2em] text-[#2E5D86]">Activité</dt>
            <dd className="mt-2 text-sm font-semibold leading-6 text-[#16324A]">{topic.repliesCount} réponses · {topic.viewsCount} vues</dd>
          </div>
        </dl>
      </div>

      <div className="mt-7 flex items-center justify-between gap-4 border-t border-[#dce6ee] pt-6">
        <div>
          <p className="text-[0.68rem] font-semibold uppercase tracking-[0.2em] text-[#2E5D86]">Dernier mouvement</p>
          <p className="mt-2 text-sm text-[#4f6474]">{formatDisplayDate(topic.updatedAt)}</p>
        </div>
        <Link className="inline-flex items-center rounded-full border border-[#16324A] bg-[#16324A] px-4 py-2 text-sm font-semibold text-white transition hover:bg-[#214A6C]" to={'/forum/' + topic.id}>Lire le fil</Link>
      </div>
    </article>
  )
}

export default function ForumPage() {
  const auth = useAuth()
  const location = useLocation()
  const navigate = useNavigate()
  const [searchInput, setSearchInput] = useState('')
  const [params, setParams] = useState({ page: 1, perPage: 8, search: '', category: '' })
  const [categories, setCategories] = useState([])
  const [categoriesError, setCategoriesError] = useState('')
  const [topicForm, setTopicForm] = useState({ title: '', description: '', categoryId: '' })
  const [topicError, setTopicError] = useState('')
  const [topicSuccess, setTopicSuccess] = useState('')
  const [isCreatingTopic, setIsCreatingTopic] = useState(false)
  const { items, meta, isLoading, error } = useRemoteCollection(listForumTopics, params)

  useDocumentTitle('Think Tank Afrique · Méditerranée - Forum')

  const leadTopic = items[0] ?? null
  const remainingTopics = items.slice(1)
  const hasActiveFilters = Boolean(params.search || params.category)

  useEffect(() => {
    let isCancelled = false
    const controller = new AbortController()

    listCategories(controller.signal)
      .then((result) => {
        if (isCancelled) {
          return
        }

        setCategories(result)
        setCategoriesError('')
      })
      .catch((requestError) => {
        if (isCancelled || requestError.name === 'AbortError') {
          return
        }

        setCategoriesError(requestError.message ?? 'Impossible de charger les catégories.')
      })

    return () => {
      isCancelled = true
      controller.abort()
    }
  }, [])

  function handleSubmit(event) {
    event.preventDefault()
    setParams((current) => ({ ...current, page: 1, search: searchInput.trim() }))
  }

  function clearFilters() {
    setSearchInput('')
    setParams((current) => ({ ...current, page: 1, search: '', category: '' }))
  }

  async function handleCreateTopic(event) {
    event.preventDefault()

    if (!auth.isAuthenticated || isCreatingTopic) {
      return
    }

    setTopicError('')
    setTopicSuccess('')
    setIsCreatingTopic(true)

    try {
      const createdTopic = await createForumTopic(topicForm)
      setTopicSuccess('Sujet publié. Redirection vers le fil...')
      setTopicForm({ title: '', description: '', categoryId: '' })
      navigate('/forum/' + createdTopic.id)
    } catch (requestError) {
      setTopicError(requestError.message ?? 'Impossible de publier ce sujet pour le moment.')
    } finally {
      setIsCreatingTopic(false)
    }
  }

  return (
    <main className="page-storyflow bg-white">
      <EditorialPageHero
        className="border-b-0"
        eyebrow="Forum"
        title="Questions ouvertes, fils publics et conversations qui prolongent la recherche."
        description="Le forum public rassemble des sujets lisibles, des points de vue situés et des réponses qui aident à suivre les débats sans perdre le fil."
        actions={[
          { label: 'Voir les publications', to: '/reports', variant: 'secondary' },
          { label: 'Consulter les sondages', to: '/polls', variant: 'ghost' },
        ]}
        media={{
          type: 'image',
          src: '/images/think-tank/conference-hall.jpg',
          alt: 'Salle de conférence et échanges publics',
          caption: 'Le forum doit servir à rendre les conversations plus lisibles, pas plus bruyantes.',
        }}
      />

      <section className="bg-white pb-14 pt-4 sm:pb-16 sm:pt-5 lg:pb-20">
        <div className="w-full space-y-6 px-2 sm:px-3 lg:px-4">
          <div className="overflow-hidden border-y border-[#dce6ee] bg-white">
            <form className="grid gap-4 px-4 py-5 sm:px-6 sm:py-5 lg:grid-cols-[minmax(0,1fr)_minmax(220px,0.48fr)_auto_auto] lg:items-end lg:px-8" onSubmit={handleSubmit}>
              <label className="block space-y-2">
                <span className="text-[0.72rem] font-semibold uppercase tracking-[0.22em] text-[#31536F]">Mot-clé</span>
                <input
                  className="h-12 w-full rounded-full border border-[#c7d8e8] bg-white px-5 text-sm text-[#16324A] outline-none transition focus:border-[#2E5D86]"
                  onChange={(event) => setSearchInput(event.target.value)}
                  placeholder="Titre du sujet ou angle de discussion"
                  type="search"
                  value={searchInput}
                />
              </label>

              <label className="block space-y-2">
                <span className="text-[0.72rem] font-semibold uppercase tracking-[0.22em] text-[#31536F]">Catégorie</span>
                <select
                  className="h-12 w-full rounded-full border border-[#c7d8e8] bg-white px-5 text-sm text-[#16324A] outline-none transition focus:border-[#2E5D86]"
                  onChange={(event) => setParams((current) => ({ ...current, page: 1, category: event.target.value }))}
                  value={params.category}
                >
                  <option value="">Toutes les catégories</option>
                  {categories.map((category) => (
                    <option key={category.id} value={category.id}>{category.name}</option>
                  ))}
                </select>
              </label>

              <div className="flex flex-wrap gap-3 lg:justify-end">
                <button className="h-12 rounded-full border border-[#16324A] bg-[#16324A] px-5 text-sm font-semibold text-white transition hover:bg-[#214A6C]" type="submit">Lancer la recherche</button>
                {hasActiveFilters ? <button className="h-12 rounded-full border border-[#16324A] bg-[#0f2437] px-5 text-sm font-semibold text-white transition hover:bg-[#16324A]" onClick={clearFilters} type="button">Réinitialiser</button> : null}
              </div>
            </form>
          </div>

          <div className="grid gap-6 xl:grid-cols-[minmax(0,1.1fr)_minmax(340px,0.9fr)]">
            <div className="rounded-[1.8rem] border border-[#dce6ee] bg-[#f7fafc] p-6 sm:p-7">
              <p className="text-[0.72rem] font-semibold uppercase tracking-[0.24em] text-[#31536F]">Participer</p>
              <h2 className="mt-4 font-serif text-[1.85rem] leading-[0.98] text-[#16324A] sm:text-[2.2rem]">Ouvrir un nouveau sujet public.</h2>
              <p className="mt-4 max-w-[48rem] text-sm leading-7 text-[#4f6474]">Le forum n’a de valeur que s’il permet aussi de lancer un fil. Titre clair, angle précis, puis description suffisamment utile pour amorcer la discussion.</p>

              {auth.isAuthenticated ? (
                <form className="mt-6 space-y-4" onSubmit={handleCreateTopic}>
                  <div>
                    <label className="text-sm font-semibold text-[#16324A]" htmlFor="forum-topic-title">Titre du sujet</label>
                    <input
                      className="mt-2 h-12 w-full rounded-[1rem] border border-[#c7d8e8] px-4 text-sm text-[#16324A]"
                      id="forum-topic-title"
                      onChange={(event) => setTopicForm((current) => ({ ...current, title: event.target.value }))}
                      placeholder="Exemple : Quel cadre pour une diplomatie économique régionale ?"
                      value={topicForm.title}
                    />
                  </div>

                  <div>
                    <label className="text-sm font-semibold text-[#16324A]" htmlFor="forum-topic-category">Catégorie</label>
                    <select
                      className="mt-2 h-12 w-full rounded-[1rem] border border-[#c7d8e8] bg-white px-4 text-sm text-[#16324A]"
                      id="forum-topic-category"
                      onChange={(event) => setTopicForm((current) => ({ ...current, categoryId: event.target.value }))}
                      value={topicForm.categoryId}
                    >
                      <option value="">Catégorie facultative</option>
                      {categories.map((category) => (
                        <option key={category.id} value={category.id}>{category.name}</option>
                      ))}
                    </select>
                  </div>

                  <div>
                    <label className="text-sm font-semibold text-[#16324A]" htmlFor="forum-topic-description">Description</label>
                    <textarea
                      className="mt-2 min-h-[10rem] w-full rounded-[1rem] border border-[#c7d8e8] px-4 py-3 text-sm text-[#16324A]"
                      id="forum-topic-description"
                      onChange={(event) => setTopicForm((current) => ({ ...current, description: event.target.value }))}
                      placeholder="Présente le contexte et la question que tu souhaites ouvrir à la discussion."
                      value={topicForm.description}
                    />
                  </div>

                  {topicError ? <p className="rounded-[1rem] border border-[#efc9c9] bg-[#fff8f8] px-4 py-3 text-sm text-[#8b4040]">{topicError}</p> : null}
                  {topicSuccess ? <p className="rounded-[1rem] border border-[#c8daeb] bg-white px-4 py-3 text-sm text-[#31536F]">{topicSuccess}</p> : null}

                  <div className="flex flex-wrap gap-3">
                    <button className="inline-flex h-12 items-center justify-center rounded-full border border-[#16324A] bg-[#16324A] px-6 text-sm font-semibold text-white transition hover:bg-[#214A6C] disabled:opacity-60" disabled={isCreatingTopic || !topicForm.title.trim()} type="submit">
                      {isCreatingTopic ? 'Publication...' : 'Publier le sujet'}
                    </button>
                  </div>
                </form>
              ) : (
                <div className="mt-6 flex flex-col gap-4 lg:flex-row lg:items-end lg:justify-between">
                  <div className="max-w-[36rem]">
                    <h3 className="text-lg font-semibold leading-7 text-[#16324A]">Connectez-vous pour lancer un sujet.</h3>
                    <p className="mt-2 text-sm leading-7 text-[#4f6474]">Une fois connecté, vous pouvez ouvrir une discussion, poser une question et inviter les autres membres à y répondre.</p>
                  </div>
                  <div className="flex w-full max-w-[28rem] flex-col gap-3 sm:flex-row">
                    <Link className="inline-flex h-12 items-center justify-center rounded-full border border-[#16324A] bg-[#16324A] px-5 text-sm font-semibold text-white" state={{ from: location.pathname }} to="/login">
                      Se connecter
                    </Link>
                    <Link className="inline-flex h-12 items-center justify-center rounded-full border border-[#c7d8e8] px-5 text-sm font-semibold text-[#16324A]" state={{ from: location.pathname }} to="/register">
                      Créer un compte
                    </Link>
                  </div>
                </div>
              )}
            </div>

            <div className="rounded-[1.8rem] border border-[#dce6ee] bg-white p-6 shadow-[0_18px_40px_rgba(15,36,55,0.05)] sm:p-7">
              <p className="text-[0.72rem] font-semibold uppercase tracking-[0.24em] text-[#31536F]">À quoi sert cet espace</p>
              <div className="mt-5 space-y-3 text-sm leading-7 text-[#4f6474]">
                <p>Retrouver rapidement un sujet grâce aux mots-clés ou aux catégories.</p>
                <p>Ouvrir une nouvelle discussion quand vous souhaitez lancer un débat.</p>
                <p>Voir d’un coup d’œil qui a écrit, combien de réponses ont été publiées et où la conversation en est.</p>
                <p>Passer facilement du forum aux publications ou aux sondages quand un sujet appelle des sources ou des avis.</p>
              </div>
              {categoriesError ? <p className="mt-4 rounded-[1rem] border border-[#efc9c9] bg-[#fff8f8] px-4 py-3 text-sm text-[#8b4040]">{categoriesError}</p> : null}
            </div>
          </div>

          {isLoading && items.length === 0 ? <PageState description="Nous préparons les sujets publics et les derniers échanges visibles." title="Chargement du forum..." /> : null}
          {error ? <PageState description={error} title="Impossible de charger le forum." tone="error" /> : null}
          {!isLoading && !error && items.length === 0 ? <PageState description="Aucun sujet public ne correspond à cette recherche pour le moment." title="Forum vide." /> : null}

          {!error && items.length > 0 ? (
            <>
              {leadTopic ? (
                <article className="overflow-hidden border-y border-[#dce6ee] bg-[#16324A] text-white">
                  <div className="grid gap-8 px-4 py-7 sm:px-6 sm:py-8 lg:grid-cols-[minmax(0,1.15fr)_minmax(320px,0.85fr)] lg:px-8 lg:py-9">
                    <div>
                      <div className="flex flex-wrap items-center gap-2">
                        <TopicMetaPill tone="dark">{leadTopic.categoryName}</TopicMetaPill>
                        {leadTopic.isPinned ? <TopicMetaPill tone="dark">Épinglé</TopicMetaPill> : null}
                        <TopicMetaPill tone="dark">{leadTopic.repliesCount} réponses</TopicMetaPill>
                      </div>

                      <h1 className="mt-5 max-w-[16ch] font-serif text-[2.35rem] leading-[0.94] text-white sm:text-[3rem]">{leadTopic.title}</h1>
                      <p className="mt-5 max-w-[52rem] text-[1rem] leading-8 text-white/82">{leadTopic.excerpt}</p>
                      <p className="mt-4 max-w-[50rem] text-sm leading-7 text-white/68">Le forum fait émerger des sujets, met les auteurs en contexte et rend visibles les réponses les plus utiles avant de basculer dans le fil complet.</p>

                      <dl className="mt-7 grid gap-3 sm:grid-cols-3">
                        <div className="rounded-[1.3rem] border border-white/10 bg-white/8 px-4 py-4">
                          <dt className="text-[0.68rem] font-semibold uppercase tracking-[0.2em] text-white/60">Auteur</dt>
                          <dd className="mt-2 text-sm font-semibold leading-6 text-white">{leadTopic.creatorName}</dd>
                        </div>
                        <div className="rounded-[1.3rem] border border-white/10 bg-white/8 px-4 py-4">
                          <dt className="text-[0.68rem] font-semibold uppercase tracking-[0.2em] text-white/60">Ouvert le</dt>
                          <dd className="mt-2 text-sm font-semibold leading-6 text-white">{formatDisplayDate(leadTopic.createdAt)}</dd>
                        </div>
                        <div className="rounded-[1.3rem] border border-white/10 bg-white/8 px-4 py-4">
                          <dt className="text-[0.68rem] font-semibold uppercase tracking-[0.2em] text-white/60">Visibilité</dt>
                          <dd className="mt-2 text-sm font-semibold leading-6 text-white">{leadTopic.viewsCount} vues</dd>
                        </div>
                      </dl>
                    </div>

                    <div className="rounded-[1.6rem] border border-white/10 bg-white/8 px-5 py-5 sm:px-6 sm:py-6">
                      <p className="text-[0.72rem] font-semibold uppercase tracking-[0.22em] text-white/62">Dernière réponse visible</p>
                      {leadTopic.lastReply ? (
                        <>
                          <p className="mt-4 text-[0.96rem] leading-7 text-white/84">{leadTopic.lastReply.excerpt}</p>
                          <div className="mt-5 border-t border-white/10 pt-4 text-sm text-white/72">
                            <p>{leadTopic.lastReply.authorName}</p>
                            <p className="mt-1">{formatDisplayDate(leadTopic.lastReply.createdAt)}</p>
                          </div>
                        </>
                      ) : <p className="mt-4 text-sm text-white/72">Aucune réponse visible pour le moment.</p>}
                      <Link className="mt-6 inline-flex items-center rounded-full border border-white/16 bg-white/10 px-4 py-2 text-sm font-semibold text-white transition hover:bg-white/16" to={'/forum/' + leadTopic.id}>Lire le fil complet</Link>
                    </div>
                  </div>
                </article>
              ) : null}

              {remainingTopics.length ? <div className="grid gap-5 xl:grid-cols-2">{remainingTopics.map((topic) => <ForumTopicCard key={topic.id} topic={topic} />)}</div> : null}
              <PaginationControls meta={meta} onPageChange={(page) => setParams((current) => ({ ...current, page }))} />
            </>
          ) : null}
        </div>
      </section>
    </main>
  )
}
