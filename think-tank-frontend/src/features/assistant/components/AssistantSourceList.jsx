import { ArrowTopRightOnSquareIcon } from '@heroicons/react/24/outline'

function isSafeHttpUrl(url) {
  return typeof url === 'string' && /^https?:\/\//i.test(url.trim())
}

export default function AssistantSourceList(props) {
  const sources = Array.isArray(props.sources)
    ? props.sources.filter(function (source) {
        return source && isSafeHttpUrl(source.url)
      })
    : []

  if (sources.length === 0) {
    return null
  }

  return (
    <div className="mt-4 rounded-[1.25rem] border border-[#d7e2ec] bg-[#f8fbfe] p-3 sm:p-4">
      <div className="flex items-center justify-between gap-3">
        <p className="text-[0.68rem] font-semibold uppercase tracking-[0.22em] text-[#31536F]">Sources</p>
        <p className="text-xs text-[#687784]">{sources.length} référence(s)</p>
      </div>

      <div className="mt-3 grid gap-3">
        {sources.map(function (source, index) {
          return (
            <a
              className="rounded-[1rem] border border-[#d7e2ec] bg-white px-3 py-3 transition hover:border-[#b8cde0] hover:shadow-[0_12px_24px_rgba(22,50,74,0.06)]"
              href={source.url}
              key={source.url || source.title || index}
              rel="noreferrer"
              target="_blank"
            >
              <div className="flex items-start justify-between gap-3">
                <div>
                  <p className="text-sm font-semibold leading-6 text-[#16324A]">{source.title || source.domain || 'Source externe'}</p>
                  <p className="mt-1 text-xs font-medium uppercase tracking-[0.16em] text-[#5f6b76]">{source.domain || 'Lien externe'}</p>
                </div>
                <ArrowTopRightOnSquareIcon className="mt-0.5 h-4 w-4 flex-none text-[#31536F]" />
              </div>
              {source.snippet ? <p className="mt-2 text-sm leading-6 text-[#4f6474]">{source.snippet}</p> : null}
            </a>
          )
        })}
      </div>
    </div>
  )
}
