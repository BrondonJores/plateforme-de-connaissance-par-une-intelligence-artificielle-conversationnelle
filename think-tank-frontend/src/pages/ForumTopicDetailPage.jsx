import { useEffect, useState } from 'react'
import { Link, useLocation, useNavigate, useParams } from 'react-router-dom'
import DetailStorySection from '@/components/ui/DetailStorySection'
import EditorialPageHero from '@/components/ui/EditorialPageHero'
import PageState from '@/components/ui/PageState'
import SidebarPanel from '@/components/ui/SidebarPanel'
import { useAuth } from '@/features/auth/useAuth'
import {
  createForumReply,
  deleteForumReply,
  deleteForumTopic,
  getForumTopic,
  toggleForumTopicPin,
  updateForumReply,
  updateForumTopic,
} from '@/features/forum/forumService'
import { listCategories } from '@/features/publications/publicationService'
import useRemoteResource from '@/features/shared/useRemoteResource'
import { useDocumentTitle } from '@/hooks/useDocumentTitle'
import { formatDisplayDate } from '@/lib/formatters'

function ReplyCard({
  reply,
  editingReplyId,
  editedReplyContent,
  setEditedReplyContent,
  setEditingReplyId,
  onDeleteReply,
  onSaveReply,
  isMutatingReply,
}) {
  const isEditing = editingReplyId === reply.id

  return (
    <article className="rounded-[1.4rem] border border-[#dce6ee] bg-white px-5 py-5 shadow-[0_16px_34px_rgba(15,36,55,0.05)] sm:px-6 sm:py-6">
      <div className="flex flex-wrap items-center justify-between gap-3 border-b border-[#dce6ee] pb-4">
        <div>
          <p className="text-[0.72rem] font-semibold uppercase tracking-[0.22em] text-[#2E5D86]">Réponse</p>
          <p className="mt-2 text-sm font-semibold text-[#16324A]">{reply.authorName}</p>
        </div>
        <div className="flex flex-wrap items-center gap-3">
          <p className="text-sm text-[#5f6b76]">{formatDisplayDate(reply.createdAt)}</p>
          {reply.canUpdate || reply.canDelete ? (
            <div className="flex flex-wrap gap-3 text-sm">
              {reply.canUpdate ? (
                <button
                  className="font-semibold text-[#16324A] underline underline-offset-4"
                  onClick={() => {
                    setEditingReplyId(isEditing ? null : reply.id)
                    setEditedReplyContent(reply.content)
                  }}
                  type="button"
                >
                  {isEditing ? 'Annuler' : 'Modifier'}
                </button>
              ) : null}
              {reply.canDelete ? (
                <button
                  className="font-semibold text-[#8b4040] underline underline-offset-4"
                  onClick={() => onDeleteReply(reply)}
                  type="button"
                >
                  Supprimer
                </button>
              ) : null}
            </div>
          ) : null}
        </div>
      </div>

      {isEditing ? (
        <form className="mt-5 space-y-3" onSubmit={(event) => onSaveReply(event, reply)}>
          <textarea
            className="min-h-[7rem] w-full rounded-[1rem] border border-[#c7d8e8] px-4 py-3 text-sm text-[#16324A]"
            onChange={(event) => setEditedReplyContent(event.target.value)}
            value={editedReplyContent}
          />
          <div className="flex flex-wrap gap-3">
            <button className="inline-flex h-11 items-center justify-center rounded-full border border-[#16324A] bg-[#16324A] px-4 text-sm font-semibold text-white disabled:opacity-60" disabled={isMutatingReply || !editedReplyContent.trim()} type="submit">
              {isMutatingReply ? 'Enregistrement...' : 'Enregistrer'}
            </button>
          </div>
        </form>
      ) : (
        <p className="mt-5 text-[0.98rem] leading-8 text-[#4f6474]">{reply.content || 'Aucun contenu visible.'}</p>
      )}
    </article>
  )
}

