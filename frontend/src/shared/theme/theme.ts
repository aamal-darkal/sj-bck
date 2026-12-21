import '@fontsource/tajawal/arabic-400.css'
import '@fontsource/tajawal/arabic-500.css'
import '@fontsource/tajawal/arabic-700.css'
import '@fontsource/el-messiri/arabic-600.css'
import '@fontsource/el-messiri/arabic-700.css'
import './tokens.css'
import './base.css'

export const themes = ['a', 'b'] as const

export type ThemeName = (typeof themes)[number]

/** Picks the theme set at build time with VITE_THEME, falling back to "a". */
export function resolveTheme(value: string | undefined): ThemeName {
  return themes.find((theme) => theme === value) ?? 'a'
}

export function applyTheme(theme: ThemeName, root: HTMLElement = document.documentElement): void {
  root.dataset.theme = theme
}
