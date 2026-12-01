import { Link } from 'react-router-dom'
import {
  ArrowLongRightIcon,
  ClockIcon,
  DocumentTextIcon,
  BookmarkIcon,
} from '@heroicons/react/24/outline'
import ContentMeta from '@/components/ui/ContentMeta'
import Button from '@/components/ui/Button'
import { pageMedia } from '@/data/pageMedia'
import { formatDisplayDate } from '@/lib/formatters'

const featureVisual = pageMedia.home.latest.feature
const listVisuals = pageMedia.home.latest.list

const railMeta = [
  { label: 'Lecture rapide', icon: DocumentTextIcon },
  { label: 'Autre angle', icon: ClockIcon },
  { label: 'À suivre', icon: BookmarkIcon },
]

function buildTarget(item) {
  return item?.slug ? '/reports/' + item.slug : '/reports'
}

function RecentRailCard({ item, visual, meta }) {
  if (!item) {
    return null
  }

  const Icon = meta.icon
  const target = buildTarget(item)

  return (
    <article className="grid overflow-hidden bg-white lg:grid-cols-[0.38fr_0.62fr]">
      <div className="relative min-h-[15rem] overflow-hidden bg-[#dce8f1] lg:min-h-0">
        <img alt={item.title} className="h-full w-full object-cover" src={visual} />
        <div className="absolute inset-0 bg-[linear-gradient(180deg,rgba(9,18,29,0.06)_0%,rgba(9,18,29,0.2)_100%)]" />
      </div>

      <div className="flex h-full flex-col justify-between px-6 py-5 sm:px-7 sm:py-6 lg:px-8">
        <div>
          <div className="inline-flex items-center gap-2 rounded-full border border-[#d7e2ec] bg-[#eef5fb] px-3 py-1 text-[0.68rem] font-semibold uppercase tracking-[0.22em] text-[#2E5D86]">
            <Icon className="h-4 w-4" />
            {meta.label}
          </div>
          <div className="mt-4">
            <ContentMeta date={formatDisplayDate(item.date)} format={item.format} type={item.type} />
          </div>
          <h3 className="mt-4 max-w-[22ch] font-serif text-[1.4rem] leading-[1.04] text-[#16324A] sm:text-[1.62rem]">
            <Link className="transition hover:text-[#2E5D86]" to={target}>
              {item.title}
            </Link>
          </h3>
          <p className="mt-3 text-sm leading-7 text-[#4f6474] sm:text-[0.96rem]">{item.summary}</p>
        </div>

        <div className="mt-5 border-t border-[#d7e2ec] pt-4">
          <Link className="inline-flex items-center gap-2 text-sm font-semibold text-[#16324A] transition hover:text-[#2E5D86]" to={target}>
            Ouvrir
            <ArrowLongRightIcon className="h-5 w-5" />
          </Link>
        </div>
      </div>
    </article>
  )
}

