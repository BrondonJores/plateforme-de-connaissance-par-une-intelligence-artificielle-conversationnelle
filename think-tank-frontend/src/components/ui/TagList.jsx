export default function TagList({ items, tone = 'light' }) {
  const toneClass = tone === 'dark'
    ? 'bg-white/10 text-white ring-white/10'
    : 'bg-[#eef5fb] text-[#31536F] ring-[#c9daec]'

  return (
    <div className="flex flex-wrap gap-2">
      {items.map((item) => (
        <span key={item} className={`inline-flex items-center rounded-full px-3 py-1 text-xs font-medium ring-1 ${toneClass}`}>
          {item}
        </span>
      ))}
    </div>
  )
}