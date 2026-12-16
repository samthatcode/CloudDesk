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
import { Building2, LayoutDashboard, Settings, Users } from '@lucide/vue'

import AppSidebar from '@/components/layout/AppSidebar.vue'
import AppTopbar from '@/components/layout/AppTopbar.vue'

export default {
  name: 'PlatformAdminLayout',
  components: { AppSidebar, AppTopbar },
  data() {
    return {
      mobileSidebarOpen: false,
      navSections: [
        {
          label: 'Platform',
          items: [
            { label: 'Dashboard', icon: LayoutDashboard, routeName: 'admin-dashboard' },
            { label: 'Organizations', icon: Building2, routeName: 'admin-organizations' },
            { label: 'Platform Users', icon: Users, routeName: 'admin-users' },
          ],
        },
        {
          label: 'Settings',
          items: [
            { label: 'Platform Settings', icon: Settings, routeName: 'admin-settings' },
          ],
        },
      ],
    }
  },
}
</script>
