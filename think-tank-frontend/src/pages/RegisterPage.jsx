import { useState } from 'react'
import { Link, Navigate, useLocation, useNavigate } from 'react-router-dom'
import EditorialPageHero from '@/components/ui/EditorialPageHero'
import PageState from '@/components/ui/PageState'
import { useAuth } from '@/features/auth/useAuth'
import { useDocumentTitle } from '@/hooks/useDocumentTitle'

function getRedirectTarget(location) {
  return typeof location.state?.from === 'string' ? location.state.from : '/account'
}

export default function RegisterPage() {
  const auth = useAuth()
  const location = useLocation()
  const navigate = useNavigate()
  const [form, setForm] = useState({ firstName: '', lastName: '', username: '', email: '', password: '', passwordConfirmation: '' })
  const [error, setError] = useState('')
  const [isSubmitting, setIsSubmitting] = useState(false)

  useDocumentTitle('Think Tank Afrique · Méditerranée - Inscription')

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
      await auth.register(form)
      navigate(getRedirectTarget(location), { replace: true })
    } catch (requestError) {
      setError(requestError.message ?? 'Impossible de créer le compte pour le moment.')
    } finally {
      setIsSubmitting(false)
    }
  }

  return (
    <main className="page-storyflow bg-white">
      <EditorialPageHero
        eyebrow="Compte"
        title="Créer un compte personnel pour prolonger les parcours publics."
        description="Le compte sert à voter, commenter et s’inscrire. Les profils experts publics restent vérifiés par l’institut."
        actions={[{ label: 'Déjà inscrit ? Se connecter', to: '/login', variant: 'secondary' }]}
        media={{
          type: 'image',
          src: '/images/think-tank/reading-room.png',
          alt: 'Salle de lecture',
          caption: 'Le compte personnel prolonge le site public sans ouvrir automatiquement un profil expert.',
        }}
      />

      <section className="bg-white pb-16 pt-4 sm:pb-20 sm:pt-5">
        <div className="w-full px-2 sm:px-3 lg:px-4">
          <div className="grid gap-6 lg:grid-cols-[minmax(0,0.9fr)_minmax(320px,0.8fr)]">
            <div className="rounded-[1.8rem] border border-[#dce6ee] bg-white p-6 shadow-[0_20px_45px_rgba(15,36,55,0.06)] sm:p-8">
              <p className="text-[0.72rem] font-semibold uppercase tracking-[0.24em] text-[#31536F]">Inscription</p>
              <h1 className="mt-4 font-serif text-[2rem] leading-[0.98] text-[#16324A] sm:text-[2.4rem]">Créer un compte en quelques champs essentiels.</h1>
              <p className="mt-4 max-w-[42rem] text-sm leading-7 text-[#4f6474]">L’inscription crée un compte personnel. Les informations publiques sensibles comme l’expertise ou la bio ne sont pas auto-publiées depuis ce formulaire.</p>

              <form className="mt-8 grid gap-5 md:grid-cols-2" onSubmit={handleSubmit}>
                <div>
                  <label className="text-sm font-semibold text-[#16324A]" htmlFor="register-first-name">Prénom</label>
                  <input className="mt-2 h-12 w-full rounded-[1rem] border border-[#c7d8e8] px-4 text-sm text-[#16324A]" id="register-first-name" onChange={(event) => setForm((current) => ({ ...current, firstName: event.target.value }))} value={form.firstName} />
                </div>
                <div>
                  <label className="text-sm font-semibold text-[#16324A]" htmlFor="register-last-name">Nom</label>
                  <input className="mt-2 h-12 w-full rounded-[1rem] border border-[#c7d8e8] px-4 text-sm text-[#16324A]" id="register-last-name" onChange={(event) => setForm((current) => ({ ...current, lastName: event.target.value }))} value={form.lastName} />
                </div>
                <div>
                  <label className="text-sm font-semibold text-[#16324A]" htmlFor="register-username">Nom d’utilisateur</label>
                  <input className="mt-2 h-12 w-full rounded-[1rem] border border-[#c7d8e8] px-4 text-sm text-[#16324A]" id="register-username" onChange={(event) => setForm((current) => ({ ...current, username: event.target.value }))} value={form.username} />
                </div>
                <div>
                  <label className="text-sm font-semibold text-[#16324A]" htmlFor="register-email">Email</label>
                  <input className="mt-2 h-12 w-full rounded-[1rem] border border-[#c7d8e8] px-4 text-sm text-[#16324A]" id="register-email" onChange={(event) => setForm((current) => ({ ...current, email: event.target.value }))} type="email" value={form.email} />
                </div>
                <div>
                  <label className="text-sm font-semibold text-[#16324A]" htmlFor="register-password">Mot de passe</label>
                  <input className="mt-2 h-12 w-full rounded-[1rem] border border-[#c7d8e8] px-4 text-sm text-[#16324A]" id="register-password" onChange={(event) => setForm((current) => ({ ...current, password: event.target.value }))} type="password" value={form.password} />
                </div>
                <div>
                  <label className="text-sm font-semibold text-[#16324A]" htmlFor="register-password-confirmation">Confirmation du mot de passe</label>
                  <input className="mt-2 h-12 w-full rounded-[1rem] border border-[#c7d8e8] px-4 text-sm text-[#16324A]" id="register-password-confirmation" onChange={(event) => setForm((current) => ({ ...current, passwordConfirmation: event.target.value }))} type="password" value={form.passwordConfirmation} />
                </div>
                <div className="md:col-span-2">
                  {error ? <p className="rounded-[1rem] border border-[#efc9c9] bg-[#fff8f8] px-4 py-3 text-sm text-[#8b4040]">{error}</p> : null}
                  <div className="mt-4 flex flex-wrap gap-3">
                    <button className="inline-flex h-12 items-center justify-center rounded-full border border-[#16324A] bg-[#16324A] px-6 text-sm font-semibold text-white transition hover:bg-[#214A6C] disabled:opacity-60" disabled={isSubmitting} type="submit">
                      {isSubmitting ? 'Création...' : 'Créer mon compte'}
                    </button>
                    <Link className="inline-flex h-12 items-center justify-center rounded-full border border-[#c7d8e8] px-6 text-sm font-semibold text-[#16324A] transition hover:bg-[#f3f8fc]" to="/login">
                      Déjà inscrit
                    </Link>
                  </div>
                </div>
              </form>
            </div>

            <div className="rounded-[1.8rem] border border-[#dce6ee] bg-[#f7fafc] p-6 sm:p-8">
              <p className="text-[0.72rem] font-semibold uppercase tracking-[0.24em] text-[#31536F]">Ce que l’inscription permet</p>
              <div className="mt-6 space-y-4">
                {[
                  'Voter dans les sondages depuis votre espace personnel.',
                  'S’inscrire à un événement sans quitter sa fiche.',
                  'Commenter une publication avec un compte identifiable.',
                  'Les profils experts publics restent vérifiés par l’institut avant toute mise en avant.',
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
