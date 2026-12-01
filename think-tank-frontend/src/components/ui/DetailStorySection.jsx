import { cn } from '@/lib/cn'

export default function DetailStorySection({
  introEyebrow,
  introTitle,
  introDescription,
  introItems = [],
  children,
  aside,
  className,
}) {
  return (
    <section className="bg-white py-0">
      <div className="w-full space-y-6 px-2 sm:px-3 lg:px-4">
        <div className="overflow-hidden border-y border-[#dce6ee] bg-white">
          <div className="grid gap-6 px-4 py-6 sm:px-6 sm:py-7 lg:px-8 xl:grid-cols-[minmax(0,1fr)_360px] xl:items-end">
            <div>
              {introEyebrow ? <p className="text-[0.72rem] font-semibold uppercase tracking-[0.24em] text-[#2E5D86]">{introEyebrow}</p> : null}
              {introTitle ? <h2 className="mt-4 max-w-[16ch] font-serif text-[2rem] leading-[0.96] text-[#16324A] sm:text-[2.45rem]">{introTitle}</h2> : null}
              {introDescription ? <p className="mt-5 max-w-[54rem] text-[1rem] leading-8 text-[#4f6474]">{introDescription}</p> : null}
            </div>

            {introItems.length ? (
              <div className="grid gap-3 sm:grid-cols-3 xl:grid-cols-1">
                {introItems.map((item) => (
                  <div className="rounded-[1.4rem] border border-[#d7e2ec] bg-[#f8fbfd] px-5 py-4" key={item.label}>
                    <p className="text-[0.68rem] font-semibold uppercase tracking-[0.22em] text-[#2E5D86]">{item.label}</p>
                    <p className="mt-3 text-sm font-semibold leading-6 text-[#16324A]">{item.value}</p>
                  </div>
                ))}
              </div>
            ) : null}
          </div>
        </div>

        <div className={cn('grid gap-6 xl:grid-cols-[minmax(0,1fr)_320px] xl:items-start', className)}>
          <div className="space-y-6">{children}</div>
          {aside ? <aside className="space-y-5 xl:sticky xl:top-6">{aside}</aside> : null}
        </div>
      </div>
    </section>
  )
}
