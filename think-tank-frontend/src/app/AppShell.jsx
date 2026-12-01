import { useState } from 'react'
import { Outlet } from 'react-router-dom'
import SiteFooter from '@/components/layout/SiteFooter'
import SiteHeader from '@/components/layout/SiteHeader'
import AssistantDrawer from '@/features/assistant/components/AssistantDrawer'
import AssistantLauncher from '@/features/assistant/components/AssistantLauncher'

export default function AppShell() {
  const [isAssistantOpen, setIsAssistantOpen] = useState(false)

  return (
    <div className="min-h-screen bg-paper">
      <SiteHeader />
      <main>
        <Outlet />
      </main>
      <SiteFooter />
      <AssistantLauncher onClick={function () {
        setIsAssistantOpen(true)
      }} />
      <AssistantDrawer
        onClose={function () {
          setIsAssistantOpen(false)
        }}
        open={isAssistantOpen}
      />
    </div>
  )
}
