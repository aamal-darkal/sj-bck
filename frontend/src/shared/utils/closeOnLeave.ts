const leaveDelay = 300

/** Closes something open when the mouse leaves it, on a press outside it, or with Escape. Returns the cleanup. */
export function closeOnLeave(element: HTMLElement, close: () => void): () => void {
  const listeners = new AbortController()
  const { signal } = listeners
  let timer: ReturnType<typeof setTimeout> | undefined

  element.addEventListener('mouseleave', () => (timer = setTimeout(close, leaveDelay)), { signal })
  element.addEventListener('mouseenter', () => clearTimeout(timer), { signal })
  document.addEventListener('pointerdown', (event) => !element.contains(event.target as Node) && close(), { signal })
  document.addEventListener('keydown', (event) => event.key === 'Escape' && close(), { signal })

  return () => {
    clearTimeout(timer)
    listeners.abort()
  }
}
