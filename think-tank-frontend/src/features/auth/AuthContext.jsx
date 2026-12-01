/* eslint-disable react-refresh/only-export-components */
import { createContext, useEffect, useState } from 'react'
import { clearStoredAuthSession, getStoredAuthSession, setStoredAuthSession } from '@/features/auth/authStorage'
import { getCurrentUser, loginUser, logoutUser, registerUser, updatePassword as savePassword, updateProfile as saveProfile } from '@/features/auth/authService'

export const AuthContext = createContext(null)

export function AuthProvider({ children }) {
  const initialSession = getStoredAuthSession()
  const [token, setToken] = useState(initialSession?.token ?? null)
  const [user, setUser] = useState(initialSession?.user ?? null)
  const [status, setStatus] = useState(initialSession?.token ? 'loading' : 'anonymous')

  useEffect(() => {
    if (!token) {
      setStatus('anonymous')
      return
    }

    let isCancelled = false
    const controller = new AbortController()

    getCurrentUser(controller.signal)
      .then((nextUser) => {
        if (isCancelled) {
          return
        }

        setUser(nextUser)
        setStoredAuthSession({ token, user: nextUser })
        setStatus('authenticated')
      })
      .catch(() => {
        if (isCancelled) {
          return
        }

        clearStoredAuthSession()
        setToken(null)
        setUser(null)
        setStatus('anonymous')
      })

    return () => {
      isCancelled = true
      controller.abort()
    }
  }, [token])

  async function login(credentials) {
    const session = await loginUser(credentials)
    setToken(session.token)
    setUser(session.user)
    setStoredAuthSession(session)
    setStatus('authenticated')
    return session.user
  }

  async function register(data) {
    const session = await registerUser(data)
    setToken(session.token)
    setUser(session.user)
    setStoredAuthSession(session)
    setStatus('authenticated')
    return session.user
  }

  async function logout() {
    try {
      if (token) {
        await logoutUser()
      }
    } catch {
      return null
    } finally {
      clearStoredAuthSession()
      setToken(null)
      setUser(null)
      setStatus('anonymous')
    }
  }

  async function refreshUser() {
    if (!token) {
      return null
    }

    const nextUser = await getCurrentUser()
    setUser(nextUser)
    setStoredAuthSession({ token, user: nextUser })
    setStatus('authenticated')
    return nextUser
  }

  async function updateProfile(data) {
    const result = await saveProfile(data)
    setUser(result.user)
    setStoredAuthSession({ token, user: result.user })
    return result
  }

  async function updatePassword(data) {
    return savePassword(data)
  }

  const value = {
    token,
    user,
    status,
    isAuthenticated: status === 'authenticated',
    isLoading: status === 'loading',
    login,
    register,
    logout,
    refreshUser,
    updateProfile,
    updatePassword,
  }

  return <AuthContext.Provider value={value}>{children}</AuthContext.Provider>
}
