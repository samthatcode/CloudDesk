import axios from 'axios'

import { useToastStore } from '@/stores/toast'

const baseURL = import.meta.env.VITE_API_URL ?? 'http://localhost:8000'

const api = axios.create({
  baseURL: `${baseURL}/api`,
  withCredentials: true,
  withXSRFToken: true,
  headers: {
    Accept: 'application/json',
  },
})

// Auth endpoints show their own specific toast (auth/portalAuth stores); accept-invite's first
// response is often just "needs_password", not a completed action — none of those get the
// generic one below. portal/login's own response text already IS the user-facing message.
const SKIP_GENERIC_TOAST = ['/login', '/logout', '/register', '/accept-invite', '/portal/verify']

const GENERIC_SUCCESS_MESSAGE = {
  post: 'Created successfully.',
  put: 'Changes saved.',
  patch: 'Changes saved.',
  delete: 'Deleted successfully.',
}

api.interceptors.response.use((response) => {
  const method = response.config.method
  const url = response.config.url ?? ''

  if (GENERIC_SUCCESS_MESSAGE[method] && !SKIP_GENERIC_TOAST.some((path) => url.includes(path))) {
    useToastStore().push(GENERIC_SUCCESS_MESSAGE[method])
  }

  return response
})

let csrfCookiePromise = null

/**
 * Sanctum's SPA auth needs a fresh XSRF-TOKEN cookie before the first mutating request of a
 * session; subsequent requests reuse the same cookie, so this only ever hits the network once
 * per page load (`api.js` callers don't need to know or care which request is "the first").
 */
export function ensureCsrfCookie() {
  if (!csrfCookiePromise) {
    csrfCookiePromise = axios
      .get(`${baseURL}/sanctum/csrf-cookie`, { withCredentials: true })
      .catch((error) => {
        csrfCookiePromise = null
        throw error
      })
  }

  return csrfCookiePromise
}

/**
 * Wraps a mutating request with ensureCsrfCookie() so callers (Pinia actions) never have to
 * remember to do it themselves.
 */
export async function apiMutate(request) {
  await ensureCsrfCookie()
  return request()
}

export function resetCsrfCookieCache() {
  csrfCookiePromise = null
}

export default api
