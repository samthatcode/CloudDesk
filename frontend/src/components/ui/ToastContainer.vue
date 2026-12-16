<template>
  <div class="pointer-events-none fixed right-4 top-4 z-50 flex w-80 flex-col gap-2">
    <TransitionGroup name="toast">
      <div
        v-for="toast in toasts"
        :key="toast.id"
        class="pointer-events-auto flex items-start gap-2 rounded-lg border bg-surface p-3 text-sm shadow-md"
        :class="borderClass(toast.type)"
      >
        <component :is="icon(toast.type)" :size="16" class="mt-0.5 shrink-0" :class="iconClass(toast.type)" />
        <p class="min-w-0 flex-1 text-primary">{{ toast.message }}</p>
        <button type="button" class="shrink-0 text-tertiary hover:text-primary" @click="dismiss(toast.id)">
          <X :size="14" />
        </button>
      </div>
    </TransitionGroup>
  </div>
</template>

<script>
import { AlertTriangle, CircleCheck, Info, X } from '@lucide/vue'
import { mapActions, mapState } from 'pinia'

import { useToastStore } from '@/stores/toast'

const ICONS = { success: CircleCheck, error: AlertTriangle, info: Info }
const ICON_CLASSES = { success: 'text-success', error: 'text-danger', info: 'text-brand' }
const BORDER_CLASSES = { success: 'border-success', error: 'border-danger', info: 'border-brand' }

export default {
  name: 'ToastContainer',
  components: { X },
  computed: {
    ...mapState(useToastStore, ['toasts']),
  },
  methods: {
    ...mapActions(useToastStore, ['dismiss']),
    icon(type) {
      return ICONS[type] ?? Info
    },
    iconClass(type) {
      return ICON_CLASSES[type] ?? ICON_CLASSES.info
    },
    borderClass(type) {
      return BORDER_CLASSES[type] ?? BORDER_CLASSES.info
    },
  },
}
</script>

<style scoped>
.toast-enter-active,
.toast-leave-active {
  transition: all 0.15s ease;
}

.toast-enter-from,
.toast-leave-to {
  opacity: 0;
  transform: translateX(16px);
}
</style>
