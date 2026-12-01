import { Link } from 'react-router-dom'
import { UserCircleIcon } from '@heroicons/react/24/outline'
import Button from '@/components/ui/Button'

const fallbackPortrait = '/images/think-tank/expert-roundtable.jpg'

export default function ExpertVoiceSection({ content }) {
  const expertTarget = content.expertId ? `/experts/${content.expertId}` : '/experts'
  const portrait = content.avatarUrl || fallbackPortrait

  return (
    <section className="section-shell home-section-auto soft-reveal border-b border-[#d7e2ec] py-0">
      <div className="premium-panel premium-panel-soft grid h-full overflow-hidden rounded-none border-0 p-0 lg:grid-cols-[0.42fr_0.58fr]">
        <div className="relative h-full overflow-hidden bg-[#dce8f1]">
          <img alt={content.name || 'Expert'} className="h-full w-full object-cover" src={portrait} />
          <div className="absolute inset-0 bg-[linear-gradient(180deg,rgba(8,18,29,0.12)_0%,rgba(8,18,29,0.3)_100%)]" />
          <div className="absolute inset-0 bg-[linear-gradient(90deg,rgba(8,18,29,0.08)_0%,rgba(8,18,29,0.02)_100%)]" />
          <div className="absolute left-6 top-6 rounded-full border border-white/18 bg-[rgba(8,18,29,0.42)] px-3 py-1 text-[0.68rem] font-semibold uppercase tracking-[0.22em] text-white backdrop-blur-md sm:left-8 sm:top-8">
            Parole d’expert
          </div>
        </div>

        <div className="flex h-full flex-col justify-between bg-[linear-gradient(180deg,#10263a_0%,#16324A_100%)] px-6 py-6 text-white sm:px-8 sm:py-8 lg:px-10 lg:py-10">
          <div>
            <p className="text-[0.72rem] font-semibold uppercase tracking-[0.24em] text-white/72">{content.eyebrow}</p>
            <h2 className="mt-4 max-w-[12ch] font-serif text-[2.35rem] leading-[0.94] text-white sm:text-[2.95rem]">
              {content.title}
            </h2>

            <div className="mt-8 rounded-[1.6rem] border border-white/12 bg-[rgba(244,248,251,0.1)] p-5 shadow-[0_22px_50px_rgba(4,10,18,0.2)] backdrop-blur-xl sm:p-6">
              <div className="flex items-start justify-between gap-4">
                <div>
                  <p className="text-[1.1rem] font-semibold text-white sm:text-[1.2rem]">
                    <Link className="transition hover:text-white/80" to={expertTarget}>
                      {content.name}
                    </Link>
                  </p>
                  <p className="mt-2 text-sm leading-7 text-white/74">{content.role}</p>
                </div>
                <div className="flex h-11 w-11 items-center justify-center rounded-full border border-white/12 bg-white/10 text-white shadow-[0_14px_24px_rgba(4,10,18,0.18)]">
                  <UserCircleIcon className="h-6 w-6" />
                </div>
              </div>

              <p className="mt-5 text-base leading-8 text-white/86">{content.summary}</p>
            </div>
          </div>

          <div className="mt-8 border-t border-white/10 pt-6">
            <p className="text-[0.72rem] font-semibold uppercase tracking-[0.22em] text-white/60">Annuaire public</p>
            <p className="mt-3 max-w-[34rem] text-sm leading-7 text-white/76">{content.note}</p>
            <div className="mt-6">
              <Button to={expertTarget} variant="secondary">
                Ouvrir la fiche expert
              </Button>
            </div>
          </div>
        </div>
      </div>
    </section>
  )
}