import { StrictMode } from 'react'
import { createRoot } from 'react-dom/client'
import { applyTheme, resolveTheme } from './shared/theme/theme'
import App from './App.tsx'

applyTheme(resolveTheme(import.meta.env.VITE_THEME))

createRoot(document.getElementById('root')!).render(
  <StrictMode>
    <App />
  </StrictMode>,
)
