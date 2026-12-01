import { ArrowTopRightOnSquareIcon, BoltIcon, ChatBubbleLeftRightIcon, GlobeEuropeAfricaIcon, SpeakerWaveIcon, StopCircleIcon, XMarkIcon } from '@heroicons/react/24/outline'
import { Link } from 'react-router-dom'
import { renderAssistantRichText } from '@/features/assistant/assistantRichText'
import AssistantComposer from '@/features/assistant/components/AssistantComposer'
import AssistantSourceList from '@/features/assistant/components/AssistantSourceList'
import { cn } from '@/lib/cn'

function StatusPill(props) {
  return <span className={props.className}>{props.children}</span>
}

function formatAssistantModelLabel(label) {
  if (typeof label !== 'string') {
    return ''
  }

  const normalized = label.trim()

  if (!normalized) {
    return ''
  }

  return /^gemma/i.test(normalized) ? 'Nora' : normalized
}

function MessageBubble(props) {
  const isUser = props.message.role === 'user'

  if (isUser) {
    return (
      <div className="flex justify-end">
        <div className="max-w-[85%] rounded-[1.55rem] bg-[linear-gradient(180deg,#16324A_0%,#214A6C_100%)] px-4 py-3 text-sm leading-7 text-white shadow-[0_18px_34px_rgba(22,50,74,0.18)] sm:px-5">
          {props.message.content}
        </div>
      </div>
    )
  }

  const sources = Array.isArray(props.message.sources) ? props.message.sources : []

  return (
    <div className="flex justify-start">
      <div className="max-w-[92%] rounded-[1.65rem] border border-[#d7e2ec] bg-[linear-gradient(180deg,rgba(255,255,255,0.96),rgba(244,248,252,0.96))] px-4 py-4 text-sm leading-7 text-[#16324A] shadow-[0_18px_40px_rgba(22,50,74,0.06)] sm:px-5">
        <div className="flex flex-wrap items-center gap-2 text-[11px] font-medium">
          {formatAssistantModelLabel(props.message.model) ? (
            <StatusPill className="rounded-full bg-[#16324A] px-2.5 py-1 text-white">
              {formatAssistantModelLabel(props.message.model)}
            </StatusPill>
          ) : null}
          {props.message.searchWebEnabled ? (
            <StatusPill className="inline-flex items-center gap-1 rounded-full bg-[#eef5fb] px-2.5 py-1 text-[#31536F]">
              <GlobeEuropeAfricaIcon className="h-3.5 w-3.5" />
              {props.message.webSearchUsed ? 'Recherche web utilisée' : 'Recherche web demandée'}
            </StatusPill>
          ) : null}
          {props.message.isStreaming ? (
            <StatusPill className="inline-flex items-center gap-1 rounded-full bg-[#f5efe6] px-2.5 py-1 text-[#7b5c3f]">
              <BoltIcon className="h-3.5 w-3.5" />
              Réponse en direct…
            </StatusPill>
          ) : null}
        </div>

        <div className="mt-3 space-y-4 text-[15px] leading-8">{props.message.content ? renderAssistantRichText(props.message.content) : '…'}</div>
        <AssistantSourceList sources={sources} />
      </div>
    </div>
  )
}

