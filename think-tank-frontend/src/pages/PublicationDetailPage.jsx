import { useEffect, useState } from 'react'
import { Link, useLocation, useParams } from 'react-router-dom'
import AssistantContextCard from '@/features/assistant/components/AssistantContextCard'
import PublicationCommentsBlock from '@/features/comments/components/PublicationCommentsBlock'
import ContentMeta from '@/components/ui/ContentMeta'
import DetailStorySection from '@/components/ui/DetailStorySection'
import EditorialPageHero from '@/components/ui/EditorialPageHero'
import PageState from '@/components/ui/PageState'
import SidebarPanel from '@/components/ui/SidebarPanel'
import TagList from '@/components/ui/TagList'
import { useAuth } from '@/features/auth/useAuth'
import { pageMedia } from '@/data/pageMedia'
import { createPublicationComment, listPublicationComments } from '@/features/comments/commentService'
import { getPublication } from '@/features/publications/publicationService'
import useRemoteResource from '@/features/shared/useRemoteResource'
import { useDocumentTitle } from '@/hooks/useDocumentTitle'
import { formatDisplayDate } from '@/lib/formatters'

export default function PublicationDetailPage() {
  const auth = useAuth()
  const location = useLocation()
  const { slug } = useParams()
  const { item: publication, isLoading, error } = useRemoteResource(getPublication, slug)
  const { item: comments, isLoading: commentsLoading, error: commentsError } = useRemoteResource(listPublicationComments, publication ? publication.id : null)
  const [commentsState, setCommentsState] = useState([])
  const [commentsCountState, setCommentsCountState] = useState(0)
  const [submitError, setSubmitError] = useState('')
  const [isSubmittingComment, setIsSubmittingComment] = useState(false)

  useEffect(() => {
    setCommentsState(Array.isArray(comments) ? comments : [])
  }, [comments])

  useEffect(() => {
    setCommentsCountState(publication?.commentsCount ?? (Array.isArray(comments) ? comments.length : 0))
  }, [publication?.commentsCount, comments])

  useDocumentTitle(publication ? 'Think Tank Afrique · Méditerranée - ' + publication.title : 'Think Tank Afrique · Méditerranée - Publication')

  if (isLoading && !publication) {
    return (
      <section className="section-shell py-14 sm:py-18">
        <PageState description="Nous préparons la publication demandée." title="Chargement de la publication..." />
      </section>
    )
  }

  if (error || !publication) {
    return (
      <section className="section-shell py-14 sm:py-18">
        <PageState description={error ?? 'La publication demandée est introuvable.'} title="Impossible de charger cette publication." tone="error" />
      </section>
    )
  }

  function appendReplyToCommentTree(items, parentId, reply) {
    return items.map((comment) => {
      if (comment.id === parentId) {
        return {
          ...comment,
          replies: [...comment.replies, reply],
          repliesCount: (comment.repliesCount ?? comment.replies.length) + 1,
        }
      }

      if (comment.replies.length) {
        return {
          ...comment,
          replies: appendReplyToCommentTree(comment.replies, parentId, reply),
        }
      }

      return comment
    })
  }

  async function handleSubmitComment(content, parentId = null) {
    if (!publication || !auth.isAuthenticated) {
      return false
    }

    setSubmitError('')
    setIsSubmittingComment(true)

    try {
      const createdComment = await createPublicationComment({ publicationId: publication.id, content, parentId })
      setCommentsState((current) => (
        parentId
          ? appendReplyToCommentTree(current, parentId, createdComment)
          : [createdComment, ...current]
      ))
      setCommentsCountState((current) => current + 1)
      return true
    } catch (requestError) {
      setSubmitError(requestError.message ?? 'Impossible de publier le commentaire pour le moment.')
      return false
    } finally {
      setIsSubmittingComment(false)
    }
  }

  return (
    <main className="page-storyflow bg-white">
      <EditorialPageHero
        eyebrow={publication.category}
        title={publication.title}
        description={publication.summary}
        actions={[
          { label: 'Retour aux publications', to: '/reports', variant: 'secondary' },
          ...(publication.attachmentUrl ? [{ label: 'Ouvrir le PDF', href: publication.attachmentUrl, variant: 'ghost' }] : []),
        ]}
        media={{
          type: 'image',
          src: publication.imageUrl || pageMedia.reports.hero.poster,
          alt: publication.title,
          caption: 'Une entrée visuelle pour situer le texte avant de plonger dans la lecture.',
        }}
      />

      <DetailStorySection
        introDescription="Le texte a besoin d'un sas de lecture net juste sous le hero : format, date et type avant de basculer dans le contenu long."
        introEyebrow="Lecture"
        introItems={[
          { label: 'Format', value: publication.formatLabel },
          { label: 'Publié', value: formatDisplayDate(publication.publishedAt) },
          { label: 'Catégorie', value: publication.category },
        ]}
        introTitle="Les repères essentiels avant l’immersion."
        aside={
          <>
            <AssistantContextCard
              ctaLabel="Interroger cette publication"
              description="Lancer une question ciblée sur ce texte, ses arguments ou ses principaux enseignements."
              seed={{ kind: 'publication', resourceId: publication.id, intent: 'brief' }}
              title="Explorer ce contenu avec Nora"
            />

            {publication.aiSummary ? (
              <SidebarPanel eyebrow="Résumé IA" title="Synthèse rapide" tone="blue">
                <p>{publication.aiSummary}</p>
              </SidebarPanel>
            ) : null}

            <SidebarPanel eyebrow="Fiche" title="Repères essentiels">
              <div className="grid gap-3">
                <div className="rounded-[1rem] bg-[#f6f9fc] px-4 py-3">
                  <p className="text-[0.68rem] font-semibold uppercase tracking-[0.2em] text-[#2E5D86]">Date</p>
                  <p className="mt-2 text-sm font-semibold text-[#16324A]">{formatDisplayDate(publication.publishedAt)}</p>
                </div>
                <div className="rounded-[1rem] bg-[#f6f9fc] px-4 py-3">
                  <p className="text-[0.68rem] font-semibold uppercase tracking-[0.2em] text-[#2E5D86]">Format</p>
                  <p className="mt-2 text-sm font-semibold text-[#16324A]">{publication.formatLabel}</p>
                </div>
                <div className="rounded-[1rem] bg-[#f6f9fc] px-4 py-3">
                  <p className="text-[0.68rem] font-semibold uppercase tracking-[0.2em] text-[#2E5D86]">Auteur</p>
                  <p className="mt-2 text-sm font-semibold text-[#16324A]">{publication.authorName}</p>
                </div>
              </div>
            </SidebarPanel>

            {publication.aiKeywords.length ? (
              <SidebarPanel eyebrow="Mots-clés" title="Signaux extraits">
                <TagList items={publication.aiKeywords} />
              </SidebarPanel>
            ) : null}

            {publication.tags.length ? (
              <SidebarPanel eyebrow="Taxonomie" title="Tags associés">
                <TagList items={publication.tags.map((tag) => tag.name)} />
              </SidebarPanel>
            ) : null}

            {publication.coAuthors.length ? (
              <SidebarPanel eyebrow="Co-auteurs" title="Contributeurs éditoriaux">
                <div className="space-y-2">
                  {publication.coAuthors.map((author) => (
                    <p key={author.id}>
                      <Link className="font-semibold text-[#16324A] underline underline-offset-4" to={'/experts/' + author.id}>
                        {author.fullName}
                      </Link>
                    </p>
                  ))}
                </div>
              </SidebarPanel>
            ) : null}

            <SidebarPanel eyebrow="Navigation" title="Poursuivre la lecture">
              <div className="space-y-3">
                <p>
                  <Link className="font-semibold text-[#16324A] underline underline-offset-4" to="/reports">
                    Retour à la recherche
                  </Link>
                </p>
                {publication.authorId ? (
                  <p>
                    <Link className="font-semibold text-[#16324A] underline underline-offset-4" to={'/experts/' + publication.authorId}>
                      Voir le profil de l’auteur
                    </Link>
                  </p>
                ) : null}
                {publication.attachmentUrl ? (
                  <p>
                    <a className="font-semibold text-[#16324A] underline underline-offset-4" href={publication.attachmentUrl} rel="noreferrer" target="_blank">
                      Télécharger le document PDF
                    </a>
                  </p>
                ) : null}
              </div>
            </SidebarPanel>
          </>
        }
      >
        <div className="premium-panel overflow-hidden bg-white">
          <div className="border-b border-[#d7e2ec] bg-[linear-gradient(180deg,rgba(255,255,255,0.86),rgba(242,247,251,0.96))] px-6 py-6 sm:px-8">
            <ContentMeta date={formatDisplayDate(publication.publishedAt)} format={publication.formatLabel} type={publication.category} />
          </div>
          <div className="px-6 py-7 sm:px-8 sm:py-8">
            <div className="article-html" dangerouslySetInnerHTML={{ __html: publication.content }} />
          </div>
        </div>

        <PublicationCommentsBlock
          authRedirect={location.pathname}
          canComment={auth.isAuthenticated}
          comments={commentsState}
          commentsCount={commentsCountState}
          error={commentsError}
          isLoading={Boolean(publication && commentsLoading)}
          isSubmittingComment={isSubmittingComment}
          onSubmitComment={handleSubmitComment}
          submitError={submitError}
        />
      </DetailStorySection>
    </main>
  )
}
