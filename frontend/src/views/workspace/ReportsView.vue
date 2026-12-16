<template>
  <div>
    <h1 class="text-lg font-semibold text-primary">Reports</h1>
    <p class="mt-1 text-sm text-secondary">Overview for {{ currentOrganization?.name }}</p>

    <div v-if="loading" class="mt-6 space-y-4">
      <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
        <SkeletonCard v-for="card in 3" :key="card" :avatar="false" :lines="0" />
      </div>
      <SkeletonCard :avatar="false" :lines="4" />
    </div>

    <EmptyState v-else-if="loadError" :icon="AlertTriangle" error title="Couldn't load reports" :description="loadError" class="mt-6" />

    <div v-else class="mt-6 space-y-4">
      <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
        <div class="rounded-lg border border-subtle bg-surface p-4">
          <p class="text-xs font-medium uppercase tracking-wide text-tertiary">Total tickets</p>
          <p class="mt-2 text-2xl font-semibold text-primary">{{ overview.total_tickets }}</p>
        </div>
        <div class="rounded-lg border border-subtle bg-surface p-4">
          <p class="text-xs font-medium uppercase tracking-wide text-tertiary">Avg first response</p>
          <p class="mt-2 text-2xl font-semibold text-primary">{{ formatHours(overview.avg_first_response_hours) }}</p>
        </div>
        <div class="rounded-lg border border-subtle bg-surface p-4">
          <p class="text-xs font-medium uppercase tracking-wide text-tertiary">Avg resolution time</p>
          <p class="mt-2 text-2xl font-semibold text-primary">{{ formatHours(overview.avg_resolution_hours) }}</p>
        </div>
      </div>

      <div class="grid grid-cols-1 gap-4 lg:grid-cols-2">
        <div class="rounded-lg border border-subtle bg-surface p-4">
          <p class="text-sm font-semibold text-primary">Tickets by status</p>
          <div class="mt-4 space-y-2">
            <div v-for="row in statusRows" :key="row.key" class="flex items-center gap-2 text-sm">
              <span class="w-32 shrink-0 text-secondary">{{ row.label }}</span>
              <div class="h-2 flex-1 overflow-hidden rounded-full bg-surface-2">
                <div class="h-full rounded-full" :class="row.barClass" :style="{ width: barWidth(row.total, statusMax) }" />
              </div>
              <span class="w-8 shrink-0 text-right font-medium text-primary">{{ row.total }}</span>
            </div>
          </div>
        </div>

        <div class="rounded-lg border border-subtle bg-surface p-4">
          <p class="text-sm font-semibold text-primary">Tickets by priority</p>
          <div class="mt-4 space-y-2">
            <div v-for="row in priorityRows" :key="row.key" class="flex items-center gap-2 text-sm">
              <span class="w-32 shrink-0 text-secondary">{{ row.label }}</span>
              <div class="h-2 flex-1 overflow-hidden rounded-full bg-surface-2">
                <div class="h-full rounded-full" :style="{ width: barWidth(row.total, priorityMax), backgroundColor: row.color }" />
              </div>
              <span class="w-8 shrink-0 text-right font-medium text-primary">{{ row.total }}</span>
            </div>
          </div>
        </div>
      </div>

      <div class="rounded-lg border border-subtle bg-surface p-4">
        <p class="text-sm font-semibold text-primary">Tickets created, last 14 days</p>
        <div class="mt-4 flex h-32 items-end gap-1.5">
          <div v-for="day in overview.created_last_14_days" :key="day.date" class="flex flex-1 flex-col items-center gap-1">
            <div
              class="w-full rounded-t bg-brand"
              :style="{ height: `${trendBarHeight(day.total)}%`, minHeight: day.total > 0 ? '4px' : '1px' }"
              :title="`${day.date}: ${day.total}`"
            />
          </div>
        </div>
        <div class="mt-1 flex justify-between text-xs text-tertiary">
          <span>{{ formatShortDate(overview.created_last_14_days[0]?.date) }}</span>
          <span>{{ formatShortDate(overview.created_last_14_days.at(-1)?.date) }}</span>
        </div>
      </div>

      <div v-if="overview.top_categories.length > 0" class="rounded-lg border border-subtle bg-surface p-4">
        <p class="text-sm font-semibold text-primary">Top categories</p>
        <div class="mt-4 space-y-2">
          <div v-for="category in overview.top_categories" :key="category.name" class="flex items-center gap-2 text-sm">
            <span class="w-32 shrink-0 truncate text-secondary">{{ category.name }}</span>
            <div class="h-2 flex-1 overflow-hidden rounded-full bg-surface-2">
              <div
                class="h-full rounded-full"
                :style="{ width: barWidth(category.total, topCategoryMax), backgroundColor: category.color ?? 'rgb(var(--brand))' }"
              />
            </div>
            <span class="w-8 shrink-0 text-right font-medium text-primary">{{ category.total }}</span>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script>
