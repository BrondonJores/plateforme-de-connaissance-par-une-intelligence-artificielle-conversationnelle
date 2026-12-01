import { cn } from '@/lib/cn'

export default function PageSectionBand({
  eyebrow,
  title,
  description,
  aside,
  children,
  className,
  introClassName,
  contentClassName,
}) {
  return (
    <section className={cn('relative flex min-h-screen items-center overflow-hidden py-20 sm:py-24 lg:py-28', className)}>
      <div className="pointer-events-none absolute inset-x-0 top-0 h-px bg-[linear-gradient(90deg,transparent,rgba(46,93,134,0.22),transparent)]" />
      <div className="pointer-events-none absolute left-[-4rem] top-10 h-36 w-36 rounded-full bg-[radial-gradient(circle,rgba(231,240,247,0.9),transparent_72%)] blur-2xl" />
      <div className="pointer-events-none absolute right-[-3rem] top-16 h-44 w-44 rounded-full bg-[radial-gradient(circle,rgba(111,151,186,0.18),transparent_74%)] blur-3xl" />

      <div className="section-shell relative w-full">
        {(eyebrow || title || description || aside) ? (
          <div className={cn('mb-8 grid gap-6 xl:grid-cols-[minmax(0,1fr)_320px] xl:items-end', introClassName)}>
            <div className="max-w-4xl">
              {eyebrow ? <p className="kicker">{eyebrow}</p> : null}
              {title ? <h2 className="headline-balance mt-4 font-serif text-3xl leading-tight text-[#16324A] sm:text-4xl">{title}</h2> : null}
              {description ? <p className="mt-4 max-w-3xl text-base leading-8 text-[#4f6474] sm:text-[1.04rem]">{description}</p> : null}
            </div>
            {aside ? <div className="xl:justify-self-end">{aside}</div> : null}
          </div>
        ) : null}

        <div className={contentClassName}>{children}</div>
      </div>
    </section>
  )
}
