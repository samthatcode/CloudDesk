import { defineStore } from 'pinia'

const STORAGE_KEY = 'cloudesk:theme'
const VALID_MODES = ['light', 'dark', 'system']

function systemPrefersDark() {
  return window.matchMedia('(prefers-color-scheme: dark)').matches
}

function applyDarkClass(isDark) {
  document.documentElement.classList.toggle('dark', isDark)
}

let systemMediaQuery = null
let unsubscribeSystemWatch = null

export const useThemeStore = defineStore('theme', {
  state: () => ({
    mode: localStorage.getItem(STORAGE_KEY) ?? 'system',
  }),

  getters: {
    isDark: (state) => {
      if (state.mode === 'system') return systemPrefersDark()
      return state.mode === 'dark'
    },
  },

  actions: {
    /** Call once on app boot — the inline script in index.html already set the initial class. */
    init() {
      if (!VALID_MODES.includes(this.mode)) {
        this.mode = 'system'
      }

      this.watchSystemPreference()
    },

    setMode(mode) {
      this.mode = VALID_MODES.includes(mode) ? mode : 'system'
      localStorage.setItem(STORAGE_KEY, this.mode)
      applyDarkClass(this.isDark)
      this.watchSystemPreference()
    },

    cycle() {
      const next = { light: 'dark', dark: 'system', system: 'light' }
      this.setMode(next[this.mode])
    },

    watchSystemPreference() {
      unsubscribeSystemWatch?.()
      unsubscribeSystemWatch = null

      if (this.mode !== 'system') return

      systemMediaQuery ??= window.matchMedia('(prefers-color-scheme: dark)')
      const handler = () => applyDarkClass(systemPrefersDark())
      systemMediaQuery.addEventListener('change', handler)
      unsubscribeSystemWatch = () => systemMediaQuery.removeEventListener('change', handler)
    },
  },
})
