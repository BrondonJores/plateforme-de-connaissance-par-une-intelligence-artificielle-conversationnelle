export default function SectionIntro({ eyebrow, title, description, align = 'left' }) {
  return (
    <div className={align === 'center' ? 'mx-auto max-w-3xl text-center' : 'max-w-3xl'}>
      <p className="kicker">{eyebrow}</p>
      <h2 className="mt-3 font-serif text-3xl leading-tight text-[#16324A] sm:text-4xl">{title}</h2>
      {description ? <p className="mt-4 text-base leading-8 text-[#4F6474] sm:text-lg">{description}</p> : null}
    </div>
  )
}