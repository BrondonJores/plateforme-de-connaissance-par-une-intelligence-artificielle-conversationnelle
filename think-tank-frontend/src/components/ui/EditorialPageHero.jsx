import Button from '@/components/ui/Button'
import { cn } from '@/lib/cn'

export default function EditorialPageHero({
  eyebrow,
  title,
  description,
  actions = [],
  media,
  className,
}) {
  const backgroundImage = media?.type !== 'video' ? media?.src : media?.poster

  return (
    <section
      className={cn(
        'relative isolate min-h-screen overflow-hidden border-b border-[#d7e2ec] bg-[#08131f] bg-cover bg-center',
        className,
      )}
      style={backgroundImage ? { backgroundImage: `url(${backgroundImage})` } : undefined}
    >
      {media?.type === 'video' ? (
        <video autoPlay className="absolute inset-0 h-full w-full object-cover" loop muted playsInline poster={media.poster}>
          <source src={media.src} />
        </video>
      ) : null}
      <div className="absolute inset-0 bg-[linear-gradient(90deg,rgba(6,14,24,0.9)_0%,rgba(6,14,24,0.82)_38%,rgba(6,14,24,0.62)_66%,rgba(6,14,24,0.42)_100%)]" />
      <div className="absolute inset-0 bg-[linear-gradient(180deg,rgba(7,16,27,0.22)_0%,rgba(7,16,27,0.3)_100%)]" />

      <div className="section-shell relative flex h-screen items-center pt-24 pb-10 sm:pt-28 sm:pb-12 lg:pt-32 lg:pb-14">
        <div className="max-w-[36rem] rounded-[2rem] border border-white/10 bg-[rgba(5,12,21,0.64)] px-6 py-7 text-white shadow-[0_22px_56px_rgba(5,12,21,0.32)] backdrop-blur-lg sm:px-8 sm:py-8">
            {eyebrow ? <p className="text-[0.72rem] font-semibold uppercase tracking-[0.28em] text-white/64">{eyebrow}</p> : null}
            <h1 className="headline-balance mt-4 max-w-[10ch] font-serif text-[clamp(2.1rem,3.7vw,3.35rem)] leading-[0.94] text-white [text-shadow:0_10px_28px_rgba(0,0,0,0.35)]">
              {title}
            </h1>
            <p className="mt-4 max-w-[34rem] text-[0.92rem] leading-6 text-white/78 sm:text-[0.98rem] sm:leading-7">
              {description}
            </p>

            {actions.length ? (
              <div className="mt-7 flex flex-wrap gap-3">
                {actions.map((action) => (
                  <Button
                    className={action.variant === 'ghost'
                      ? 'border border-white/12 bg-white/10 text-white hover:border-white/24 hover:bg-white/16 hover:text-white'
                      : action.variant === 'secondary'
                        ? 'border border-white/14 bg-white text-[#16324A] shadow-none hover:bg-white/92'
                        : ''}
                    key={`${action.label}-${action.to ?? action.href ?? 'action'}`}
                    href={action.href}
                    to={action.to}
                    variant={action.variant ?? 'primary'}
                  >
                    {action.label}
                  </Button>
                ))}
              </div>
            ) : null}
        </div>
      </div>
    </section>
  )
}
