import { BookmarkSquareIcon, ChatBubbleLeftRightIcon } from '@heroicons/react/24/outline'
import Button from '@/components/ui/Button'
import SidebarPanel from '@/components/ui/SidebarPanel'
import { buildAssistantLink } from '@/features/assistant/assistantLinks'

export default function AssistantContextCard(props) {
  const link = buildAssistantLink(props.seed)

  return (
    <SidebarPanel eyebrow="Nora" title={props.title} tone="blue">
      <div className="space-y-4">
        <p>{props.description}</p>
        <div className="rounded-[1.25rem] border border-white/70 bg-white/78 px-4 py-4 text-sm leading-7 text-[#4f6474] shadow-[0_12px_24px_rgba(22,50,74,0.05)]">
          <p className="inline-flex items-center gap-2 font-medium text-[#16324A]">
            <BookmarkSquareIcon className="h-4 w-4 text-[#2E5D86]" />
            Point d'entrée Nora
          </p>
          <p className="mt-2">Ouvre directement Nora sur une conversation contextualisée depuis cette ressource ou cette rubrique.</p>
        </div>
        <Button className="w-full justify-center" state={link.state} to={link.to} variant="primary">
          <ChatBubbleLeftRightIcon className="h-4 w-4" />
          {props.ctaLabel}
        </Button>
      </div>
    </SidebarPanel>
  )
}
