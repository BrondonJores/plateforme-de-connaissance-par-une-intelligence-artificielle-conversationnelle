import { ArrowUpRightIcon, ChatBubbleLeftRightIcon, MagnifyingGlassIcon } from '@heroicons/react/24/outline'
import { Link } from 'react-router-dom'
import { footerColumns, footerQuickLinks } from '@/data/navigation'

function FooterLink({ item }) {
  return (
    <Link
      className="inline-flex items-center justify-between gap-3 rounded-[1rem] border border-white/10 bg-white/6 px-4 py-3 text-sm text-[#d9e6f2] transition hover:bg-white/12 hover:text-white"
      state={item.state}
      to={item.to}
    >
      <span>{item.label}</span>
      <ArrowUpRightIcon className="h-4 w-4" />
    </Link>
  )
}

export default function SiteFooter() {
  const year = new Date().getFullYear()

  return (
    <footer className="border-t border-[#224b6c] bg-[#10263a] text-white">
      <div className="section-shell grid gap-10 py-12 lg:grid-cols-[1.2fr_0.75fr_0.75fr_0.75fr] lg:py-14">
        <div>
          <p className="text-[0.72rem] font-semibold uppercase tracking-[0.28em] text-[#9fc2dd]">
            Think Tank Afrique · Méditerranée
          </p>
          <h3 className="mt-4 max-w-[18ch] font-serif text-[1.9rem] leading-[1.02] text-white sm:text-[2.3rem]">
            Un site public pour lire, suivre et prolonger les travaux sans bruit inutile.
          </h3>
          <p className="mt-4 max-w-[34rem] text-sm leading-7 text-[#d9e6f2] sm:text-[0.98rem]">
            Le header porte maintenant les parcours principaux. Le footer garde seulement les repères utiles pour revenir à la recherche, à Nora et aux grandes entrées du site.
          </p>
          <div className="mt-6 flex flex-wrap items-center gap-3">
            {footerQuickLinks.map((item) => {
              const Icon = item.to === '/search' ? MagnifyingGlassIcon : ChatBubbleLeftRightIcon

              return (
                <Link
                  className="inline-flex items-center gap-2 rounded-full border border-white/12 bg-white/10 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-white/16 hover:text-white"
                  key={item.to}
                  state={item.state}
                  to={item.to}
                >
                  <Icon className="h-5 w-5" />
                  {item.label}
                </Link>
              )
            })}
          </div>
        </div>

        {footerColumns.map((column) => (
          <div key={column.title}>
            <p className="text-[0.72rem] font-semibold uppercase tracking-[0.22em] text-[#9fc2dd]">{column.title}</p>
            <div className="mt-4 grid gap-3">
              {column.links.map((item) => (
                <FooterLink item={item} key={item.to} />
              ))}
            </div>
          </div>
        ))}
      </div>

      <div className="border-t border-white/10">
        <div className="section-shell flex flex-col gap-2 py-4 text-xs text-[#b7cedf] sm:flex-row sm:items-center sm:justify-between">
          <p>© {year} Think Tank Afrique · Méditerranée</p>
          <p>Une plateforme publique consacrée à la recherche, au débat et à la circulation des idées.</p>
        </div>
      </div>
    </footer>
  )
}
