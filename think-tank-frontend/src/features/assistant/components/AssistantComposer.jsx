import Button from '@/components/ui/Button'

export default function AssistantComposer(props) {
  const disabled = props.disabled
  const inputValue = props.inputValue
  const onChange = props.onChange
  const onSubmit = props.onSubmit
  const onStop = props.onStop
  const status = props.status

  function handleKeyDown(event) {
    if (event.key === 'Enter' && !event.shiftKey) {
      event.preventDefault()
      onSubmit()
    }
  }

  return (
    <div className="border-t border-[#d7e2ec] bg-[linear-gradient(180deg,rgba(251,253,255,0.96),rgba(240,246,251,0.9))] p-4 sm:p-5">
      <div className="rounded-[1.7rem] border border-[#d7e2ec] bg-white/92 p-3 shadow-[0_16px_34px_rgba(22,50,74,0.06)]">
        <textarea
          className="min-h-[120px] w-full resize-none border-0 bg-transparent px-1 text-sm leading-7 text-[#16324A] outline-none placeholder:text-[#7a8894]"
          disabled={disabled}
          onChange={function (event) {
            onChange(event.target.value)
          }}
          onKeyDown={handleKeyDown}
          placeholder="Pose une question, demande un résumé, ou explore un sujet suivi par l’institut."
          value={inputValue}
        />
        <div className="mt-3 flex flex-col gap-3 border-t border-[#eef4f8] pt-3 sm:flex-row sm:items-center sm:justify-between">
          <p className="text-xs leading-6 text-[#687784]">
            Entrée pour envoyer, majuscule + entrée pour aller à la ligne.
          </p>
          <div className="flex flex-wrap items-center gap-2">
            {status === 'streaming' ? (
              <Button className="min-w-[120px]" onClick={onStop} variant="secondary">
                Arrêter
              </Button>
            ) : null}
            <Button className="min-w-[120px]" disabled={disabled || !inputValue.trim()} onClick={onSubmit}>
              {status === 'streaming' ? 'Réponse en cours…' : 'Envoyer'}
            </Button>
          </div>
        </div>
      </div>
    </div>
  )
}
