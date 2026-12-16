import { defineStore } from 'pinia'

let nextId = 1

export const useToastStore = defineStore('toast', {
  state: () => ({
    toasts: [],
  }),

  actions: {
    push(message, type = 'success') {
      const id = nextId++
      this.toasts.push({ id, message, type })
      window.setTimeout(() => this.dismiss(id), 4000)
    },

    dismiss(id) {
      this.toasts = this.toasts.filter((toast) => toast.id !== id)
    },
  },
})
