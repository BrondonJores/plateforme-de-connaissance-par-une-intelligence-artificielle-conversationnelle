import { useState } from 'react'
import { Link } from 'react-router-dom'
import { formatDisplayDate } from '@/lib/formatters'

function CommentItem({
  comment,
  canComment,
  activeReplyId,
  replyDrafts,
  setActiveReplyId,
  setReplyDrafts,
  handleReplySubmit,
  isSubmittingComment,
  depth = 0,
}) {
  const hasReplies = Array.isArray(comment.replies) && comment.replies.length > 0

  return (
    <div className={depth === 0 ? 'rounded-[1.35rem] border border-[#d7e2ec] bg-[#fbfdff] px-4 py-4 sm:px-5' : 'rounded-[1rem] bg-white px-4 py-3'}>
      <div className="flex flex-wrap items-center gap-x-3 gap-y-1">
        <p className="text-sm font-semibold text-[#16324A]">{comment.authorName}</p>
        <p className="text-xs font-medium uppercase tracking-[0.16em] text-[#6a7f90]">{formatDisplayDate(comment.createdAt)}</p>
      </div>
      <p className="mt-3 text-sm leading-7 text-[#4f6474]">{comment.content}</p>
      {canComment ? (
        <div className="mt-3">
          <button
            className="text-sm font-semibold text-[#16324A] underline underline-offset-4"
            onClick={() => setActiveReplyId((current) => (current === comment.id ? null : comment.id))}
            type="button"
          >
            {activeReplyId === comment.id ? 'Annuler la réponse' : 'Répondre'}
          </button>
        </div>
      ) : null}
      {canComment && activeReplyId === comment.id ? (
        <form className="mt-4 space-y-3 rounded-[1rem] border border-[#d7e2ec] bg-white px-4 py-4" onSubmit={(event) => handleReplySubmit(event, comment.id)}>
          <textarea
            className="min-h-[6rem] w-full rounded-[1rem] border border-[#c7d8e8] bg-white px-4 py-3 text-sm text-[#16324A]"
            onChange={(event) => setReplyDrafts((current) => ({ ...current, [comment.id]: event.target.value }))}
            placeholder={'Répondre à ' + comment.authorName}
            value={replyDrafts[comment.id] ?? ''}
          />
          <button className="inline-flex h-11 items-center justify-center rounded-full border border-[#16324A] bg-[#16324A] px-4 text-sm font-semibold text-white disabled:opacity-60" disabled={isSubmittingComment || !(replyDrafts[comment.id] ?? '').trim()} type="submit">
            {isSubmittingComment ? 'Publication...' : 'Publier la réponse'}
          </button>
        </form>
      ) : null}
      {hasReplies ? (
        <div className="mt-4 space-y-3 border-l border-[#d7e2ec] pl-3 sm:pl-4">
          {comment.replies.map((reply) => (
            <CommentItem
              activeReplyId={activeReplyId}
              canComment={canComment}
              comment={reply}
              depth={depth + 1}
              handleReplySubmit={handleReplySubmit}
              isSubmittingComment={isSubmittingComment}
              key={reply.id}
              replyDrafts={replyDrafts}
              setActiveReplyId={setActiveReplyId}
              setReplyDrafts={setReplyDrafts}
            />
          ))}
        </div>
      ) : null}
    </div>
  )
}

