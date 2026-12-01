import { fetchJson } from '@/lib/apiClient'
import { normalizeMediaUrl } from '@/lib/media'

function mapUser(item) {
  return {
    id: item?.id,
    username: item?.username || '',
    firstName: item?.first_name || '',
    lastName: item?.last_name || '',
    fullName: item?.full_name || [item?.first_name, item?.last_name].filter(Boolean).join(' ') || 'Utilisateur',
    email: item?.email || '',
    bio: item?.bio || '',
    specialization: item?.specialization || '',
    profilePictureUrl: normalizeMediaUrl(item?.profile_picture),
    roleName: item?.role?.name || '',
    status: item?.status || '',
    isAdmin: Boolean(item?.is_admin),
    isModerator: Boolean(item?.is_moderator),
  }
}

export async function loginUser(credentials, signal) {
  const payload = await fetchJson('/auth/login', {
    method: 'POST',
    body: {
      email: credentials.email,
      password: credentials.password,
      remember: Boolean(credentials.remember),
    },
    signal,
  })

  return {
    message: payload.message,
    token: payload.token,
    user: mapUser(payload.user),
  }
}

export async function registerUser(data, signal) {
  const payload = await fetchJson('/auth/register', {
    method: 'POST',
    body: {
      username: data.username,
      email: data.email,
      password: data.password,
      password_confirmation: data.passwordConfirmation,
      first_name: data.firstName,
      last_name: data.lastName,
    },
    signal,
  })

  return {
    message: payload.message,
    token: payload.token,
    user: mapUser(payload.user),
  }
}

export async function getCurrentUser(signal) {
  const payload = await fetchJson('/auth/user', { signal })
  return mapUser(payload.user)
}

export async function logoutUser(signal) {
  return fetchJson('/auth/logout', {
    method: 'POST',
    signal,
  })
}

export async function updateProfile(data, signal) {
  const payload = await fetchJson('/auth/profile', {
    method: 'PUT',
    body: {
      username: data.username,
      email: data.email,
      first_name: data.firstName,
      last_name: data.lastName,
    },
    signal,
  })

  return {
    message: payload.message,
    user: mapUser(payload.user),
  }
}

export async function updatePassword(data, signal) {
  return fetchJson('/auth/password', {
    method: 'PUT',
    body: {
      current_password: data.currentPassword,
      password: data.password,
      password_confirmation: data.passwordConfirmation,
    },
    signal,
  })
}
