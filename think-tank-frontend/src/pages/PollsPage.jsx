import { useEffect, useState } from 'react'
import { Link, useLocation } from 'react-router-dom'
import EditorialPageHero from '@/components/ui/EditorialPageHero'
import PaginationControls from '@/components/ui/PaginationControls'
import PageState from '@/components/ui/PageState'
import { useAuth } from '@/features/auth/useAuth'
import { listPolls, voteInPoll } from '@/features/polls/pollService'
import useRemoteCollection from '@/features/shared/useRemoteCollection'
import { useDocumentTitle } from '@/hooks/useDocumentTitle'
import { formatDisplayDate } from '@/lib/formatters'

function getPollStatusLabel(poll) {
  return poll.isActive ? 'En cours' : 'Clôturé'
}

function getPollWindowLabel(poll) {
  const start = formatDisplayDate(poll.startDate, 'Ouverture à confirmer')
  const end = poll.endDate ? formatDisplayDate(poll.endDate, 'Clôturé à confirmer') : 'Sans date de clôture annoncée'
  return start + ' - ' + end
}

function formatPercentage(value) {
  const numericValue = Number(value ?? 0)

  if (Number.isInteger(numericValue)) {
    return String(numericValue) + '%'
  }

  return numericValue.toFixed(1) + '%'
}

function PollOptionBars({ options, tone = 'light', limit = 4 }) {
  const visibleOptions = Array.isArray(options) ? options.slice(0, limit) : []
  const isDark = tone === 'dark'

  if (visibleOptions.length === 0) {
    return (
      <p className={isDark ? 'text-sm text-white/72' : 'text-sm text-[#5f6b76]'}>
        Aucune option publique n'est visible pour ce sondage.
      </p>
    )
  }

  return (
    <div className="space-y-4">
      {visibleOptions.map((option) => {
        const width = Math.max(6, Math.min(option.percentage || 0, 100))

        return (
          <div key={option.id}>
            <div className={isDark ? 'flex items-baseline justify-between gap-4 text-sm text-white' : 'flex items-baseline justify-between gap-4 text-sm text-[#16324A]'}>
              <p className="min-w-0 flex-1 text-balance font-medium leading-6">{option.label}</p>
              <p className={isDark ? 'shrink-0 text-xs font-semibold uppercase tracking-[0.18em] text-white/68' : 'shrink-0 text-xs font-semibold uppercase tracking-[0.18em] text-[#54718A]'}>
                {formatPercentage(option.percentage)}
              </p>
            </div>
            <div className={isDark ? 'mt-2 h-2 rounded-full bg-white/12' : 'mt-2 h-2 rounded-full bg-[#dbe8f2]'}>
              <div className={isDark ? 'h-full rounded-full bg-white' : 'h-full rounded-full bg-[#16324A]'} style={{ width: String(width) + '%' }} />
            </div>
            <p className={isDark ? 'mt-2 text-xs text-white/66' : 'mt-2 text-xs text-[#667a89]'}>{option.votesCount} voix</p>
          </div>
        )
      })}
    </div>
  )
}