export default function LatestWorkSection({ items }) {
  if (!items?.length) {
    return null
  }

  const [lead, ...restItems] = items
  const trail = restItems.slice(0, 3)
  const leadTarget = buildTarget(lead)

  return (
    <>
      <section className="section-shell home-section-auto soft-reveal border-b border-[#d7e2ec] py-0">
        <div className="premium-panel premium-panel-soft grid overflow-hidden rounded-none border-0 lg:grid-cols-[0.4fr_0.6fr]">
          <div className="flex h-full flex-col justify-between bg-[linear-gradient(180deg,#10263a_0%,#16324A_100%)] px-6 py-6 text-white sm:px-8 sm:py-8 lg:px-10 lg:py-10">
            <div>
              <p className="text-[0.72rem] font-semibold uppercase tracking-[0.24em] text-white/72">Travaux récents</p>
              <h2 className="mt-4 max-w-[11ch] font-serif text-[2rem] leading-[0.98] text-white sm:text-[2.45rem]">
                Ce que nous publions quand les débats s’ouvrent vraiment.
              </h2>
              <p className="mt-5 max-w-[34rem] text-sm leading-7 text-[#d7e7f3] sm:text-[0.98rem]">
                Analyses, notes et prises de parole récentes pour suivre le rythme réel de l’institut sans perdre de vue l’essentiel.
              </p>
            </div>

            <div className="mt-8 rounded-[1.6rem] border border-white/12 bg-[rgba(244,248,251,0.1)] p-5 text-white shadow-[0_22px_50px_rgba(4,10,18,0.2)] backdrop-blur-xl sm:p-6">
              <p className="text-[0.72rem] font-semibold uppercase tracking-[0.24em] text-white/72">Fil de lecture</p>
              <ul className="mt-4 grid gap-3 text-sm leading-7 text-white/84">
                <li className="rounded-[1rem] border border-white/10 bg-[rgba(244,248,251,0.1)] px-4 py-3">Une publication centrale pour donner le ton de la séquence.</li>
                <li className="rounded-[1rem] border border-white/10 bg-[rgba(244,248,251,0.1)] px-4 py-3">Des prolongements immédiats pour ouvrir d’autres angles sans casser le rythme.</li>
              </ul>
              <div className="mt-6 flex flex-wrap items-center gap-3">
                <Button to="/reports" variant="secondary">
                  Parcourir les travaux
                </Button>
              </div>
            </div>
          </div>

          <article className="relative min-h-[28rem] overflow-hidden bg-[#dce8f1] lg:min-h-[35rem]">
            <img alt={lead.title} className="h-full w-full object-cover" src={featureVisual} />
            <div className="absolute inset-0 bg-[linear-gradient(180deg,rgba(9,18,29,0.16)_0%,rgba(9,18,29,0.44)_52%,rgba(9,18,29,0.8)_100%)]" />
            <div className="absolute inset-0 bg-[linear-gradient(90deg,rgba(9,18,29,0.26)_0%,rgba(9,18,29,0.08)_56%,rgba(9,18,29,0.14)_100%)]" />

            <div className="relative z-10 flex h-full flex-col justify-between p-6 text-white sm:p-8 lg:p-10">
              <div className="flex items-start justify-between gap-4">
                <div className="rounded-full border border-white/18 bg-white/10 px-3 py-1 text-[0.68rem] font-semibold uppercase tracking-[0.24em] text-white/90 backdrop-blur-md">
                  Repère du moment
                </div>
                <ContentMeta date={formatDisplayDate(lead.date)} format={lead.format} tone="inverse" type={lead.type} />
              </div>

              <div className="max-w-[30rem] rounded-[1.8rem] border border-white/12 bg-[rgba(7,18,30,0.5)] p-6 shadow-[0_24px_54px_rgba(4,10,18,0.24)] backdrop-blur-xl sm:p-7 lg:p-8">
                <h3 className="font-serif text-[2rem] leading-[0.96] text-white sm:text-[2.45rem] lg:text-[2.9rem]">
                  <Link className="transition hover:text-white/84" to={leadTarget}>
                    {lead.title}
                  </Link>
                </h3>
                <p className="mt-5 text-sm leading-7 text-white/84 sm:text-[0.98rem]">{lead.summary}</p>
                <Link className="mt-6 inline-flex items-center gap-3 rounded-full border border-white/16 bg-white/10 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-white/16" to={leadTarget}>
                  Lire ce travail
                  <ArrowLongRightIcon className="h-5 w-5" />
                </Link>
              </div>
            </div>
          </article>
        </div>
      </section>

      {trail.length ? (
        <section className="section-shell home-section-auto soft-reveal border-b border-[#d7e2ec] py-0">
          <div className="premium-panel premium-panel-soft overflow-hidden rounded-none border-0 bg-[#d7e2ec] p-0">
            <div className="grid gap-px bg-[#d7e2ec] lg:grid-cols-3">
              {trail.map((item, index) => (
                <RecentRailCard
                  item={item}
                  key={item.title}
                  meta={railMeta[index % railMeta.length]}
                  visual={listVisuals[index % listVisuals.length]}
                />
              ))}
            </div>
          </div>
        </section>
      ) : null}
    </>
  )
}
