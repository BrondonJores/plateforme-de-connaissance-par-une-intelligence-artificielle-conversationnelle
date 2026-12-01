import { ChatBubbleLeftRightIcon } from '@heroicons/react/24/outline'
import { Link } from 'react-router-dom'
import { cn } from '@/lib/cn'
import { buildAssistantLink } from '@/features/assistant/assistantLinks'

export default function AssistantInlinePromptLink(props) {
  const link = buildAssistantLink(props.seed)

  return (
    <Link
      className={cn("inline-flex items-center gap-2 rounded-full border border-[#d7e2ec] bg-white/84 px-3 py-2 text-sm font-semibold text-[#31536F] shadow-[0_10px_24px_rgba(22,50,74,0.06)] transition hover:-translate-y-[1px] hover:border-[#b9cedf] hover:text-[#16324A]", props.className)}
      state={link.state}
      to={link.to}
    >
      <ChatBubbleLeftRightIcon className="h-4 w-4" />
      {props.label}
    </Link>
  )
}