function PollCard({ poll, canInteract, isSubmittingVote, voteError, onVote }) {
  return (
    <article className="flex h-full flex-col justify-between rounded-[1.6rem] border border-[#dce6ee] bg-white p-6 shadow-[0_18px_40px_rgba(15,36,55,0.06)] sm:p-7">
      <div>
        <div className="flex flex-wrap items-center gap-2">
          <span className="rounded-full border border-[#c8d8e6] bg-[#f7fbfe] px-3 py-1 text-[0.68rem] font-semibold uppercase tracking-[0.2em] text-[#31536F]">
            {getPollStatusLabel(poll)}
          </span>
          <span className="rounded-full border border-[#c8d8e6] bg-white px-3 py-1 text-[0.68rem] font-semibold uppercase tracking-[0.2em] text-[#54718A]">
            {poll.totalVotes} voix
          </span>
        </div>

        <h2 className="mt-5 max-w-[20ch] font-serif text-[1.95rem] leading-[0.98] text-[#16324A] sm:text-[2.2rem]">
          {poll.title}
        </h2>

        <p className="mt-4 text-[0.98rem] leading-8 text-[#4f6474]">{poll.description}</p>

        <dl className="mt-6 grid gap-3 sm:grid-cols-2">
          <div className="rounded-[1.2rem] bg-[#f7fafc] px-4 py-3">
            <dt className="text-[0.68rem] font-semibold uppercase tracking-[0.2em] text-[#2E5D86]">Fenêtre</dt>
            <dd className="mt-2 text-sm font-semibold leading-6 text-[#16324A]">{getPollWindowLabel(poll)}</dd>
          </div>
          <div className="rounded-[1.2rem] bg-[#f7fafc] px-4 py-3">
            <dt className="text-[0.68rem] font-semibold uppercase tracking-[0.2em] text-[#2E5D86]">Porté par</dt>
            <dd className="mt-2 text-sm font-semibold leading-6 text-[#16324A]">{poll.creatorName}</dd>
          </div>
        </dl>
      </div>

      <div className="mt-7 border-t border-[#dce6ee] pt-6">
        <p className="text-[0.68rem] font-semibold uppercase tracking-[0.22em] text-[#2E5D86]">Résultats visibles</p>
        <div className="mt-4">
          <PollOptionBars options={poll.options} limit={3} />
        </div>
        {canInteract ? (
          <div className="mt-5 space-y-3">
            <p className="text-[0.68rem] font-semibold uppercase tracking-[0.22em] text-[#2E5D86]">Participer</p>
            <div className="grid gap-3">
              {poll.options.map((option) => (
                <button
                  className="rounded-[1.1rem] border border-[#c7d8e8] bg-white px-4 py-4 text-left text-sm font-semibold text-[#16324A] transition hover:border-[#16324A] hover:bg-[#f3f8fc] disabled:opacity-60"
                  disabled={isSubmittingVote}
                  key={option.id}
                  onClick={() => onVote(option.id)}
                  type="button"
                >
                  {option.label}
                </button>
              ))}
            </div>
            {voteError ? <p className="rounded-[1rem] border border-[#efc9c9] bg-[#fff8f8] px-4 py-3 text-sm text-[#8b4040]">{voteError}</p> : null}
          </div>
        ) : null}
      </div>
    </article>
  )
}

