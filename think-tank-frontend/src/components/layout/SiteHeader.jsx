import { Bars3Icon, ChevronDownIcon, MagnifyingGlassIcon, XMarkIcon } from '@heroicons/react/24/outline'
import { useEffect, useRef, useState } from 'react'
import { Link, useLocation } from 'react-router-dom'
import { useAuth } from '@/features/auth/useAuth'
import { headerMenuGroups, primaryHeaderLinks } from '@/data/navigation'

function isActivePath(pathname, to) {
  if (to === '/') {
    return pathname === '/'
  }

  return pathname === to || pathname.startsWith(to + '/')
}

function desktopItemClass(active) {
  return active
    ? 'rounded-full bg-white px-4 py-2 text-sm font-semibold text-[#16324A] shadow-[0_12px_24px_rgba(5,12,21,0.18)]'
    : 'rounded-full px-4 py-2 text-sm font-semibold text-white/78 transition hover:bg-white/12 hover:text-white'
}

function mobileItemClass(active) {
  return active
    ? 'rounded-[1.2rem] bg-white px-4 py-3 text-sm font-semibold text-[#16324A]'
    : 'rounded-[1.2rem] bg-white/8 px-4 py-3 text-sm font-semibold text-white transition hover:bg-white/14'
}

export default function SiteHeader() {
  const auth = useAuth()
  const [isMobileMenuOpen, setIsMobileMenuOpen] = useState(false)
  const [openMenu, setOpenMenu] = useState(null)
  const location = useLocation()
  const headerRef = useRef(null)

  function closeMenus() {
    setIsMobileMenuOpen(false)
    setOpenMenu(null)
  }

  useEffect(() => {
    function handlePointerDown(event) {
      if (!headerRef.current?.contains(event.target)) {
        setOpenMenu(null)
      }
    }

    function handleKeyDown(event) {
      if (event.key === 'Escape') {
        closeMenus()
      }
    }

    document.addEventListener('mousedown', handlePointerDown)
    document.addEventListener('keydown', handleKeyDown)

    return () => {
      document.removeEventListener('mousedown', handlePointerDown)
      document.removeEventListener('keydown', handleKeyDown)
    }
  }, [])

  return (
    <header className="absolute inset-x-0 top-0 z-50 border-none bg-transparent" ref={headerRef}>
      <div className="section-shell pt-4 sm:pt-5">
        <div className="flex items-center justify-between gap-4 rounded-full border border-white/12 bg-[rgba(7,16,27,0.34)] px-4 py-3 shadow-[0_16px_34px_rgba(5,12,21,0.22)] backdrop-blur-xl sm:px-5 lg:px-6">
          <Link className="min-w-0" onClick={closeMenus} to="/">
            <p className="text-[0.68rem] font-semibold uppercase tracking-[0.34em] text-white/64">Think Tank</p>
            <p className="mt-1 truncate font-serif leading-none text-[1.2rem] text-white sm:text-[1.35rem]">Afrique · Méditerranée</p>
          </Link>

          <nav className="hidden items-center gap-1 xl:flex">
            {primaryHeaderLinks.map((item) => (
              <Link
                className={desktopItemClass(isActivePath(location.pathname, item.to))}
                key={item.to}
                onClick={() => setOpenMenu(null)}
                state={item.state}
                to={item.to}
              >
                {item.label}
              </Link>
            ))}

            {headerMenuGroups.map((group) => {
              const active = group.items.some((item) => isActivePath(location.pathname, item.to))
              const isOpen = openMenu === group.label

              return (
                <div className="relative" key={group.label}>
                  <button
                    aria-expanded={isOpen}
                    aria-haspopup="true"
                    className={desktopItemClass(active || isOpen) + ' inline-flex items-center gap-2'}
                    onClick={() => setOpenMenu(isOpen ? null : group.label)}
                    type="button"
                  >
                    {group.label}
                    <ChevronDownIcon className={`h-4 w-4 transition ${isOpen ? 'rotate-180' : ''}`} />
                  </button>

                  {isOpen ? (
                    <div className="absolute left-1/2 top-full z-50 mt-3 w-72 -translate-x-1/2 overflow-hidden rounded-[1.4rem] border border-white/12 bg-[rgba(7,16,27,0.94)] p-2 text-white shadow-[0_24px_48px_rgba(5,12,21,0.28)] backdrop-blur-2xl">
                      {group.items.map((item) => (
                        <Link
                          className="block rounded-[1rem] px-4 py-3 text-sm font-semibold text-white/84 transition hover:bg-white/10 hover:text-white"
                          key={item.to}
                          onClick={closeMenus}
                          state={item.state}
                          to={item.to}
                        >
                          <span className="block">{item.label}</span>
                          <span className="mt-1 block text-xs font-medium text-white/58">{item.description}</span>
                        </Link>
                      ))}
                    </div>
                  ) : null}
                </div>
              )
            })}
          </nav>

          <div className="hidden items-center gap-2 xl:flex">
            {auth.isAuthenticated ? (
              <>
                <Link className="rounded-full border border-white/12 bg-white/10 px-4 py-2 text-sm font-semibold text-white transition hover:bg-white/16" onClick={closeMenus} to="/account">
                  Mon espace
                </Link>
                <button className="rounded-full border border-white/12 bg-transparent px-4 py-2 text-sm font-semibold text-white/78 transition hover:bg-white/12 hover:text-white" onClick={auth.logout} type="button">
                  Déconnexion
                </button>
              </>
            ) : (
              <>
                <Link className="rounded-full border border-white/12 bg-transparent px-4 py-2 text-sm font-semibold text-white/78 transition hover:bg-white/12 hover:text-white" onClick={closeMenus} to="/login">
                  Connexion
                </Link>
                <Link className="rounded-full border border-white/12 bg-white px-4 py-2 text-sm font-semibold text-[#16324A] transition hover:bg-white/92" onClick={closeMenus} to="/register">
                  Inscription
                </Link>
              </>
            )}
            <Link aria-label="Rechercher" className="inline-flex h-11 w-11 items-center justify-center rounded-full border border-white/12 bg-white/10 text-white transition hover:border-white/24 hover:bg-white/16" to="/search">
              <MagnifyingGlassIcon className="h-5 w-5" />
            </Link>
          </div>

          <div className="flex items-center gap-2 sm:gap-3 xl:hidden">
            <Link aria-label="Rechercher" className="inline-flex h-11 w-11 items-center justify-center rounded-full border border-white/12 bg-white/10 text-white transition hover:border-white/24 hover:bg-white/16" to="/search">
              <MagnifyingGlassIcon className="h-5 w-5" />
            </Link>
            <button
              aria-label={isMobileMenuOpen ? 'Fermer le menu' : 'Ouvrir le menu'}
              className="inline-flex h-11 w-11 items-center justify-center rounded-full border border-white/12 bg-white/10 text-white transition hover:border-white/24 hover:bg-white/16"
              onClick={() => setIsMobileMenuOpen((current) => !current)}
              type="button"
            >
              {isMobileMenuOpen ? <XMarkIcon className="h-5 w-5" /> : <Bars3Icon className="h-5 w-5" />}
            </button>
          </div>
        </div>
      </div>

      {isMobileMenuOpen ? (
        <div className="section-shell pb-4 xl:hidden">
          <div className="overflow-hidden rounded-[1.6rem] border border-white/12 bg-[rgba(7,16,27,0.9)] p-4 text-white backdrop-blur-2xl sm:p-5">
            <div className="flex items-center gap-3 border-b border-white/12 pb-4">
              <Link className="inline-flex h-11 w-11 items-center justify-center rounded-full border border-white/12 bg-white/10 text-white" onClick={closeMenus} to="/search">
                <MagnifyingGlassIcon className="h-5 w-5" />
              </Link>
              <Link className="flex-1 rounded-[1.2rem] bg-white px-4 py-3 text-center text-sm font-semibold text-[#16324A]" onClick={closeMenus} state={{ seed: { kind: 'publications', intent: 'discovery' } }} to="/assistant">
                Ouvrir Nora
              </Link>
            </div>

            <div className="mt-4 space-y-5">
              <div>
                <p className="text-[0.68rem] font-semibold uppercase tracking-[0.26em] text-white/52">Navigation</p>
                <div className="mt-3 grid gap-2">
                  {primaryHeaderLinks.map((item) => (
                    <Link className={mobileItemClass(isActivePath(location.pathname, item.to))} key={item.to} onClick={closeMenus} state={item.state} to={item.to}>
                      {item.label}
                    </Link>
                  ))}
                </div>
              </div>

              {headerMenuGroups.map((group) => (
                <div className="border-t border-white/10 pt-4" key={group.label}>
                  <p className="text-[0.68rem] font-semibold uppercase tracking-[0.26em] text-white/52">{group.label}</p>
                  <div className="mt-3 grid gap-2">
                    {group.items.map((item) => (
                      <Link className={mobileItemClass(isActivePath(location.pathname, item.to))} key={item.to} onClick={closeMenus} state={item.state} to={item.to}>
                        <span className="block">{item.label}</span>
                        <span className="mt-1 block text-xs font-medium text-inherit/75">{item.description}</span>
                      </Link>
                    ))}
                  </div>
                </div>
              ))}

              <div className="border-t border-white/10 pt-4">
                <p className="text-[0.68rem] font-semibold uppercase tracking-[0.26em] text-white/52">Session</p>
                <div className="mt-3 grid gap-2">
                  {auth.isAuthenticated ? (
                    <>
                      <Link className={mobileItemClass(isActivePath(location.pathname, '/account'))} onClick={closeMenus} to="/account">
                        Mon espace
                      </Link>
                      <button className={mobileItemClass(false) + ' text-left'} onClick={() => { auth.logout(); closeMenus() }} type="button">
                        Déconnexion
                      </button>
                    </>
                  ) : (
                    <>
                      <Link className={mobileItemClass(isActivePath(location.pathname, '/login'))} onClick={closeMenus} to="/login">
                        Connexion
                      </Link>
                      <Link className={mobileItemClass(isActivePath(location.pathname, '/register'))} onClick={closeMenus} to="/register">
                        Inscription
                      </Link>
                    </>
                  )}
                </div>
              </div>
            </div>
          </div>
        </div>
      ) : null}
    </header>
  )
}
