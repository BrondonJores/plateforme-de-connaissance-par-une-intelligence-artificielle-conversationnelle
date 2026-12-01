import { useState } from 'react'
import { Link, Navigate, useLocation, useNavigate } from 'react-router-dom'
import EditorialPageHero from '@/components/ui/EditorialPageHero'
import PageState from '@/components/ui/PageState'
import { useAuth } from '@/features/auth/useAuth'
import { useDocumentTitle } from '@/hooks/useDocumentTitle'

function getRedirectTarget(location) {
  return typeof location.state?.from === 'string' ? location.state.from : '/account'
}

export default function LoginPage() {
  const auth = useAuth()
  const location = useLocation()
  const navigate = useNavigate()
  const [form, setForm] = useState({ email: '', password: '', remember: true })
  const [error, setError] = useState('')
  const [isSubmitting, setIsSubmitting] = useState(false)

  useDocumentTitle('Think Tank Afrique · Méditerranée - Connexion')

  if (auth.isLoading) {
    return (
      <section className="section-shell bg-white py-16 sm:py-20">
        <PageState title="Vérification de la session..." description="Nous regardons si une session est déjà ouverte." />
      </section>
    )
  }

  if (auth.isAuthenticated) {
    return <Navigate replace to={getRedirectTarget(location)} />
  }

  async function handleSubmit(event) {
    event.preventDefault()
    setError('')
    setIsSubmitting(true)

    try {
      await auth.login(form)
      navigate(getRedirectTarget(location), { replace: true })
    } catch (requestError) {
      setError(requestError.message ?? 'Impossible de se connecter pour le moment.')
    } finally {
      setIsSubmitting(false)
    }
  }

  return (
    <main className="page-storyflow bg-white">
      <EditorialPageHero
        eyebrow="Session"
        title="Se connecter pour voter, commenter et s'inscrire."
        description="Une fois connecté, vous pouvez voter dans les sondages, vous inscrire aux événements et commenter les publications."
        actions={[{ label: 'Créer un compte', to: '/register', variant: 'secondary' }]}
        media={{
          type: 'image',
          src: '/images/think-tank/briefing-room.jpg',
          alt: 'Salle de briefing',
          caption: 'La connexion permet de participer sans compliquer la lecture du site.',
        }}
      />

      <section className="bg-white pb-16 pt-4 sm:pb-20 sm:pt-5">
        <div className="w-full px-2 sm:px-3 lg:px-4">
          <div className="grid gap-6 lg:grid-cols-[minmax(0,0.9fr)_minmax(320px,0.8fr)]">
            <div className="rounded-[1.8rem] border border-[#dce6ee] bg-white p-6 shadow-[0_20px_45px_rgba(15,36,55,0.06)] sm:p-8">
              <p className="text-[0.72rem] font-semibold uppercase tracking-[0.24em] text-[#31536F]">Connexion</p>
              <h1 className="mt-4 font-serif text-[2rem] leading-[0.98] text-[#16324A] sm:text-[2.4rem]">Retrouver votre espace personnel.</h1>
              <p className="mt-4 max-w-[42rem] text-sm leading-7 text-[#4f6474]">Une fois connecté, on peut enfin brancher les actions qu'on a préparées dans le parcours public.</p>

              <form className="mt-8 space-y-5" onSubmit={handleSubmit}>
                <div>
                  <label className="text-sm font-semibold text-[#16324A]" htmlFor="login-email">Email</label>
                  <input className="mt-2 h-12 w-full rounded-[1rem] border border-[#c7d8e8] px-4 text-sm text-[#16324A]" id="login-email" onChange={(event) => setForm((current) => ({ ...current, email: event.target.value }))} type="email" value={form.email} />
                </div>
                <div>
                  <label className="text-sm font-semibold text-[#16324A]" htmlFor="login-password">Mot de passe</label>
                  <input className="mt-2 h-12 w-full rounded-[1rem] border border-[#c7d8e8] px-4 text-sm text-[#16324A]" id="login-password" onChange={(event) => setForm((current) => ({ ...current, password: event.target.value }))} type="password" value={form.password} />
                </div>
                <label className="flex items-center gap-3 text-sm text-[#4f6474]">
                  <input checked={form.remember} onChange={(event) => setForm((current) => ({ ...current, remember: event.target.checked }))} type="checkbox" />
                  Garder la session ouverte sur cet appareil
                </label>
                {error ? <p className="rounded-[1rem] border border-[#efc9c9] bg-[#fff8f8] px-4 py-3 text-sm text-[#8b4040]">{error}</p> : null}
                <div className="flex flex-wrap gap-3">
                  <button className="inline-flex h-12 items-center justify-center rounded-full border border-[#16324A] bg-[#16324A] px-6 text-sm font-semibold text-white transition hover:bg-[#214A6C] disabled:opacity-60" disabled={isSubmitting} type="submit">
                    {isSubmitting ? 'Connexion...' : 'Se connecter'}
                  </button>
                  <Link className="inline-flex h-12 items-center justify-center rounded-full border border-[#c7d8e8] px-6 text-sm font-semibold text-[#16324A] transition hover:bg-[#f3f8fc]" to="/register">
                    Créer un compte
                  </Link>
                </div>
              </form>
            </div>

            <div className="rounded-[1.8rem] border border-[#dce6ee] bg-[#f7fafc] p-6 sm:p-8">
              <p className="text-[0.72rem] font-semibold uppercase tracking-[0.24em] text-[#31536F]">Ce que la session active</p>
              <div className="mt-6 space-y-4">
                {[
                  'S’inscrire à un événement sans quitter la fiche.',
                  'Voter directement depuis la page sondages.',
                  'Commenter une publication et retrouver ses échanges.',
                ].map((item) => (
                  <div className="rounded-[1.2rem] border border-[#d7e2ec] bg-white px-4 py-4 text-sm leading-7 text-[#4f6474]" key={item}>
                    {item}
                  </div>
                ))}
              </div>
            </div>
          </div>
        </div>
      </section>
    </main>
  )
}
