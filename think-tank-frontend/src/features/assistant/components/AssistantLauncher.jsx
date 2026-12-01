import { ChatBubbleLeftRightIcon } from '@heroicons/react/24/outline'

export default function AssistantLauncher(props) {
  return (
    <button
      aria-label="Ouvrir Nora"
      className="fixed bottom-5 right-5 z-40 inline-flex h-15 w-15 items-center justify-center rounded-full bg-[#16324A] text-white shadow-[0_16px_36px_rgba(22,50,74,0.28)] transition hover:bg-[#214A6C]"
      onClick={props.onClick}
      type="button"
    >
      <ChatBubbleLeftRightIcon className="h-7 w-7" />
    </button>
  )
}
