import { Link } from 'react-router-dom'
import {
  ArrowLongRightIcon,
  CalendarDaysIcon,
  NewspaperIcon,
  BookmarkIcon,
} from '@heroicons/react/24/outline'
import Button from '@/components/ui/Button'

const sectionVisual = '/images/think-tank/rabat-city.jpg'

const cues = [
  {
    title: 'À lire',
    body: 'Les nouvelles publications qui donnent du relief aux grands sujets du moment.',
    icon: NewspaperIcon,
  },
  {
    title: 'À noter',
    body: 'Les prochains rendez-vous publics, briefings et conversations à ne pas manquer.',
    icon: CalendarDaysIcon,
  },
  {
    title: 'À retenir',
    body: 'Un fil clair pour suivre l’essentiel sans se perdre dans un flux dispersé.',
    icon: BookmarkIcon,
  },
]

function CueCard({ item }) {
  const Icon = item.icon

  return (
    <article className="rounded-[1.1rem] border border-white/12 bg-[rgba(244,248,251,0.1)] p-4 shadow-[0_18px_40px_rgba(4,10,18,0.14)] backdrop-blur-xl">
      <div className="flex items-start gap-3">
        <div className="flex h-10 w-10 items-center justify-center rounded-full border border-white/12 bg-[rgba(46,93,134,0.16)] text-[#dceaf5]">
          <Icon className="h-5 w-5" />
        </div>
        <div className="min-w-0 flex-1">
          <p className="text-[0.72rem] font-semibold uppercase tracking-[0.22em] text-white/62">{item.title}</p>
          <p className="mt-2 text-sm leading-7 text-white/84">{item.body}</p>
        </div>
      </div>
    </article>
  )
}

export default function NewsletterSection({ content }) {
  return (
    <section className="section-shell home-section-auto border-b border-[#d7e2ec] py-0">
      <div className="premium-panel premium-panel-soft grid overflow-hidden rounded-none border-0 lg:grid-cols-[0.42fr_0.58fr]">
        <div className="relative min-h-[24rem] overflow-hidden bg-[#dce8f1] lg:min-h-[30rem]">
          <img alt="Vue urbaine de Rabat" className="h-full w-full object-cover" src={sectionVisual} />
          <div className="absolute inset-0 bg-[linear-gradient(180deg,rgba(8,18,29,0.1)_0%,rgba(8,18,29,0.24)_48%,rgba(8,18,29,0.7)_100%)]" />
          <div className="absolute inset-0 bg-[linear-gradient(90deg,rgba(8,18,29,0.14)_0%,rgba(8,18,29,0.04)_56%,rgba(8,18,29,0.1)_100%)]" />

          <div className="absolute left-0 right-0 bottom-0 p-6 sm:p-8 lg:p-10">
            <div className="max-w-[27rem] rounded-[1.7rem] border border-white/20 bg-[rgba(255,250,245,0.86)] p-5 text-[#16324A] shadow-[0_26px_54px_rgba(18,43,67,0.16)] backdrop-blur-xl sm:p-6">
              <p className="text-[0.72rem] font-semibold uppercase tracking-[0.22em] text-[#2E5D86]">Diffusion éditoriale</p>
              <h3 className="mt-3 max-w-[17ch] font-serif text-[1.55rem] leading-[1.02] sm:text-[1.9rem]">
                Une présence régulière, sobre et utile dans le débat public.
              </h3>
              <p className="mt-4 text-sm leading-7 text-[#4f6474] sm:text-[0.96rem]">
                L’enjeu n’est pas de parler plus fort, mais de rendre les bons sujets plus lisibles au bon moment.
              </p>
            </div>
          </div>
        </div>

        <div className="flex h-full flex-col justify-between bg-[linear-gradient(180deg,#10263a_0%,#16324A_100%)] px-6 py-6 text-white sm:px-8 sm:py-8 lg:px-10 lg:py-10">
          <div>
            <p className="text-[0.72rem] font-semibold uppercase tracking-[0.24em] text-white/72">Newsletter</p>
            <h2 className="mt-4 max-w-[12ch] font-serif text-[2rem] leading-[0.98] text-white sm:text-[2.45rem]">
              {content.title}
            </h2>
            <p className="mt-5 max-w-[32rem] text-sm leading-7 text-[#d7e7f3] sm:text-[0.98rem]">
              {content.description}
            </p>

            <div className="mt-7 grid gap-3">
              {cues.map((item) => (
                <CueCard item={item} key={item.title} />
              ))}
            </div>
          </div>

          <div className="mt-8 border-t border-white/10 pt-6">
            <p className="text-[0.72rem] font-semibold uppercase tracking-[0.22em] text-white/60">Suivre l’institut</p>
            <p className="mt-3 max-w-[34rem] text-sm leading-7 text-white/76">
              Retrouver les nouvelles publications et les prochains rendez-vous dès qu’ils comptent, sans détour inutile.
            </p>
            <div className="mt-6 flex flex-wrap items-center gap-3">
              <Button to="/reports" variant="secondary">
                Voir les publications
              </Button>
              <Link className="inline-flex items-center gap-2 text-sm font-semibold text-white transition hover:text-white/76" to="/events">
                Consulter l’agenda
                <ArrowLongRightIcon className="h-5 w-5" />
              </Link>
            </div>
          </div>
        </div>
      </div>
    </section>
  )
}
