import { cn } from '@/lib/cn'

export default function ContentMeta({ type, date, format, tone = 'default' }) {
  const items = [type, date, format].filter(Boolean)
  const itemClassName =
    tone === 'inverse'
      ? 'border border-white/18 bg-white/12 text-[#e4eef6]'
      : 'border border-[#d7e2ec] bg-white/82 text-[#31536F]'

  return (
    <div className="flex flex-wrap gap-2 text-[0.68rem] font-semibold uppercase tracking-[0.18em]">
      {items.map((item) => (
        <span key={item} className={cn('inline-flex items-center rounded-full px-3 py-1.5 backdrop-blur-sm', itemClassName)}>
          {item}
        </span>
      ))}
    </div>
  )
}
