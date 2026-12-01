import AssistantWorkspace from '@/features/assistant/components/AssistantWorkspace'
import useAssistantConversation from '@/features/assistant/useAssistantConversation'

export default function AssistantDrawer(props) {
  const conversation = useAssistantConversation({})

  if (!props.open) {
    return null
  }

  return (
    <div className="fixed inset-0 z-50 flex justify-end bg-[rgba(15,23,35,0.36)] backdrop-blur-[2px]">
      <button aria-label="Fermer Nora" className="flex-1" onClick={props.onClose} type="button" />
      <div className="relative h-full w-full max-w-[720px] border-l border-[#d7e2ec] bg-[#f4f8fc] p-3 sm:p-4">
        <AssistantWorkspace
          compact
          conversation={conversation}
          description="Une interface de recherche assistée pour interroger rapidement les publications, les experts et l’agenda du site."
          eyebrow="Nora"
          onClose={props.onClose}
          showOpenPageLink
          title="Nora de recherche"
        />
      </div>
    </div>
  )
}