export default function AssistantWorkspace(props) {
  const conversation = props.conversation
  const compact = Boolean(props.compact)
  const showCloseButton = Boolean(props.onClose)
  const showOpenPageLink = Boolean(props.showOpenPageLink)

  return (
    <div className={cn('premium-panel premium-panel-soft flex h-full min-h-0 flex-col overflow-hidden', props.className)}>
      <div className="border-b border-[#d7e2ec] bg-[radial-gradient(circle_at_top_left,rgba(231,240,247,0.95),transparent_36%),linear-gradient(180deg,rgba(255,255,255,0.88),rgba(238,245,251,0.92))] px-5 py-5 sm:px-6 sm:py-6">
        <div className="flex items-start justify-between gap-4">
          <div>
            <p className="kicker">{props.eyebrow || 'Nora'}</p>
            <h2 className="mt-3 font-serif text-[2.2rem] leading-[0.98] text-[#16324A] sm:text-[2.6rem]">{props.title}</h2>
            <p className="mt-3 max-w-2xl text-sm leading-7 text-[#4f6474]">
              {props.description}
            </p>
          </div>
          <div className="flex items-center gap-2">
            {showOpenPageLink ? (
              <Link
                className="hidden items-center gap-2 rounded-full border border-[#c8daeb] px-4 py-2 text-xs font-semibold text-[#16324A] transition hover:bg-[#eef5fb] sm:inline-flex"
                to="/assistant"
              >
                Ouvrir la page
                <ArrowTopRightOnSquareIcon className="h-4 w-4" />
              </Link>
            ) : null}
            {showCloseButton ? (
              <button
                aria-label="Fermer Nora"
                className="inline-flex h-10 w-10 items-center justify-center rounded-full border border-[#d7e2ec] text-[#4f6474] transition hover:bg-[#eef5fb] hover:text-[#16324A]"
                onClick={props.onClose}
                type="button"
              >
                <XMarkIcon className="h-5 w-5" />
              </button>
            ) : null}
          </div>
        </div>

        <div className="mt-5 flex flex-wrap items-center gap-3 text-xs text-[#4f6474]">
          {conversation.supportsRealtimeVoice ? (
            <button
              className={`inline-flex items-center gap-2 rounded-full px-4 py-2 font-medium shadow-[0_10px_24px_rgba(22,50,74,0.06)] transition ${conversation.isRealtimeActive || conversation.isRealtimeConnecting ? 'bg-[#16324A] text-white' : 'bg-white/86 text-[#31536F]'}`}
              onClick={conversation.isRealtimeActive || conversation.isRealtimeConnecting ? conversation.stopRealtimeConversation : conversation.startRealtimeConversation}
              type="button"
            >
              <BoltIcon className="h-4 w-4" />
              {conversation.isRealtimeActive || conversation.isRealtimeConnecting ? 'Couper le live vocal' : 'Conversation live'}
            </button>
          ) : null}
          {conversation.supportsVoiceInput ? (
            <button
              className={`rounded-full px-4 py-2 font-medium shadow-[0_10px_24px_rgba(22,50,74,0.06)] transition ${conversation.isListening ? 'bg-[#16324A] text-white' : 'bg-white/86 text-[#31536F]'}`}
              onClick={conversation.isListening ? conversation.stopVoiceInput : conversation.startVoiceInput}
              type="button"
            >
              {conversation.isListening ? 'Arrêter le micro' : 'Parler'}
            </button>
          ) : null}
          {conversation.supportsVoiceOutput ? (
            <button
              className="inline-flex items-center gap-2 rounded-full border border-[#d7e2ec] bg-white/82 px-4 py-2 font-medium text-[#4f6474] transition hover:bg-white hover:text-[#16324A]"
              onClick={conversation.isSpeaking ? conversation.stopVoicePlayback : conversation.speakLatestAssistantMessage}
              type="button"
            >
              {conversation.isSpeaking ? <StopCircleIcon className="h-4 w-4" /> : <SpeakerWaveIcon className="h-4 w-4" />}
              {conversation.isSpeaking ? 'Arrêter la lecture' : 'Lire la réponse'}
            </button>
          ) : null}
          <label className="inline-flex items-center gap-2 rounded-full bg-white/86 px-4 py-2 font-medium text-[#31536F] shadow-[0_10px_24px_rgba(22,50,74,0.06)]">
            <input
              checked={conversation.searchWebEnabled}
              className="h-4 w-4 accent-[#16324A]"
              onChange={function (event) {
                conversation.setSearchWebEnabled(event.target.checked)
              }}
              type="checkbox"
            />
            Autoriser la recherche web
          </label>
          <button
            className="rounded-full border border-[#d7e2ec] bg-white/82 px-4 py-2 font-medium text-[#4f6474] transition hover:bg-white hover:text-[#16324A]"
            onClick={conversation.resetConversation}
            type="button"
          >
            Nouvelle conversation
          </button>
        </div>
        {conversation.voiceDraft ? (
          <p className="mt-3 text-xs leading-6 text-[#687784]">Transcription en cours: {conversation.voiceDraft}</p>
        ) : null}
        {conversation.realtimeStatus ? (
          <p className="mt-2 text-xs leading-6 text-[#687784]">{conversation.realtimeStatus}</p>
        ) : null}
        {conversation.voiceError ? (
          <p className="mt-3 text-xs leading-6 text-[#8b4040]">{conversation.voiceError}</p>
        ) : null}
      </div>

      <div className="flex-1 overflow-y-auto bg-[linear-gradient(180deg,rgba(247,250,253,0.7),rgba(255,255,255,0.42))] px-4 py-5 sm:px-6 sm:py-6">
        {conversation.messages.length === 0 ? (
          <div className="rounded-[1.8rem] border border-dashed border-[#c8daeb] bg-white/82 px-5 py-6 shadow-[inset_0_1px_0_rgba(255,255,255,0.82)] sm:px-6">
            <div className="flex items-start gap-3">
              <span className="inline-flex h-11 w-11 items-center justify-center rounded-2xl bg-[#eef5fb] text-[#16324A]">
                <ChatBubbleLeftRightIcon className="h-5 w-5" />
              </span>
              <div>
                <h3 className="text-base font-semibold text-[#16324A]">Commencer une recherche guidée</h3>
                <p className="mt-2 max-w-2xl text-sm leading-7 text-[#4f6474]">
                  Nora peut aider à repérer un sujet, résumer un contenu, ou préparer une lecture à partir des publications, des experts et des événements du site.
                </p>
              </div>
            </div>
            <div className="mt-5 flex flex-wrap gap-2">
              {conversation.starterPrompts.map(function (prompt) {
                return (
                  <button
                    className="rounded-full border border-[#c8daeb] bg-[#f6fafe] px-3 py-2 text-xs font-medium text-[#31536F] transition hover:bg-white hover:text-[#16324A]"
                    key={prompt}
                    onClick={function () {
                      conversation.setInputValue(prompt)
                    }}
                    type="button"
                  >
                    {prompt}
                  </button>
                )
              })}
            </div>
          </div>
        ) : null}

        <div className="space-y-4">
          {conversation.messages.map(function (message) {
            return <MessageBubble key={message.id} message={message} />
          })}
        </div>

        {conversation.error ? (
          <div className="mt-4 rounded-[1.4rem] border border-[#efc9c9] bg-[#fff8f8] px-4 py-3 text-sm leading-7 text-[#8b4040]">
            {conversation.error}
          </div>
        ) : null}
      </div>

      <AssistantComposer
        disabled={conversation.status === 'streaming' && compact}
        inputValue={conversation.inputValue}
        onChange={conversation.setInputValue}
        onStop={conversation.stopStreaming}
        onSubmit={function () {
          void conversation.sendMessage()
        }}
        status={conversation.status}
      />
    </div>
  )
}
