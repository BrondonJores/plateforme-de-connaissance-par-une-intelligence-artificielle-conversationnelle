import Button from '@/components/ui/Button'

export default function PaginationControls({ meta, onPageChange }) {
  const hasPreviousPage = meta.currentPage > 1
  const hasNextPage = meta.currentPage < meta.lastPage

  if (meta.lastPage <= 1) {
    return null
  }

  return (
    <div className="mt-10 flex flex-wrap items-center justify-between gap-4 border-t border-[#d7e2ec] pt-6">
      <p className="text-sm text-[#5f6b76]">
        Page {meta.currentPage} sur {meta.lastPage} • {meta.total} résultat(s)
      </p>

      <div className="flex items-center gap-3">
        <Button disabled={!hasPreviousPage} onClick={() => onPageChange(meta.currentPage - 1)} variant="secondary">
          Précédent
        </Button>
        <Button disabled={!hasNextPage} onClick={() => onPageChange(meta.currentPage + 1)}>
          Suivant
        </Button>
      </div>
    </div>
  )
}