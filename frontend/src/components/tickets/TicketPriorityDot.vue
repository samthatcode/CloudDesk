<template>
  <span class="inline-flex items-center gap-1.5 text-sm" :class="meta.bold ? 'font-semibold text-primary' : 'text-secondary'">
    <span class="h-2 w-2 shrink-0 rounded-full" :style="{ backgroundColor: meta.dot }" />
    {{ meta.label }}
  </span>
</template>

<script>
// Mirrors docs/design-system.md §2.5 exactly — these are fixed primitive colors, deliberately
// not theme-swapped semantic tokens (unlike ticket status).
const PRIORITY_META = {
  low: { label: 'Low', dot: 'rgb(var(--gray-400))' },
  medium: { label: 'Medium', dot: 'rgb(var(--blue-500))' },
  high: { label: 'High', dot: 'rgb(var(--amber-500))' },
  urgent: { label: 'Urgent', dot: 'rgb(var(--red-500))', bold: true },
}

export default {
  name: 'TicketPriorityDot',
  props: {
    priority: { type: String, required: true },
  },
  computed: {
    meta() {
      return PRIORITY_META[this.priority] ?? { label: this.priority, dot: 'rgb(var(--gray-400))' }
    },
  },
}
</script>