export default function PollsPage() {
  const auth = useAuth()
  const location = useLocation()
  const [params, setParams] = useState({
    page: 1,
    perPage: 7,
    filter: 'all',
  })
  const collectionParams = {
    ...params,
    viewerKey: auth.token ? 'auth:' + auth.token : auth.status,
  }
  const { items, meta, isLoading, error } = useRemoteCollection(listPolls, collectionParams)
  const [pollOverrides, setPollOverrides] = useState({})
  const [voteErrors, setVoteErrors] = useState({})
  const [submittingPollId, setSubmittingPollId] = useState(null)

  useDocumentTitle('Think Tank Afrique · Méditerranée - Sondages')

  useEffect(() => {
    setPollOverrides({})
    setVoteErrors({})
  }, [items, params.page, params.filter])

  const displayedPolls = items.map((poll) => pollOverrides[poll.id] ?? poll)
  const leadPoll = displayedPolls[0] ?? null
  const remainingPolls = displayedPolls.slice(1)

  function changeFilter(filter) {
    setParams((current) => ({
      ...current,
      page: 1,
      filter,
    }))
  }

  async function handleVote(pollId, optionId) {
    if (!pollId) {
      return
    }

    setVoteErrors((current) => ({ ...current, [pollId]: '' }))
    setSubmittingPollId(pollId)

    try {
      const updatedPoll = await voteInPoll(pollId, optionId)
      setPollOverrides((current) => ({ ...current, [pollId]: updatedPoll }))
    } catch (requestError) {
      setVoteErrors((current) => ({ ...current, [pollId]: requestError.message ?? 'Impossible d’enregistrer le vote pour le moment.' }))
    } finally {
      setSubmittingPollId(null)
    }
  }

  function renderParticipationPanel() {
    if (auth.isLoading) {
      return <p className="mt-3 text-sm leading-7 text-[#4f6474]">Vérification de la session en cours...</p>
    }

    if (!auth.isAuthenticated) {
      return (
        <div className="mt-3 flex flex-col gap-4 lg:flex-row lg:items-end lg:justify-between">
          <div className="max-w-[52rem]">
            <h2 className="font-serif text-[1.8rem] leading-[1] text-[#16324A] sm:text-[2.1rem]">Connectez-vous pour voter.</h2>
            <p className="mt-3 text-sm leading-7 text-[#4f6474]">On garde déjà la bonne place dans le parcours : lecture du sondage, consultation des résultats, puis vote quand vous êtes connecté.</p>
          </div>
          <div className="flex flex-wrap gap-3">
            <Link className="inline-flex h-12 items-center justify-center rounded-full border border-[#16324A] bg-[#16324A] px-5 text-sm font-semibold text-white" state={{ from: location.pathname }} to="/login">
              Se connecter
            </Link>
            <Link className="inline-flex h-12 items-center justify-center rounded-full border border-[#c7d8e8] px-5 text-sm font-semibold text-[#16324A]" state={{ from: location.pathname }} to="/register">
              Créer un compte
            </Link>
          </div>
        </div>
      )
    }

    if (!leadPoll) {
      return <p className="mt-3 text-sm leading-7 text-[#4f6474]">Aucun sondage principal n'est visible pour le moment.</p>
    }

    if (leadPoll.hasVoted) {
      return (
        <div className="mt-3 space-y-3">
          <h2 className="font-serif text-[1.8rem] leading-[1] text-[#16324A] sm:text-[2.1rem]">Votre vote est déjà enregistré sur le sondage principal.</h2>
          <p className="text-sm leading-7 text-[#4f6474]">Les résultats visibles ci-dessous prennent déjà en compte votre participation.</p>
        </div>
      )
    }

    if (!leadPoll.isActive) {
      return (
        <div className="mt-3 space-y-3">
          <h2 className="font-serif text-[1.8rem] leading-[1] text-[#16324A] sm:text-[2.1rem]">Le sondage principal est clos ou désactivé.</h2>
          <p className="text-sm leading-7 text-[#4f6474]">Les résultats restent visibles, mais le vote n'est plus ouvert sur cette consultation.</p>
        </div>
      )
    }

    if (!leadPoll.canVote) {
      return (
        <div className="mt-3 space-y-3">
          <h2 className="font-serif text-[1.8rem] leading-[1] text-[#16324A] sm:text-[2.1rem]">Votre compte actuel ne peut pas voter sur ce sondage.</h2>
          <p className="text-sm leading-7 text-[#4f6474]">Ce sondage est ouvert, mais ce compte ne peut pas encore voter. Reconnectez-vous ou vérifiez que le bon profil est utilisé.</p>
        </div>
      )
    }

    return (
      <div className="mt-3 space-y-4">
        <div>
          <h2 className="font-serif text-[1.8rem] leading-[1] text-[#16324A] sm:text-[2.1rem]">Voter maintenant sur le sondage principal.</h2>
          <p className="mt-3 text-sm leading-7 text-[#4f6474]">Choisissez une option ci-dessous. Le vote sera envoyé immédiatement pour ce sondage.</p>
        </div>
        <div className="grid gap-3 lg:grid-cols-2">
          {leadPoll.options.map((option) => (
            <button
              className="rounded-[1.1rem] border border-[#c7d8e8] bg-white px-4 py-4 text-left text-sm font-semibold text-[#16324A] transition hover:border-[#16324A] hover:bg-[#f3f8fc] disabled:opacity-60"
              disabled={submittingPollId === leadPoll.id}
              key={option.id}
              onClick={() => handleVote(leadPoll.id, option.id)}
              type="button"
            >
              {option.label}
            </button>
          ))}
        </div>
        {voteErrors[leadPoll.id] ? <p className="rounded-[1rem] border border-[#efc9c9] bg-[#fff8f8] px-4 py-3 text-sm text-[#8b4040]">{voteErrors[leadPoll.id]}</p> : null}
      </div>
    )
  }

  return (
    <main className="page-storyflow bg-white">
      <EditorialPageHero
        className="border-b-0"
        eyebrow="Sondages"
        title="Questions ouvertes, arbitrages collectifs et priorités visibles."
        description="Les sondages publics donnent à voir les sujets testés, les options proposées et la manière dont les préférences se structurent dans le temps."
        actions={[
          { label: 'Voir les publications', to: '/reports', variant: 'secondary' },
          { label: "Consulter l'agenda", to: "/events", variant: "ghost" },
        ]}
        media={{
          type: 'image',
          src: '/images/think-tank/briefing-room.jpg',
          alt: 'Briefing public et lecture collective',
          caption: 'Une page de sondages doit rester lisible, publique et orientée vers les sujets.',
        }}
      />

      <section className="bg-white pb-14 pt-4 sm:pb-16 sm:pt-5 lg:pb-20">
        <div className="w-full space-y-6 px-2 sm:px-3 lg:px-4">
          <div className="overflow-hidden border-y border-[#dce6ee] bg-white">
            <div className="flex flex-col gap-4 px-4 py-5 sm:px-6 lg:flex-row lg:items-center lg:justify-between lg:px-8">
              <div>
                <p className="text-[0.72rem] font-semibold uppercase tracking-[0.22em] text-[#31536F]">Vue</p>
                <div className="mt-3 inline-flex rounded-full border border-[#c7d8e8] bg-[#f7fafc] p-1">
                  {[
                    { label: 'Tous', value: 'all' },
                    { label: 'En cours', value: 'active' },
                  ].map((option) => {
                    const isActive = params.filter === option.value

                    return (
                      <button
                        className={isActive
                          ? 'rounded-full bg-[#16324A] px-4 py-2 text-sm font-semibold text-white transition'
                          : 'rounded-full px-4 py-2 text-sm font-semibold text-[#31536F] transition hover:bg-white hover:text-[#16324A]'}
                        key={option.value}
                        onClick={() => changeFilter(option.value)}
                        type="button"
                      >
                        {option.label}
                      </button>
                    )
                  })}
                </div>
              </div>

              <div className="flex flex-wrap items-center gap-3 lg:justify-end">
                <Link className="inline-flex h-12 items-center rounded-full border border-[#16324A] bg-[#16324A] px-5 text-sm font-semibold text-white transition hover:bg-[#214A6C]" to="/reports">
                  Explorer les analyses liées
                </Link>
                <Link className="inline-flex h-12 items-center rounded-full border border-[#bed0df] bg-white px-5 text-sm font-semibold text-[#16324A] transition hover:border-[#2E5D86] hover:bg-[#eef5fb]" to="/search">
                  Revenir à la recherche
                </Link>
              </div>
            </div>
          </div>

          <div className="rounded-[1.45rem] border border-[#dce6ee] bg-[#f7fafc] px-4 py-5 sm:px-6 sm:py-6 lg:px-8">
            <p className="text-[0.72rem] font-semibold uppercase tracking-[0.22em] text-[#31536F]">Participation</p>
            {renderParticipationPanel()}
          </div>

          {isLoading && items.length === 0 ? (
            <PageState description="Nous préparons les sondages publics et leurs résultats visibles." title="Chargement des sondages..." />
          ) : null}

          {error ? <PageState description={error} title="Impossible de charger les sondages." tone="error" /> : null}

          {!isLoading && !error && items.length === 0 ? (
            <PageState
              description="Aucun sondage public ne correspond à cette vue pour le moment."
              title="Pas de sondage visible actuellement."
            />
          ) : null}

          {!error && items.length > 0 ? (
            <>
              {leadPoll ? (
                <article className="overflow-hidden border-y border-[#dce6ee] bg-[#16324A] text-white">
                  <div className="grid gap-8 px-4 py-7 sm:px-6 sm:py-8 lg:grid-cols-[minmax(0,1.15fr)_minmax(320px,0.85fr)] lg:px-8 lg:py-9">
                    <div>
                      <div className="flex flex-wrap items-center gap-2">
                        <span className="rounded-full border border-white/14 bg-white/10 px-3 py-1 text-[0.68rem] font-semibold uppercase tracking-[0.2em] text-white/80">
                          {getPollStatusLabel(leadPoll)}
                        </span>
                        <span className="rounded-full border border-white/14 bg-white/10 px-3 py-1 text-[0.68rem] font-semibold uppercase tracking-[0.2em] text-white/70">
                          {leadPoll.totalVotes} voix
                        </span>
                      </div>

                      <h1 className="mt-5 max-w-[16ch] font-serif text-[2.35rem] leading-[0.94] text-white sm:text-[3rem]">
                        {leadPoll.title}
                      </h1>

                      <p className="mt-5 max-w-[52rem] text-[1rem] leading-8 text-white/82">{leadPoll.description}</p>

                      <dl className="mt-7 grid gap-3 sm:grid-cols-3">
                        <div className="rounded-[1.3rem] border border-white/10 bg-white/8 px-4 py-4">
                          <dt className="text-[0.68rem] font-semibold uppercase tracking-[0.2em] text-white/60">Ouverture</dt>
                          <dd className="mt-2 text-sm font-semibold leading-6 text-white">{formatDisplayDate(leadPoll.startDate, 'Ouverture à confirmer')}</dd>
                        </div>
                        <div className="rounded-[1.3rem] border border-white/10 bg-white/8 px-4 py-4">
                          <dt className="text-[0.68rem] font-semibold uppercase tracking-[0.2em] text-white/60">Clôturé</dt>
                          <dd className="mt-2 text-sm font-semibold leading-6 text-white">{leadPoll.endDate ? formatDisplayDate(leadPoll.endDate, 'Clôturé à confirmer') : 'Sans date annoncée'}</dd>
                        </div>
                        <div className="rounded-[1.3rem] border border-white/10 bg-white/8 px-4 py-4">
                          <dt className="text-[0.68rem] font-semibold uppercase tracking-[0.2em] text-white/60">Porteur</dt>
                          <dd className="mt-2 text-sm font-semibold leading-6 text-white">{leadPoll.creatorName}</dd>
                        </div>
                      </dl>
                    </div>

                    <div className="rounded-[1.6rem] border border-white/10 bg-white/8 px-5 py-5 sm:px-6 sm:py-6">
                      <p className="text-[0.72rem] font-semibold uppercase tracking-[0.22em] text-white/62">Résultats visibles</p>
                      <div className="mt-5">
                        <PollOptionBars options={leadPoll.options} tone="dark" />
                      </div>
                    </div>
                  </div>
                </article>
              ) : null}

              {remainingPolls.length ? (
                <div className="grid gap-5 xl:grid-cols-2">
                  {remainingPolls.map((poll) => (
                    <PollCard
                      canInteract={auth.isAuthenticated && poll.isActive && poll.canVote && !poll.hasVoted}
                      isSubmittingVote={submittingPollId === poll.id}
                      key={poll.id}
                      onVote={(optionId) => handleVote(poll.id, optionId)}
                      poll={poll}
                      voteError={voteErrors[poll.id]}
                    />
                  ))}
                </div>
              ) : null}

              <PaginationControls meta={meta} onPageChange={(page) => setParams((current) => ({ ...current, page }))} />
            </>
          ) : null}
        </div>
      </section>
    </main>
  )
}
