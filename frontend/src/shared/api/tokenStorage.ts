const key = 'smart-journey.token'

/** Keeps the bearer token in localStorage; storage may be unavailable (private mode), so failures are ignored. */
export const tokenStorage = {
  get(): string | null {
    try {
      return localStorage.getItem(key)
    } catch {
      return null
    }
  },
  set(token: string): void {
    try {
      localStorage.setItem(key, token)
    } catch {
      // ignore
    }
  },
  clear(): void {
    try {
      localStorage.removeItem(key)
    } catch {
      // ignore
    }
  },
}
