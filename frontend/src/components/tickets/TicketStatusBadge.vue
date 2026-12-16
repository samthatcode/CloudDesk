<template>
  <span class="inline-flex items-center rounded-full px-2 py-0.5 text-xs font-medium" :class="classes">
    {{ label }}
  </span>
</template>

<script>
// Mirrors docs/design-system.md §2.4 exactly — edit the doc first.
const STATUS_META = {
  open: { label: 'Open', classes: 'bg-info-subtle text-info' },
  in_progress: { label: 'In Progress', classes: 'bg-brand-subtle text-brand' },
  waiting_customer: { label: 'Waiting for Customer', classes: 'bg-warning-subtle text-warning' },
  resolved: { label: 'Resolved', classes: 'bg-success-subtle text-success' },
  closed: { label: 'Closed', classes: 'bg-surface-2 text-secondary' },
}

export default {
  name: 'TicketStatusBadge',
  props: {
    status: { type: String, required: true },
  },
  computed: {
    meta() {
      return STATUS_META[this.status] ?? { label: this.status, classes: 'bg-surface-2 text-secondary' }
    },
    label() {
      return this.meta.label
    },
    classes() {
      return this.meta.classes
    },
  },
}
</script>
