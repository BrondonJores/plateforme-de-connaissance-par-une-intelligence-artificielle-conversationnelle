import { ArrowUpRightIcon } from '@heroicons/react/24/outline'
import { Link } from 'react-router-dom'
import { pageMedia, pickMedia } from '@/data/pageMedia'
import { formatDisplayDate } from '@/lib/formatters'
import AssistantInlinePromptLink from '@/features/assistant/components/AssistantInlinePromptLink'

function getInitials(name) {
  return name
    .split(' ')
    .filter(Boolean)
    .slice(0, 2)
    .map((part) => part[0]?.toUpperCase())
    .join('')
}

export default function ExpertCard({ expert }) {
  const visual = pickMedia(pageMedia.experts.list, expert.id)

  return (
    <article className="premium-panel premium-panel-soft group flex h-full flex-col overflow-hidden">
      <div className="relative h-56 overflow-hidden bg-[#16324A]">
        {visual ? <img alt={expert.fullName} className="absolute inset-0 h-full w-full object-cover transition duration-500 group-hover:scale-[1.04]" src={visual} /> : null}
        <div className="absolute inset-0 bg-[linear-gradient(180deg,rgba(11,24,38,0.18)_0%,rgba(11,24,38,0.86)_100%)]" />
        <div className="absolute left-6 top-6">
          {expert.avatarUrl ? (
            <img alt={expert.fullName} className="h-20 w-20 rounded-full object-cover ring-8 ring-white/60" src={expert.avatarUrl} />
          ) : (
            <div className="flex h-20 w-20 items-center justify-center rounded-full bg-white/18 font-serif text-2xl text-white ring-8 ring-white/18 backdrop-blur-md">
              {getInitials(expert.fullName)}
            </div>
          )}
        </div>
        <div className="absolute inset-x-0 bottom-0 p-6">
          <p className="text-[0.72rem] font-semibold uppercase tracking-[0.24em] text-white/68">Annuaire</p>
          <p className="mt-2 max-w-[18rem] font-serif text-[1.45rem] leading-[1.04] text-white">{expert.specialization}</p>
        </div>
      </div>

      <div className="flex flex-1 flex-col p-6 sm:p-7">
        <h3 className="font-serif text-[1.7rem] leading-[1.04] text-[#16324A]">
          <Link className="transition hover:text-[#2E5D86]" to={`/experts/${expert.id}`}>
            {expert.fullName}
          </Link>
        </h3>
        <p className="mt-5 flex-1 text-[0.98rem] leading-8 text-[#4f6474]">{expert.bio}</p>
        <div className="mt-6 flex flex-wrap items-center gap-3">
          <AssistantInlinePromptLink
            label="Interroger cet expert"
            seed={{ kind: 'expert', resourceId: expert.id, intent: 'brief' }}
          />
          <span className="rounded-full bg-[#eef5fb] px-3 py-2 text-[0.72rem] font-semibold uppercase tracking-[0.16em] text-[#31536F]">
            Membre depuis {formatDisplayDate(expert.joinedAt)}
          </span>
        </div>
        <div className="mt-7 flex items-center justify-end border-t border-[#dfe8f0] pt-5 text-sm">
          <Link className="inline-flex items-center gap-2 font-semibold text-[#16324A] transition hover:text-[#2E5D86]" to={`/experts/${expert.id}`}>
            Voir le profil
            <ArrowUpRightIcon className="h-4 w-4" />
          </Link>
        </div>
      </div>
    </article>
  )
}
