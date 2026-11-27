import { StrictMode } from 'react'
import { createRoot } from 'react-dom/client'
import { App } from './app/App'
import { applyTheme, resolveTheme } from './shared/theme/theme'

applyTheme(resolveTheme(import.meta.env.VITE_THEME))

createRoot(document.getElementById('root')!).render(
  <StrictMode>
    <App />
  </StrictMode>,
)
