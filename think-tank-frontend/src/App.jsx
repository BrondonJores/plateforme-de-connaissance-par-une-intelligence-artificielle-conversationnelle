import { BrowserRouter, useRoutes } from 'react-router-dom'
import { AuthProvider } from '@/features/auth/AuthContext'
import { appRoutes } from '@/app/routes'

function AppRoutes() {
  return useRoutes(appRoutes)
}

export default function App() {
  return (
    <BrowserRouter>
      <AuthProvider>
        <AppRoutes />
      </AuthProvider>
    </BrowserRouter>
  )
}