export default function PublicationCommentsBlock({
  comments,
  commentsCount,
  error,
  isLoading,
  canComment,
  onSubmitComment,
  isSubmittingComment,
  submitError,
  authRedirect,
}) {
  const visibleCount = commentsCount ?? comments.length
  const [draft, setDraft] = useState('')
  const [replyDrafts, setReplyDrafts] = useState({})
  const [activeReplyId, setActiveReplyId] = useState(null)

  async function handleSubmit(event) {
    event.preventDefault()

    if (!draft.trim() || !onSubmitComment || isSubmittingComment) {
      return
    }

    const didSubmit = await onSubmitComment(draft.trim())

    if (didSubmit) {
      setDraft('')
    }
  }

  async function handleReplySubmit(event, commentId) {
    event.preventDefault()

    const value = replyDrafts[commentId]?.trim()

    if (!value || !onSubmitComment || isSubmittingComment) {
      return
    }

    const didSubmit = await onSubmitComment(value, commentId)

    if (didSubmit) {
      setReplyDrafts((current) => ({ ...current, [commentId]: '' }))
      setActiveReplyId(null)
    }
  }

  return (
    <div className="premium-panel overflow-hidden bg-white">
      <div className="border-b border-[#d7e2ec] bg-[linear-gradient(180deg,rgba(255,255,255,0.86),rgba(242,247,251,0.96))] px-6 py-6 sm:px-8">
        <p className="kicker">Échanges</p>
        <div className="mt-3 flex flex-wrap items-end justify-between gap-3">
          <h2 className="font-serif text-[1.7rem] leading-[1.02] text-[#16324A] sm:text-[2rem]">Commentaires publics autour de ce texte.</h2>
          <p className="text-sm font-semibold text-[#31536F]">{visibleCount} contribution(s)</p>
        </div>
      </div>

      <div className="space-y-5 px-6 py-7 sm:px-8 sm:py-8">
        <div className="rounded-[1.25rem] border border-[#d7e2ec] bg-[#f7fafc] px-4 py-4 sm:px-5">
          <p className="text-[0.68rem] font-semibold uppercase tracking-[0.2em] text-[#2E5D86]">Participation</p>
          {canComment ? (
            <form className="mt-3 space-y-3" onSubmit={handleSubmit}>
              <textarea
                className="min-h-[7.5rem] w-full rounded-[1rem] border border-[#c7d8e8] bg-white px-4 py-3 text-sm text-[#16324A]"
                onChange={(event) => setDraft(event.target.value)}
                placeholder="Partager une lecture, une question ou un point de discussion"
                value={draft}
              />
              {submitError ? <p className="rounded-[1rem] border border-[#efc9c9] bg-[#fff8f8] px-4 py-3 text-sm text-[#8b4040]">{submitError}</p> : null}
              <div className="flex flex-wrap gap-3">
                <button className="inline-flex h-12 items-center justify-center rounded-full border border-[#16324A] bg-[#16324A] px-5 text-sm font-semibold text-white disabled:opacity-60" disabled={isSubmittingComment || !draft.trim()} type="submit">
                  {isSubmittingComment ? 'Publication...' : 'Publier le commentaire'}
                </button>
              </div>
            </form>
          ) : (
            <div className="mt-3 flex flex-col gap-4 lg:flex-row lg:items-end lg:justify-between">
              <div className="max-w-[42rem]">
                <h3 className="text-lg font-semibold leading-7 text-[#16324A]">Connectez-vous pour écrire un commentaire.</h3>
                <p className="mt-2 text-sm leading-7 text-[#4f6474]">Vous pourrez ensuite réagir au texte, poser une question ou répondre directement aux autres lecteurs.</p>
              </div>
              <div className="flex w-full max-w-[28rem] flex-col gap-3 sm:flex-row">
                <Link className="inline-flex h-12 items-center justify-center rounded-full border border-[#16324A] bg-[#16324A] px-5 text-sm font-semibold text-white" state={{ from: authRedirect }} to="/login">
                  Se connecter
                </Link>
                <Link className="inline-flex h-12 items-center justify-center rounded-full border border-[#c7d8e8] px-5 text-sm font-semibold text-[#16324A]" state={{ from: authRedirect }} to="/register">
                  Créer un compte
                </Link>
              </div>
            </div>
          )}
        </div>

        {isLoading ? <p className="text-sm leading-7 text-[#4f6474]">Chargement des commentaires...</p> : null}
        {error ? <p className="rounded-[1rem] border border-[#efc9c9] bg-[#fff8f8] px-4 py-3 text-sm leading-7 text-[#8b4040]">{error}</p> : null}
        {!isLoading && !error && comments.length === 0 ? (
          <div className="rounded-[1.25rem] border border-dashed border-[#c8daeb] bg-[#f8fbfd] px-4 py-4 text-sm leading-7 text-[#4f6474]">
            Le fil public est calme pour le moment.
          </div>
        ) : null}
        {!isLoading && !error && comments.length > 0 ? comments.map((comment) => (
          <CommentItem
            activeReplyId={activeReplyId}
            canComment={canComment}
            comment={comment}
            handleReplySubmit={handleReplySubmit}
            isSubmittingComment={isSubmittingComment}
            key={comment.id}
            replyDrafts={replyDrafts}
            setActiveReplyId={setActiveReplyId}
            setReplyDrafts={setReplyDrafts}
          />
        )) : null}
      </div>
    </div>
  )
}
