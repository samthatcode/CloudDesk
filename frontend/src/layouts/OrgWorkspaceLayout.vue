<template>
  <div class="flex min-h-screen bg-app">
    <AppSidebar :sections="navSections" :mobile-open="mobileSidebarOpen" @close-mobile="mobileSidebarOpen = false" />

    <div class="flex min-w-0 flex-1 flex-col">
      <AppTopbar @toggle-mobile-sidebar="mobileSidebarOpen = !mobileSidebarOpen" />

      <main class="flex-1 overflow-y-auto p-4 lg:p-6">
        <RouterView />
      </main>
    </div>
  </div>
</template>

<script>
import {
  BarChart3,
  BookOpen,
  Building2,
  FolderTree,
  LayoutDashboard,
  Settings,
  Tag,
  Ticket,
  UserPlus,
  Users,
} from '@lucide/vue'

import AppSidebar from '@/components/layout/AppSidebar.vue'
import AppTopbar from '@/components/layout/AppTopbar.vue'
import api from '@/lib/api'

// Maps the icon name GET /sidebar returns (set in ModuleSeeder) to its component —
// the sidebar's structure and visibility are server-driven, but icons still have to
// resolve to something actually bundled in this app.
const ICONS = { BarChart3, BookOpen, Building2, FolderTree, LayoutDashboard, Settings, Tag, Ticket, UserPlus, Users }

export default {
  name: 'OrgWorkspaceLayout',
  components: { AppSidebar, AppTopbar },
  data() {
    return {
      mobileSidebarOpen: false,
      navSections: [],
    }
  },
  async mounted() {
    const { data } = await api.get('/sidebar')
    this.navSections = data.data.map((section) => ({
      label: section.label,
      items: section.children.map((item) => ({
        label: item.label,
        icon: ICONS[item.icon] ?? LayoutDashboard,
        routeName: item.route_name,
      })),
    }))
  },
}
</script>
