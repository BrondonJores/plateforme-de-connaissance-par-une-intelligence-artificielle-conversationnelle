import { cn } from '@/lib/cn'

const toneClasses = {
  blue: 'premium-panel premium-panel-blue',
  white: 'premium-panel premium-panel-soft',
  dark: 'premium-panel premium-panel-dark text-white',
}

export default function SidebarPanel({ eyebrow, title, children, tone = 'white', className }) {
  return (
    <section className={cn('overflow-hidden p-6 sm:p-7', toneClasses[tone] ?? toneClasses.white, className)}>
      {eyebrow ? (
        <p className={cn('text-[0.68rem] font-semibold uppercase tracking-[0.28em]', tone === 'dark' ? 'text-[#aecadf]' : 'text-[#2E5D86]')}>
          {eyebrow}
        </p>
      ) : null}
      {title ? (
        <h2 className={cn('mt-3 max-w-[18ch] font-serif text-[1.9rem] leading-[1.05]', tone === 'dark' ? 'text-white' : 'text-[#16324A]')}>
          {title}
        </h2>
      ) : null}
      <div className={cn('mt-5 text-sm leading-7', tone === 'dark' ? 'text-[#d9e6f2]' : 'text-[#4f6474]')}>{children}</div>
    </section>
  )
}
