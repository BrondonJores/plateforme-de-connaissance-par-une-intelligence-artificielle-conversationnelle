export default function PageState({ title, description, tone = 'default' }) {
  const toneClass = tone === 'error'
    ? 'border-[#d9b6b6] bg-[#fff4f4]'
    : 'border-[#c9daec] bg-[#eef5fb]'

  const titleClass = tone === 'error' ? 'text-[#7b1f1f]' : 'text-[#16324A]'
  const descriptionClass = tone === 'error' ? 'text-[#8b4040]' : 'text-[#4f6474]'

  return (
    <div className={`border p-6 sm:p-8 ${toneClass}`}>
      <h3 className={`font-serif text-2xl leading-tight ${titleClass}`}>{title}</h3>
      <p className={`mt-3 max-w-2xl text-sm leading-7 ${descriptionClass}`}>{description}</p>
    </div>
  )
}