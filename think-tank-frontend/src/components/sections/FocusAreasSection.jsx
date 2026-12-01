import { Link } from 'react-router-dom'
import {
  ArrowLongRightIcon,
  BanknotesIcon,
  BoltIcon,
  CpuChipIcon,
  GlobeEuropeAfricaIcon,
} from '@heroicons/react/24/outline'

const sectionVisual = '/images/think-tank/briefing-room.jpg'

const programmeMeta = [
  {
    image: '/images/think-tank/casablanca-container-ship.jpg',
    eyebrow: 'Programme 01',
    icon: BanknotesIcon,
    accent: 'bg-[rgba(27,58,86,0.78)] text-white border-white/16',
    tone: 'bg-[linear-gradient(180deg,rgba(8,24,39,0.14)_0%,rgba(8,24,39,0.5)_60%,rgba(8,24,39,0.82)_100%)]',
  },
  {
    image: '/images/think-tank/tarfaya-wind-farm.jpg',
    eyebrow: 'Programme 02',
    icon: BoltIcon,
    accent: 'bg-[rgba(20,72,74,0.78)] text-white border-white/16',
    tone: 'bg-[linear-gradient(180deg,rgba(8,39,36,0.12)_0%,rgba(8,39,36,0.46)_60%,rgba(8,39,36,0.8)_100%)]',
  },
  {
    image: '/images/think-tank/server-room.jpg',
    eyebrow: 'Programme 03',
    icon: CpuChipIcon,
    accent: 'bg-[rgba(58,45,86,0.8)] text-white border-white/16',
    tone: 'bg-[linear-gradient(180deg,rgba(20,18,45,0.12)_0%,rgba(20,18,45,0.5)_60%,rgba(20,18,45,0.82)_100%)]',
  },
  {
    image: '/images/think-tank/conference-hall.jpg',
    eyebrow: 'Programme 04',
    icon: GlobeEuropeAfricaIcon,
    accent: 'bg-[rgba(88,59,28,0.8)] text-white border-white/16',
    tone: 'bg-[linear-gradient(180deg,rgba(49,33,12,0.12)_0%,rgba(49,33,12,0.44)_60%,rgba(49,33,12,0.78)_100%)]',
  },
]

function buildSearchTarget(item) {
  return `/search?q=${encodeURIComponent(item.title)}`
}

function ProgrammeCard({ item, meta }) {
  const Icon = meta.icon
  const target = buildSearchTarget(item)

  return (
    <article className="group relative h-full overflow-hidden bg-[#dce8f1]">
      <img alt={item.title} className="absolute inset-0 h-full w-full object-cover" src={meta.image} />
      <div className={'absolute inset-0 ' + meta.tone} />
      <div className="absolute inset-0 bg-[linear-gradient(90deg,rgba(7,18,30,0.64)_0%,rgba(7,18,30,0.24)_46%,rgba(7,18,30,0.08)_100%)]" />

      <div className="relative z-10 flex h-full flex-col justify-between p-3 text-white sm:p-4 lg:p-4">
        <div className="flex items-start justify-between gap-4">
          <div className={'inline-flex items-center rounded-full border px-2 py-0.5 text-[0.54rem] font-semibold uppercase tracking-[0.12em] backdrop-blur-md ' + meta.accent}>
            {meta.eyebrow}
          </div>
          <div className="flex h-9 w-9 items-center justify-center rounded-full border border-white/12 bg-white/10 text-white shadow-[0_14px_24px_rgba(4,10,18,0.18)]">
            <Icon className="h-5 w-5" />
          </div>
        </div>

        <div className="w-[min(22rem,calc(100%-1rem))] max-w-[22rem] rounded-[1.1rem] border border-white/12 bg-[rgba(7,18,30,0.4)] p-3 shadow-[0_14px_28px_rgba(4,10,18,0.16)] backdrop-blur-xl sm:p-3.5">
          <h3 className="w-full text-pretty font-serif text-[0.98rem] leading-[1.08] text-white sm:text-[1.14rem]">
            {item.title}
          </h3>
          <p className="mt-2.5 w-full text-[0.76rem] leading-[1.4] text-white/76 text-pretty">{item.summary}</p>
          <ul className="mt-3 flex flex-wrap gap-1.5 text-[0.72rem] text-white/82">
            {item.links.slice(0, 2).map((link) => (
              <li key={link} className="rounded-full border border-white/10 bg-white/8 px-2.5 py-1">
                {link}
              </li>
            ))}
          </ul>
          <Link className="mt-3 inline-flex items-center gap-1.5 text-[0.8rem] font-semibold text-white transition hover:text-white/76" to={target}>
            Explorer ce programme
            <ArrowLongRightIcon className="h-5 w-5" />
          </Link>
        </div>
      </div>
    </article>
  )
}

