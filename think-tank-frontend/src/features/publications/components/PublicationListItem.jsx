import { Link } from 'react-router-dom'
import ContentMeta from '@/components/ui/ContentMeta'
import TagList from '@/components/ui/TagList'
import AssistantInlinePromptLink from '@/features/assistant/components/AssistantInlinePromptLink'
import { cn } from '@/lib/cn'
import { pageMedia, pickMedia } from '@/data/pageMedia'
import { formatDisplayDate } from '@/lib/formatters'

export default function PublicationListItem({ publication, className }) {
  const visual = publication.imageUrl || pickMedia(pageMedia.reports.list, publication.slug ?? publication.id)

  return (
    <article className={cn('premium-panel premium-panel-soft overflow-hidden', className)}>
      <div className="grid xl:grid-cols-[0.42fr_0.58fr]">
        <div className="relative min-h-[18rem] overflow-hidden bg-[#10263a]">
          {visual ? <img alt={publication.title} className="absolute inset-0 h-full w-full object-cover" src={visual} /> : null}
          <div className="absolute inset-0 bg-[linear-gradient(180deg,rgba(9,19,31,0.08)_0%,rgba(9,19,31,0.74)_100%)]" />
          <div className="relative flex h-full flex-col justify-between p-6 sm:p-7">
            <ContentMeta date={formatDisplayDate(publication.publishedAt)} format={publication.formatLabel} tone="inverse" type={publication.category} />
            <div>
              <p className="text-[0.72rem] font-semibold uppercase tracking-[0.24em] text-white/68">Lecture de fond</p>
              <p className="mt-3 max-w-[18rem] text-sm leading-7 text-white/80">Une entrée visuelle pour situer le texte avant d’ouvrir la lecture longue.</p>
            </div>
          </div>
        </div>

        <div className="min-w-0 p-6 sm:p-8">
          <h3 className="font-serif text-[1.75rem] leading-[1.02] text-[#16324A] sm:text-[2rem]">
            <Link className="transition hover:text-[#2E5D86]" to={'/reports/' + publication.slug}>
              {publication.title}
            </Link>
          </h3>
          <p className="mt-4 text-sm font-medium uppercase tracking-[0.14em] text-[#5f6b76]">{publication.authorName}</p>
          <p className="mt-5 max-w-3xl text-[0.98rem] leading-8 text-[#4f6474]">{publication.summary}</p>
          {publication.tags.length ? <div className="mt-6"><TagList items={publication.tags.slice(0, 4).map((tag) => tag.name)} /></div> : null}
          <div className="mt-8 flex flex-wrap items-center justify-between gap-4 border-t border-[#dfe8f0] pt-5">
            <div className="flex flex-wrap gap-3 text-[0.72rem] font-semibold uppercase tracking-[0.16em] text-[#5f6b76]">
              <span>{publication.viewsCount} vues</span>
              <span>{publication.commentsCount} réactions</span>
            </div>
            <div className="flex flex-wrap items-center gap-3">
              <AssistantInlinePromptLink label="Interroger cette publication" seed={{ kind: 'publication', resourceId: publication.id, intent: 'brief' }} />
              <Link className="text-sm font-semibold text-[#16324A] transition hover:text-[#2E5D86]" to={'/reports/' + publication.slug}>Lire la publication</Link>
            </div>
          </div>
        </div>
      </div>
    </article>
  )
}
