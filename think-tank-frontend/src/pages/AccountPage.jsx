import { useEffect, useState } from 'react'
import { Link, Navigate } from 'react-router-dom'
import EditorialPageHero from '@/components/ui/EditorialPageHero'
import PageState from '@/components/ui/PageState'
import { useAuth } from '@/features/auth/useAuth'
import { useDocumentTitle } from '@/hooks/useDocumentTitle'

export default function AccountPage() {
  const auth = useAuth()
  const [profileForm, setProfileForm] = useState({
    firstName: '',
    lastName: '',
    username: '',
    email: '',
    specialization: '',
    bio: '',
  })
  const [passwordForm, setPasswordForm] = useState({
    currentPassword: '',
    password: '',
    passwordConfirmation: '',
  })
  const [profileMessage, setProfileMessage] = useState('')
  const [passwordMessage, setPasswordMessage] = useState('')
  const [error, setError] = useState('')
  const [isSavingProfile, setIsSavingProfile] = useState(false)
  const [isSavingPassword, setIsSavingPassword] = useState(false)

  useDocumentTitle('Think Tank Afrique · Méditerranée - Mon espace')

  useEffect(() => {
    if (!auth.user) {
      return
    }

    setProfileForm({
      firstName: auth.user.firstName || '',
      lastName: auth.user.lastName || '',
      username: auth.user.username || '',
      email: auth.user.email || '',
      specialization: auth.user.specialization || '',
      bio: auth.user.bio || '',
    })
  }, [auth.user])

  if (auth.isLoading) {
    return (
      <section className="section-shell bg-white py-16 sm:py-20">
        <PageState title="Vérification de la session..." description="Nous récupérons votre espace personnel." />
      </section>
    )
  }

  if (!auth.isAuthenticated) {
    return <Navigate replace state={{ from: '/account' }} to="/login" />
  }

  async function handleProfileSubmit(event) {
    event.preventDefault()
    setError('')
    setProfileMessage('')
    setIsSavingProfile(true)

    try {
      const result = await auth.updateProfile(profileForm)
      setProfileMessage(result.message || 'Profil mis à jour.')
    } catch (requestError) {
      setError(requestError.message ?? 'Impossible de mettre le profil à jour.')
    } finally {
      setIsSavingProfile(false)
    }
  }

  async function handlePasswordSubmit(event) {
    event.preventDefault()
    setError('')
    setPasswordMessage('')
    setIsSavingPassword(true)

    try {
      const result = await auth.updatePassword(passwordForm)
      setPasswordMessage(result.message || 'Mot de passe mis à jour.')
      setPasswordForm({ currentPassword: '', password: '', passwordConfirmation: '' })
    } catch (requestError) {
      setError(requestError.message ?? 'Impossible de changer le mot de passe.')
    } finally {
      setIsSavingPassword(false)
    }
  }

  function updateProfileField(key, value) {
    setProfileForm((current) => ({ ...current, [key]: value }))
  }

  function updatePasswordField(key, value) {
    setPasswordForm((current) => ({ ...current, [key]: value }))
  }

  return (
    <main className="page-storyflow bg-white">
      <EditorialPageHero
        eyebrow="Mon espace"
        title={auth.user?.fullName || 'Espace personnel'}
        description="Le compte rassemble les informations de profil et les actions qui prolongent les parcours publics du site."
        actions={[
          { label: 'Voir les sondages', to: '/polls', variant: 'secondary' },
          { label: 'Voir les événements', to: '/events', variant: 'ghost' },
        ]}
        media={{
          type: 'image',
          src: auth.user?.profilePictureUrl || '/images/think-tank/briefing-room.jpg',
          alt: auth.user?.fullName || 'Espace personnel',
          caption: 'Le compte sert à prolonger les usages publics, pas à les remplacer.',
        }}
      />

      <section className="bg-white pb-16 pt-4 sm:pb-20 sm:pt-5">
        <div className="w-full space-y-6 px-2 sm:px-3 lg:px-4">
          <div className="grid gap-6 xl:grid-cols-[minmax(0,1fr)_minmax(360px,0.8fr)]">
            <form className="rounded-[1.8rem] border border-[#dce6ee] bg-white p-6 shadow-[0_20px_45px_rgba(15,36,55,0.06)] sm:p-8" onSubmit={handleProfileSubmit}>
              <p className="text-[0.72rem] font-semibold uppercase tracking-[0.24em] text-[#31536F]">Profil</p>
              <h1 className="mt-4 font-serif text-[2rem] leading-[0.98] text-[#16324A] sm:text-[2.35rem]">Mettre à jour les informations visibles dans votre espace.</h1>
              <div className="mt-8 grid gap-5 lg:grid-cols-2">
                <div>
                  <label className="text-sm font-semibold text-[#16324A]">Prénom</label>
                  <input className="mt-2 h-12 w-full rounded-[1rem] border border-[#c7d8e8] px-4 text-sm text-[#16324A]" onChange={(event) => updateProfileField('firstName', event.target.value)} value={profileForm.firstName} />
                </div>
                <div>
                  <label className="text-sm font-semibold text-[#16324A]">Nom</label>
                  <input className="mt-2 h-12 w-full rounded-[1rem] border border-[#c7d8e8] px-4 text-sm text-[#16324A]" onChange={(event) => updateProfileField('lastName', event.target.value)} value={profileForm.lastName} />
                </div>
                <div>
                  <label className="text-sm font-semibold text-[#16324A]">Nom d'utilisateur</label>
                  <input className="mt-2 h-12 w-full rounded-[1rem] border border-[#c7d8e8] px-4 text-sm text-[#16324A]" onChange={(event) => updateProfileField('username', event.target.value)} value={profileForm.username} />
                </div>
                <div>
                  <label className="text-sm font-semibold text-[#16324A]">Email</label>
                  <input className="mt-2 h-12 w-full rounded-[1rem] border border-[#c7d8e8] px-4 text-sm text-[#16324A]" onChange={(event) => updateProfileField('email', event.target.value)} type="email" value={profileForm.email} />
                </div>
                <div className="lg:col-span-2">
                  <label className="text-sm font-semibold text-[#16324A]">Spécialisation</label>
                  <input className="mt-2 h-12 w-full rounded-[1rem] border border-[#c7d8e8] px-4 text-sm text-[#16324A]" onChange={(event) => updateProfileField('specialization', event.target.value)} value={profileForm.specialization} />
                </div>
                <div className="lg:col-span-2">
                  <label className="text-sm font-semibold text-[#16324A]">Bio</label>
                  <textarea className="mt-2 min-h-[10rem] w-full rounded-[1rem] border border-[#c7d8e8] px-4 py-3 text-sm text-[#16324A]" onChange={(event) => updateProfileField('bio', event.target.value)} value={profileForm.bio} />
                </div>
              </div>

              {profileMessage ? <p className="mt-5 rounded-[1rem] border border-[#c8daeb] bg-[#f6fbff] px-4 py-3 text-sm text-[#31536F]">{profileMessage}</p> : null}
              {error ? <p className="mt-5 rounded-[1rem] border border-[#efc9c9] bg-[#fff8f8] px-4 py-3 text-sm text-[#8b4040]">{error}</p> : null}

              <div className="mt-6 flex flex-wrap gap-3">
                <button className="inline-flex h-12 items-center justify-center rounded-full border border-[#16324A] bg-[#16324A] px-6 text-sm font-semibold text-white transition hover:bg-[#214A6C] disabled:opacity-60" disabled={isSavingProfile} type="submit">
                  {isSavingProfile ? 'Enregistrement...' : 'Enregistrer le profil'}
                </button>
                <button className="inline-flex h-12 items-center justify-center rounded-full border border-[#c7d8e8] px-6 text-sm font-semibold text-[#16324A] transition hover:bg-[#f3f8fc]" onClick={auth.logout} type="button">
                  Se déconnecter
                </button>
              </div>
            </form>

            <div className="space-y-6">
              <form className="rounded-[1.8rem] border border-[#dce6ee] bg-[#f7fafc] p-6 sm:p-8" onSubmit={handlePasswordSubmit}>
                <p className="text-[0.72rem] font-semibold uppercase tracking-[0.24em] text-[#31536F]">Sécurité</p>
                <h2 className="mt-4 font-serif text-[1.7rem] leading-[1] text-[#16324A]">Changer le mot de passe.</h2>
                <div className="mt-6 space-y-4">
                  <div>
                    <label className="text-sm font-semibold text-[#16324A]">Mot de passe actuel</label>
                    <input className="mt-2 h-12 w-full rounded-[1rem] border border-[#c7d8e8] px-4 text-sm text-[#16324A]" onChange={(event) => updatePasswordField('currentPassword', event.target.value)} type="password" value={passwordForm.currentPassword} />
                  </div>
                  <div>
                    <label className="text-sm font-semibold text-[#16324A]">Nouveau mot de passe</label>
                    <input className="mt-2 h-12 w-full rounded-[1rem] border border-[#c7d8e8] px-4 text-sm text-[#16324A]" onChange={(event) => updatePasswordField('password', event.target.value)} type="password" value={passwordForm.password} />
                  </div>
                  <div>
                    <label className="text-sm font-semibold text-[#16324A]">Confirmation</label>
                    <input className="mt-2 h-12 w-full rounded-[1rem] border border-[#c7d8e8] px-4 text-sm text-[#16324A]" onChange={(event) => updatePasswordField('passwordConfirmation', event.target.value)} type="password" value={passwordForm.passwordConfirmation} />
                  </div>
                </div>
                {passwordMessage ? <p className="mt-5 rounded-[1rem] border border-[#c8daeb] bg-white px-4 py-3 text-sm text-[#31536F]">{passwordMessage}</p> : null}
                <div className="mt-6">
                  <button className="inline-flex h-12 items-center justify-center rounded-full border border-[#16324A] bg-[#16324A] px-6 text-sm font-semibold text-white transition hover:bg-[#214A6C] disabled:opacity-60" disabled={isSavingPassword} type="submit">
                    {isSavingPassword ? 'Mise à jour...' : 'Mettre à jour le mot de passe'}
                  </button>
                </div>
              </form>

              <div className="rounded-[1.8rem] border border-[#dce6ee] bg-white p-6 sm:p-8">
                <p className="text-[0.72rem] font-semibold uppercase tracking-[0.24em] text-[#31536F]">Actions disponibles</p>
                <div className="mt-5 space-y-3 text-sm leading-7 text-[#4f6474]">
                  <p>Vous pouvez voter dans les sondages ouverts.</p>
                  <p>Vous pouvez confirmer votre présence aux événements proposés.</p>
                  <p>Vous pouvez prendre part aux échanges sous les publications.</p>
                  <p>
                    <Link className="font-semibold text-[#16324A] underline underline-offset-4" to="/polls">
                      Revenir aux sondages
                    </Link>
                  </p>
                </div>
              </div>
            </div>
          </div>
        </div>
      </section>
    </main>
  )
}