export default function FocusAreasSection({ items }) {
  if (!items?.length) {
    return null
  }

  return (
    <>
      <section className="section-shell soft-reveal border-b border-[#d7e2ec] py-0">
        <div className="premium-panel premium-panel-soft grid h-full overflow-hidden rounded-none border-0 p-0 lg:grid-cols-[0.38fr_0.62fr]">
          <div className="flex h-full flex-col justify-between bg-[linear-gradient(180deg,#10263a_0%,#16324A_100%)] px-6 py-6 text-white sm:px-8 sm:py-8 lg:px-10 lg:py-10">
            <div>
              <p className="text-[0.72rem] font-semibold uppercase tracking-[0.24em] text-white/72">Programmes</p>
              <h2 className="mt-4 max-w-[11ch] font-serif text-[2rem] leading-[0.98] text-white sm:text-[2.4rem]">
                Quatre programmes pour lire la région dans la durée.
              </h2>
              <p className="mt-5 max-w-sm text-sm leading-7 text-[#d7e7f3] sm:text-[0.98rem]">
                Chaque programme relie des publications, des experts et des rendez-vous autour d’un même champ de recherche.
              </p>
            </div>

            <div className="rounded-[1.6rem] border border-white/12 bg-[rgba(244,248,251,0.1)] p-5 text-white shadow-[0_22px_50px_rgba(4,10,18,0.2)] backdrop-blur-xl sm:p-6">
              <p className="text-[0.72rem] font-semibold uppercase tracking-[0.24em] text-white/72">Vue d’ensemble</p>
              <p className="mt-4 text-base leading-8 text-white/86">
                Une lecture organisée pour passer plus facilement d’un thème à une analyse, puis d’une analyse à un débat ou à un expert.
              </p>
            </div>
          </div>

          <div className="relative h-full overflow-hidden bg-[#dce8f1]">
            <img alt="Séance de travail et de briefing" className="h-full w-full object-cover" src={sectionVisual} />
            <div className="absolute inset-0 bg-[linear-gradient(180deg,rgba(8,18,29,0.08)_0%,rgba(8,18,29,0.22)_100%)]" />
            <div className="absolute inset-0 bg-[linear-gradient(90deg,rgba(8,18,29,0.14)_0%,rgba(8,18,29,0.04)_100%)]" />

            <div className="absolute bottom-0 left-0 right-0 p-6 sm:p-8 lg:p-10">
              <div className="max-w-[30rem] rounded-[1.8rem] border border-white/22 bg-[rgba(255,250,245,0.86)] p-6 text-[#16324A] shadow-[0_24px_54px_rgba(18,43,67,0.16)] backdrop-blur-xl sm:p-7 lg:p-8">
                <p className="text-[0.72rem] font-semibold uppercase tracking-[0.24em] text-[#2E5D86]">Architecture éditoriale</p>
                <h3 className="mt-4 max-w-[16ch] font-serif text-[1.55rem] leading-[1.05] sm:text-[1.95rem]">
                  Des parcours de lecture pensés pour relier les idées plutôt que les isoler.
                </h3>
                <p className="mt-4 text-sm leading-7 text-[#4f6474]">
                  Les programmes servent d’ancrage : ils donnent un cadre stable pour retrouver les analyses, les auteurs et les rendez-vous qui comptent.
                </p>
              </div>
            </div>
          </div>
        </div>
      </section>

      <section className="section-shell soft-reveal border-b border-[#d7e2ec] py-0">
        <div className="premium-panel premium-panel-soft grid h-full overflow-hidden rounded-none border-0 bg-[#d7e2ec] p-0 md:grid-cols-2 md:grid-rows-2">
          {items.map((item, index) => (
            <ProgrammeCard item={item} key={item.title} meta={programmeMeta[index % programmeMeta.length]} />
          ))}
        </div>
      </section>
    </>
  )
}