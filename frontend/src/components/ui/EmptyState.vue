<template>
  <div class="flex flex-col items-center justify-center rounded-lg border border-subtle bg-surface px-4 py-16 text-center">
    <component :is="icon" :size="24" :class="error ? 'text-danger' : 'text-tertiary'" />
    <h2 class="mt-3 text-base font-semibold" :class="error ? 'text-danger' : 'text-primary'">{{ title }}</h2>
    <p v-if="description" class="mt-1 max-w-sm text-sm text-secondary">{{ description }}</p>
    <button
      v-if="actionLabel"
      type="button"
      class="mt-5 inline-flex h-9 items-center gap-2 rounded-md bg-brand px-4 text-sm font-medium text-on-brand transition hover:bg-brand-hover"
      @click="$emit('action')"
    >
      <component :is="actionIcon" v-if="actionIcon" :size="16" />
      {{ actionLabel }}
    </button>
  </div>
</template>

<script>
import { Inbox } from '@lucide/vue'

export default {
  name: 'EmptyState',
  components: { Inbox },
  props: {
    icon: { type: [Object, Function], default: () => Inbox },
    title: { type: String, required: true },
    description: { type: String, default: '' },
    actionLabel: { type: String, default: '' },
    actionIcon: { type: [Object, Function], default: null },
    error: { type: Boolean, default: false },
  },
  emits: ['action'],
}
</script>
