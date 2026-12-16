<template>
  <!-- Mobile overlay backdrop -->
  <div
    v-if="mobileOpen"
    class="fixed inset-0 z-30 bg-overlay/50 lg:hidden"
    @click="$emit('close-mobile')"
  />

  <aside
    class="fixed inset-y-0 left-0 z-40 flex flex-col border-r border-subtle bg-surface transition-all duration-150 lg:static lg:translate-x-0"
    :class="[
      mobileOpen ? 'translate-x-0' : '-translate-x-full',
      collapsed ? 'w-16' : 'w-60',
    ]"
  >
    <div class="flex h-14 shrink-0 items-center gap-2 border-b border-subtle px-4">
      <LayoutDashboard :size="20" class="shrink-0 text-brand" />
      <span v-if="!collapsed" class="truncate text-sm font-semibold text-primary">CloudDesk</span>
    </div>

    <nav class="flex-1 space-y-4 overflow-y-auto px-2 py-4">
      <div v-for="section in sections" :key="section.label">
        <p v-if="!collapsed" class="px-2 pb-1 text-xs font-medium uppercase tracking-wide text-tertiary">
          {{ section.label }}
        </p>
        <RouterLink
          v-for="item in section.items"
          :key="item.routeName"
          :to="{ name: item.routeName }"
          :title="collapsed ? item.label : null"
          class="group mb-0.5 flex h-9 items-center gap-2 rounded-md px-2 text-sm font-medium text-secondary transition hover:bg-surface-2 hover:text-primary"
          active-class="bg-brand-subtle text-brand hover:bg-brand-subtle hover:text-brand"
        >
          <component :is="item.icon" :size="18" class="shrink-0" />
          <span v-if="!collapsed" class="truncate">{{ item.label }}</span>
        </RouterLink>
      </div>
    </nav>

    <button
      type="button"
      class="flex h-10 shrink-0 items-center justify-center gap-2 border-t border-subtle text-xs font-medium text-secondary transition hover:bg-surface-2 hover:text-primary"
      @click="toggleCollapsed"
    >
      <ChevronsLeft v-if="!collapsed" :size="16" />
      <ChevronsRight v-else :size="16" />
      <span v-if="!collapsed">Collapse</span>
    </button>
  </aside>
</template>

<script>
import { ChevronsLeft, ChevronsRight, LayoutDashboard } from '@lucide/vue'

const STORAGE_KEY = 'cloudesk:sidebar-collapsed'

export default {
  name: 'AppSidebar',
  components: { ChevronsLeft, ChevronsRight, LayoutDashboard },
  props: {
    sections: { type: Array, required: true },
    mobileOpen: { type: Boolean, default: false },
  },
  emits: ['close-mobile'],
  data() {
    return {
      collapsed: localStorage.getItem(STORAGE_KEY) === 'true',
    }
  },
  watch: {
    $route() {
      this.$emit('close-mobile')
    },
  },
  methods: {
    toggleCollapsed() {
      this.collapsed = !this.collapsed
      localStorage.setItem(STORAGE_KEY, String(this.collapsed))
    },
  },
}
</script>