export default function ForumTopicDetailPage() {
  const auth = useAuth()
  const location = useLocation()
  const navigate = useNavigate()
  const { topicId } = useParams()
  const { item, isLoading, error } = useRemoteResource(getForumTopic, topicId)
  const [topic, setTopic] = useState(null)
  const [categories, setCategories] = useState([])
  const [replyDraft, setReplyDraft] = useState('')
  const [replyError, setReplyError] = useState('')
  const [replySuccess, setReplySuccess] = useState('')
  const [isSubmittingReply, setIsSubmittingReply] = useState(false)
  const [isMutatingTopic, setIsMutatingTopic] = useState(false)
  const [topicError, setTopicError] = useState('')
  const [topicSuccess, setTopicSuccess] = useState('')
  const [isEditingTopic, setIsEditingTopic] = useState(false)
  const [topicForm, setTopicForm] = useState({ title: '', description: '', categoryId: '' })
  const [editingReplyId, setEditingReplyId] = useState(null)
  const [editedReplyContent, setEditedReplyContent] = useState('')
  const [isMutatingReply, setIsMutatingReply] = useState(false)

  useEffect(() => {
    let isCancelled = false
    const controller = new AbortController()

    listCategories(controller.signal)
      .then((result) => {
        if (!isCancelled) {
          setCategories(result)
        }
      })
      .catch(() => {})

    return () => {
      isCancelled = true
      controller.abort()
    }
  }, [])

  useEffect(() => {
    if (!item) {
      return
    }

    setTopic(item)
    setTopicForm({
      title: item.title || '',
      description: item.description || '',
      categoryId: categories.find((category) => category.name === item.categoryName)?.id ? String(categories.find((category) => category.name === item.categoryName)?.id) : '',
    })
  }, [item, categories])

  useDocumentTitle(topic ? 'Think Tank Afrique · Méditerranée - ' + topic.title : 'Think Tank Afrique · Méditerranée - Forum')

  async function handleReplySubmit(event) {
    event.preventDefault()

    if (!auth.isAuthenticated || !topic || isSubmittingReply || !replyDraft.trim()) {
      return
    }

    setReplyError('')
    setReplySuccess('')
    setIsSubmittingReply(true)

    try {
      const reply = await createForumReply({
        topicId: topic.id,
        content: replyDraft.trim(),
      })

      setTopic((current) => {
        if (!current) {
          return current
        }

        return {
          ...current,
          replies: [...current.replies, reply],
          repliesCount: current.repliesCount + 1,
          updatedAt: reply.createdAt,
          lastReply: reply,
        }
      })
      setReplyDraft('')
      setReplySuccess('Réponse publiée dans le fil.')
    } catch (requestError) {
      setReplyError(requestError.message ?? 'Impossible de publier cette réponse pour le moment.')
    } finally {
      setIsSubmittingReply(false)
    }
  }

  async function handleTopicSave(event) {
    event.preventDefault()

    if (!topic?.canUpdate || isMutatingTopic) {
      return
    }

    setTopicError('')
    setTopicSuccess('')
    setIsMutatingTopic(true)

    try {
      const updatedTopic = await updateForumTopic(topic.id, topicForm)
      setTopic((current) => (current ? { ...current, ...updatedTopic, replies: current.replies } : current))
      setIsEditingTopic(false)
      setTopicSuccess('Sujet mis à jour.')
    } catch (requestError) {
      setTopicError(requestError.message ?? 'Impossible de mettre à jour ce sujet.')
    } finally {
      setIsMutatingTopic(false)
    }
  }

  async function handleTopicDelete() {
    if (!topic?.canDelete || isMutatingTopic || !window.confirm('Supprimer ce sujet et ses réponses ?')) {
      return
    }

    setTopicError('')
    setTopicSuccess('')
    setIsMutatingTopic(true)

    try {
      await deleteForumTopic(topic.id)
      navigate('/forum')
    } catch (requestError) {
      setTopicError(requestError.message ?? 'Impossible de supprimer ce sujet.')
      setIsMutatingTopic(false)
    }
  }

  async function handleTopicPinToggle() {
    if (!topic?.canPin || isMutatingTopic) {
      return
    }

    setTopicError('')
    setTopicSuccess('')
    setIsMutatingTopic(true)

    try {
      const updatedTopic = await toggleForumTopicPin(topic.id)
      setTopic((current) => (current ? { ...current, ...updatedTopic, replies: current.replies } : current))
      setTopicSuccess(updatedTopic.isPinned ? 'Sujet épinglé.' : 'Sujet désépinglé.')
    } catch (requestError) {
      setTopicError(requestError.message ?? 'Impossible de changer l’état d’épinglage.')
    } finally {
      setIsMutatingTopic(false)
    }
  }

  async function handleReplySave(event, reply) {
    event.preventDefault()

    if (!reply.canUpdate || isMutatingReply || !editedReplyContent.trim()) {
      return
    }

    setReplyError('')
    setReplySuccess('')
    setIsMutatingReply(true)

    try {
      const updatedReply = await updateForumReply(reply.id, { content: editedReplyContent.trim() })
      setTopic((current) => {
        if (!current) {
          return current
        }

        const replies = current.replies.map((item) => (item.id === reply.id ? updatedReply : item))

        return {
          ...current,
          replies,
          lastReply: current.lastReply?.id === reply.id ? updatedReply : current.lastReply,
        }
      })
      setEditingReplyId(null)
      setEditedReplyContent('')
      setReplySuccess('Réponse mise à jour.')
    } catch (requestError) {
      setReplyError(requestError.message ?? 'Impossible de modifier cette réponse.')
    } finally {
      setIsMutatingReply(false)
    }
  }

  async function handleReplyDelete(reply) {
    if (!reply.canDelete || isMutatingReply || !window.confirm('Supprimer cette réponse ?')) {
      return
    }

    setReplyError('')
    setReplySuccess('')
    setIsMutatingReply(true)

    try {
      await deleteForumReply(reply.id)
      setTopic((current) => {
        if (!current) {
          return current
        }

        const replies = current.replies.filter((item) => item.id !== reply.id)
        const lastReply = current.lastReply?.id === reply.id ? replies[replies.length - 1] ?? null : current.lastReply

        return {
          ...current,
          replies,
          repliesCount: Math.max(0, current.repliesCount - 1),
          lastReply,
        }
      })
      setReplySuccess('Réponse supprimée.')
    } catch (requestError) {
      setReplyError(requestError.message ?? 'Impossible de supprimer cette réponse.')
    } finally {
      setIsMutatingReply(false)
    }
  }

  if (isLoading && !topic) {
    return (
      <section className="section-shell py-14 sm:py-18">
        <PageState description="Nous préparons le sujet et les réponses visibles." title="Chargement du sujet..." />
      </section>
    )
  }

  if (error || !topic) {
    return (
      <section className="section-shell py-14 sm:py-18">
        <PageState description={error ?? 'Le sujet demandé est introuvable.'} title="Impossible de charger ce sujet." tone="error" />
      </section>
    )
  }

  return (
    <main className="page-storyflow bg-white">
      <EditorialPageHero
        eyebrow={topic.categoryName}
        title={topic.title}
        description={topic.description}
        actions={[
          { label: 'Retour au forum', to: '/forum', variant: 'secondary' },
          { label: 'Voir les sondages', to: '/polls', variant: 'ghost' },
        ]}
        media={{
          type: 'image',
          src: '/images/think-tank/briefing-room.jpg',
          alt: topic.title,
          caption: 'Un fil de discussion doit rester lisible, documenté et public.',
        }}
      />

      <DetailStorySection
        introEyebrow="Fil public"
        introTitle="Les repères essentiels avant d’entrer dans la discussion."
        introDescription="Le sujet, son auteur, son rythme et les dernières interventions doivent être visibles d’un coup d’œil avant la lecture détaillée des réponses."
        introItems={[
          { label: 'Catégorie', value: topic.categoryName },
          { label: 'Réponses', value: String(topic.repliesCount) },
          { label: 'Vues', value: String(topic.viewsCount) },
        ]}
        aside={(
          <>
            <SidebarPanel eyebrow="Ouverture" title="Repère de lecture">
              <div className="space-y-3 text-sm leading-7 text-[#4f6474]">
                <p><span className="font-semibold text-[#16324A]">Auteur :</span> {topic.creatorName}</p>
                <p><span className="font-semibold text-[#16324A]">Créé le :</span> {formatDisplayDate(topic.createdAt)}</p>
                <p><span className="font-semibold text-[#16324A]">Mis à jour :</span> {formatDisplayDate(topic.updatedAt)}</p>
                <p><span className="font-semibold text-[#16324A]">Statut :</span> {topic.isPinned ? 'Sujet épinglé' : 'Sujet public'}</p>
              </div>
            </SidebarPanel>

            <SidebarPanel eyebrow="Contribuer" title="Participation">
              <div className="space-y-3 text-sm leading-7 text-[#4f6474]">
                <p>Vous pouvez suivre la discussion, y répondre et retrouver facilement les interventions déjà publiées.</p>
                {!auth.isAuthenticated ? (
                  <>
                    <p>Connectez-vous pour écrire dans ce fil et participer à la discussion.</p>
                    <p><Link className="font-semibold text-[#16324A] underline underline-offset-4" state={{ from: location.pathname }} to="/login">Se connecter</Link></p>
                  </>
                ) : <p>Vous pouvez répondre à ce sujet dès maintenant.</p>}
              </div>
            </SidebarPanel>

            <SidebarPanel eyebrow="Navigation" title="Poursuivre">
              <div className="space-y-3">
                <p><Link className="font-semibold text-[#16324A] underline underline-offset-4" to="/forum">Revenir à la liste des sujets</Link></p>
                <p><Link className="font-semibold text-[#16324A] underline underline-offset-4" to="/search">Revenir à la recherche</Link></p>
              </div>
            </SidebarPanel>
          </>
        )}
      >
        <div className="space-y-6">
          <div className="premium-panel overflow-hidden bg-white">
            <div className="border-b border-[#d7e2ec] bg-[linear-gradient(180deg,rgba(255,255,255,0.86),rgba(242,247,251,0.96))] px-6 py-6 sm:px-8">
              <div className="flex flex-wrap items-start justify-between gap-4">
                <div>
                  <div className="flex flex-wrap items-center gap-2">
                    <span className="rounded-full border border-[#c8d8e6] bg-[#f7fbfe] px-3 py-1 text-[0.68rem] font-semibold uppercase tracking-[0.2em] text-[#31536F]">{topic.categoryName}</span>
                    {topic.isPinned ? <span className="rounded-full border border-[#c8d8e6] bg-[#f7fbfe] px-3 py-1 text-[0.68rem] font-semibold uppercase tracking-[0.2em] text-[#31536F]">Épinglé</span> : null}
                  </div>
                  {!isEditingTopic ? <p className="mt-5 text-[1rem] leading-8 text-[#4f6474]">{topic.description}</p> : null}
                </div>

                {topic.canUpdate || topic.canDelete || topic.canPin ? (
                  <div className="flex flex-wrap gap-3 text-sm">
                    {topic.canPin ? (
                      <button className="font-semibold text-[#16324A] underline underline-offset-4" onClick={handleTopicPinToggle} type="button">
                        {topic.isPinned ? 'Désépingler' : 'Épingler'}
                      </button>
                    ) : null}
                    {topic.canUpdate ? (
                      <button
                        className="font-semibold text-[#16324A] underline underline-offset-4"
                        onClick={() => {
                          setIsEditingTopic((current) => !current)
                          setTopicForm({
                            title: topic.title || '',
                            description: topic.description || '',
                            categoryId: categories.find((category) => category.name === topic.categoryName)?.id ? String(categories.find((category) => category.name === topic.categoryName)?.id) : '',
                          })
                        }}
                        type="button"
                      >
                        {isEditingTopic ? 'Annuler' : 'Modifier le sujet'}
                      </button>
                    ) : null}
                    {topic.canDelete ? (
                      <button className="font-semibold text-[#8b4040] underline underline-offset-4" onClick={handleTopicDelete} type="button">
                        Supprimer le sujet
                      </button>
                    ) : null}
                  </div>
                ) : null}
              </div>

              {isEditingTopic ? (
                <form className="mt-5 space-y-4" onSubmit={handleTopicSave}>
                  <div>
                    <label className="text-sm font-semibold text-[#16324A]" htmlFor="topic-title">Titre</label>
                    <input
                      className="mt-2 h-12 w-full rounded-[1rem] border border-[#c7d8e8] px-4 text-sm text-[#16324A]"
                      id="topic-title"
                      onChange={(event) => setTopicForm((current) => ({ ...current, title: event.target.value }))}
                      value={topicForm.title}
                    />
                  </div>
                  <div>
                    <label className="text-sm font-semibold text-[#16324A]" htmlFor="topic-category">Catégorie</label>
                    <select
                      className="mt-2 h-12 w-full rounded-[1rem] border border-[#c7d8e8] bg-white px-4 text-sm text-[#16324A]"
                      id="topic-category"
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
                    <label className="text-sm font-semibold text-[#16324A]" htmlFor="topic-description">Description</label>
                    <textarea
                      className="mt-2 min-h-[9rem] w-full rounded-[1rem] border border-[#c7d8e8] px-4 py-3 text-sm text-[#16324A]"
                      id="topic-description"
                      onChange={(event) => setTopicForm((current) => ({ ...current, description: event.target.value }))}
                      value={topicForm.description}
                    />
                  </div>
                  <div className="flex flex-wrap gap-3">
                    <button className="inline-flex h-12 items-center justify-center rounded-full border border-[#16324A] bg-[#16324A] px-5 text-sm font-semibold text-white disabled:opacity-60" disabled={isMutatingTopic || !topicForm.title.trim()} type="submit">
                      {isMutatingTopic ? 'Enregistrement...' : 'Enregistrer le sujet'}
                    </button>
                  </div>
                </form>
              ) : null}

              {topicError ? <p className="mt-5 rounded-[1rem] border border-[#efc9c9] bg-[#fff8f8] px-4 py-3 text-sm text-[#8b4040]">{topicError}</p> : null}
              {topicSuccess ? <p className="mt-5 rounded-[1rem] border border-[#c8daeb] bg-white px-4 py-3 text-sm text-[#31536F]">{topicSuccess}</p> : null}
            </div>
          </div>

          <div className="premium-panel overflow-hidden bg-white">
            <div className="border-b border-[#d7e2ec] bg-[linear-gradient(180deg,rgba(255,255,255,0.86),rgba(242,247,251,0.96))] px-6 py-6 sm:px-8">
              <p className="kicker">Participation</p>
              <div className="mt-3 flex flex-wrap items-end justify-between gap-3">
                <h2 className="font-serif text-[1.7rem] leading-[1.02] text-[#16324A] sm:text-[2rem]">Répondre à ce sujet public.</h2>
                <p className="text-sm font-semibold text-[#31536F]">{topic.repliesCount} réponse(s)</p>
              </div>
            </div>

            <div className="space-y-5 px-6 py-7 sm:px-8 sm:py-8">
              <div className="rounded-[1.25rem] border border-[#d7e2ec] bg-[#f7fafc] px-4 py-4 sm:px-5">
                <p className="text-[0.68rem] font-semibold uppercase tracking-[0.2em] text-[#2E5D86]">Contribution</p>
                {auth.isAuthenticated ? (
                  <form className="mt-3 space-y-3" onSubmit={handleReplySubmit}>
                    <textarea
                      className="min-h-[7.5rem] w-full rounded-[1rem] border border-[#c7d8e8] bg-white px-4 py-3 text-sm text-[#16324A]"
                      onChange={(event) => setReplyDraft(event.target.value)}
                      placeholder="Partager une réponse argumentée, une ressource ou une objection utile"
                      value={replyDraft}
                    />
                    {replyError ? <p className="rounded-[1rem] border border-[#efc9c9] bg-[#fff8f8] px-4 py-3 text-sm text-[#8b4040]">{replyError}</p> : null}
                    {replySuccess ? <p className="rounded-[1rem] border border-[#c8daeb] bg-white px-4 py-3 text-sm text-[#31536F]">{replySuccess}</p> : null}
                    <div className="flex flex-wrap gap-3">
                      <button className="inline-flex h-12 items-center justify-center rounded-full border border-[#16324A] bg-[#16324A] px-5 text-sm font-semibold text-white disabled:opacity-60" disabled={isSubmittingReply || !replyDraft.trim()} type="submit">
                        {isSubmittingReply ? 'Publication...' : 'Publier la réponse'}
                      </button>
                    </div>
                  </form>
                ) : (
                  <div className="mt-3 flex flex-col gap-4 lg:flex-row lg:items-end lg:justify-between">
                    <div className="max-w-[42rem]">
                      <h3 className="text-lg font-semibold leading-7 text-[#16324A]">Connectez-vous pour répondre.</h3>
                      <p className="mt-2 text-sm leading-7 text-[#4f6474]">La discussion reste visible publiquement, mais il faut être connecté pour prendre la parole et publier une réponse.</p>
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

              <div className="space-y-5">
                {topic.replies.length
                  ? topic.replies.map((reply) => (
                    <ReplyCard
                      editedReplyContent={editedReplyContent}
                      editingReplyId={editingReplyId}
                      isMutatingReply={isMutatingReply}
                      key={reply.id}
                      onDeleteReply={handleReplyDelete}
                      onSaveReply={handleReplySave}
                      reply={reply}
                      setEditedReplyContent={setEditedReplyContent}
                      setEditingReplyId={setEditingReplyId}
                    />
                  ))
                  : <PageState description="Aucune réponse publique n’est visible sur ce fil pour le moment." title="Pas encore de réponse." />}
              </div>
            </div>
          </div>
        </div>
      </DetailStorySection>
    </main>
  )
}