import { AlertTriangle } from '@lucide/vue'
import { mapState } from 'pinia'

import EmptyState from '@/components/ui/EmptyState.vue'
import SkeletonCard from '@/components/ui/SkeletonCard.vue'
import api from '@/lib/api'
import { useAuthStore } from '@/stores/auth'

const STATUS_LABELS = {
  open: { label: 'Open', barClass: 'bg-info' },
  in_progress: { label: 'In Progress', barClass: 'bg-brand' },
  waiting_customer: { label: 'Waiting for Customer', barClass: 'bg-warning' },
  resolved: { label: 'Resolved', barClass: 'bg-success' },
  closed: { label: 'Closed', barClass: 'bg-tertiary' },
}

// Mirrors docs/design-system.md §2.5 (TicketPriorityDot) — these are fixed primitives, not
// theme-swapped semantic tokens, so they're applied as raw colors rather than Tailwind classes.
const PRIORITY_META = {
  low: { label: 'Low', color: 'rgb(var(--gray-400))' },
  medium: { label: 'Medium', color: 'rgb(var(--blue-500))' },
  high: { label: 'High', color: 'rgb(var(--amber-500))' },
  urgent: { label: 'Urgent', color: 'rgb(var(--red-500))' },
}

export default {
  name: 'ReportsView',
  components: { AlertTriangle, EmptyState, SkeletonCard },
  data() {
    return {
      loading: true,
      loadError: '',
      overview: null,
      AlertTriangle,
    }
  },
  computed: {
    ...mapState(useAuthStore, ['currentOrganization']),
    statusRows() {
      return Object.entries(STATUS_LABELS).map(([key, meta]) => ({
        key,
        label: meta.label,
        barClass: meta.barClass,
        total: this.overview.by_status[key] ?? 0,
      }))
    },
    priorityRows() {
      return Object.entries(PRIORITY_META).map(([key, meta]) => ({
        key,
        label: meta.label,
        color: meta.color,
        total: this.overview.by_priority[key] ?? 0,
      }))
    },
    statusMax() {
      return Math.max(1, ...this.statusRows.map((r) => r.total))
    },
    priorityMax() {
      return Math.max(1, ...this.priorityRows.map((r) => r.total))
    },
    topCategoryMax() {
      return Math.max(1, ...this.overview.top_categories.map((c) => c.total))
    },
    trendMax() {
      return Math.max(1, ...this.overview.created_last_14_days.map((d) => d.total))
    },
  },
  async mounted() {
    try {
      const response = await api.get('/reports/overview')
      this.overview = response.data.data
    } catch (error) {
      this.loadError = error.response?.data?.message ?? 'Please try again.'
    } finally {
      this.loading = false
    }
  },
  methods: {
    barWidth(total, max) {
      return `${Math.round((total / max) * 100)}%`
    },
    trendBarHeight(total) {
      return Math.round((total / this.trendMax) * 100)
    },
    formatHours(hours) {
      if (hours === null || hours === undefined) return '—'
      return hours < 1 ? `${Math.round(hours * 60)}m` : `${hours}h`
    },
    formatShortDate(date) {
      if (!date) return ''
      return new Date(date).toLocaleDateString(undefined, { month: 'short', day: 'numeric' })
    },
  },
}
</script>
