import AppShell from '@/app/AppShell'
import AccountPage from '@/pages/AccountPage'
import AssistantPage from '@/pages/AssistantPage'
import EventDetailPage from '@/pages/EventDetailPage'
import EventsPage from '@/pages/EventsPage'
import ExpertDetailPage from '@/pages/ExpertDetailPage'
import ExpertsPage from '@/pages/ExpertsPage'
import ForumPage from '@/pages/ForumPage'
import ForumTopicDetailPage from '@/pages/ForumTopicDetailPage'
import HomePage from '@/pages/HomePage'
import LoginPage from '@/pages/LoginPage'
import PollsPage from '@/pages/PollsPage'
import ProjectDetailPage from '@/pages/ProjectDetailPage'
import ProjectsPage from '@/pages/ProjectsPage'
import PublicationDetailPage from '@/pages/PublicationDetailPage'
import RegisterPage from '@/pages/RegisterPage'
import ReportsPage from '@/pages/ReportsPage'
import SearchPage from '@/pages/SearchPage'
import SimpleContentPage from '@/pages/SimpleContentPage'

export const appRoutes = [
  {
    path: '/',
    element: <AppShell />,
    children: [
      { index: true, element: <HomePage /> },
      { path: 'assistant', element: <AssistantPage /> },
      { path: 'reports', element: <ReportsPage /> },
      { path: 'reports/:slug', element: <PublicationDetailPage /> },
      { path: 'experts', element: <ExpertsPage /> },
      { path: 'experts/:expertId', element: <ExpertDetailPage /> },
      { path: 'events', element: <EventsPage /> },
      { path: 'events/:eventId', element: <EventDetailPage /> },
      { path: 'projects', element: <ProjectsPage /> },
      { path: 'projects/:projectId', element: <ProjectDetailPage /> },
      { path: 'polls', element: <PollsPage /> },
      { path: 'forum', element: <ForumPage /> },
      { path: 'forum/:topicId', element: <ForumTopicDetailPage /> },
      { path: 'search', element: <SearchPage /> },
      { path: 'login', element: <LoginPage /> },
      { path: 'register', element: <RegisterPage /> },
      { path: 'account', element: <AccountPage /> },
      { path: 'about', element: <SimpleContentPage pageKey="about" /> },
    ],
  },
]
