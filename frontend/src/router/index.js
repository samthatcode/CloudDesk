import { createRouter, createWebHistory } from 'vue-router'

import { useAuthStore } from '@/stores/auth'

const routes = [
  {
    path: '/login',
    name: 'login',
    component: () => import('@/views/auth/LoginView.vue'),
    meta: { guestOnly: true },
  },
  {
    path: '/register',
    name: 'register',
    component: () => import('@/views/auth/RegisterView.vue'),
    meta: { guestOnly: true },
  },
  {
    path: '/no-organization',
    name: 'no-organization',
    component: () => import('@/views/NoOrganizationView.vue'),
    meta: { requiresAuth: true, skipOrganizationCheck: true },
  },
  {
    path: '/accept-invite/:token',
    name: 'accept-invite',
    component: () => import('@/views/AcceptInviteView.vue'),
  },
  {
    path: '/',
    component: () => import('@/layouts/OrgWorkspaceLayout.vue'),
    meta: { requiresAuth: true },
    children: [
      { path: '', name: 'workspace-dashboard', component: () => import('@/views/workspace/DashboardView.vue') },
      {
        path: 'tickets',
        name: 'workspace-tickets',
        component: () => import('@/views/workspace/TicketsListView.vue'),
      },
      {
        path: 'tickets/:id',
        name: 'workspace-ticket-detail',
        component: () => import('@/views/workspace/TicketDetailView.vue'),
      },
      {
        path: 'customers',
        name: 'workspace-customers',
        component: () => import('@/views/workspace/CustomersListView.vue'),
      },
      {
        path: 'knowledge-base',
        name: 'workspace-knowledge-base',
        component: () => import('@/views/workspace/KnowledgeBaseListView.vue'),
      },
      {
        path: 'departments',
        name: 'workspace-departments',
        component: () => import('@/views/workspace/DepartmentsListView.vue'),
      },
      {
        path: 'categories',
        name: 'workspace-categories',
        component: () => import('@/views/workspace/CategoriesListView.vue'),
      },
      {
        path: 'tags',
        name: 'workspace-tags',
        component: () => import('@/views/workspace/TagsListView.vue'),
      },
      {
        path: 'members',
        name: 'workspace-members',
        component: () => import('@/views/workspace/MembersListView.vue'),
      },
      {
        path: 'reports',
        name: 'workspace-reports',
        component: () => import('@/views/workspace/ReportsView.vue'),
      },
      {
        path: 'settings',
        name: 'workspace-settings',
        component: () => import('@/views/workspace/OrganizationSettingsView.vue'),
      },
      {
        path: 'account',
        name: 'workspace-account',
        component: () => import('@/views/AccountSettingsView.vue'),
      },
    ],
  },
  {
    path: '/admin',
    component: () => import('@/layouts/PlatformAdminLayout.vue'),
    meta: { requiresAuth: true, requiresPlatformAdmin: true, skipOrganizationCheck: true },
    children: [
      {
        path: '',
        name: 'admin-dashboard',
        component: () => import('@/views/admin/AdminDashboardView.vue'),
        meta: { title: 'Platform Admin Dashboard' },
      },
      {
        path: 'organizations',
        name: 'admin-organizations',
        component: () => import('@/views/admin/OrganizationsListView.vue'),
        meta: { title: 'Organizations' },
      },
      {
        path: 'users',
        name: 'admin-users',
        component: () => import('@/views/admin/PlatformUsersView.vue'),
        meta: { title: 'Platform Users' },
      },
      {
        path: 'settings',
        name: 'admin-settings',
        component: () => import('@/views/admin/PlatformSettingsView.vue'),
        meta: { title: 'Platform Settings' },
      },
      {
        path: 'account',
        name: 'admin-account',
        component: () => import('@/views/AccountSettingsView.vue'),
      },
    ],
  },
  {
    path: '/portal/login',
    name: 'portal-login',
    component: () => import('@/views/portal/PortalLoginView.vue'),
    meta: { portal: true },
  },
  {
    path: '/portal/verify/:token',
    name: 'portal-verify',
    component: () => import('@/views/portal/PortalVerifyView.vue'),
    meta: { portal: true },
  },
  {
    path: '/portal',
    component: () => import('@/layouts/PortalLayout.vue'),
    meta: { portal: true },
    children: [
      { path: '', redirect: { name: 'portal-tickets' } },
      {
        path: 'tickets',
        name: 'portal-tickets',
        component: () => import('@/views/portal/PortalTicketsListView.vue'),
      },
      {
        path: 'tickets/:id',
        name: 'portal-ticket-detail',
        component: () => import('@/views/portal/PortalTicketDetailView.vue'),
      },
    ],
  },
  {
    path: '/:pathMatch(.*)*',
    name: 'not-found',
    component: () => import('@/views/NotFoundView.vue'),
  },
]

const router = createRouter({
  history: createWebHistory(),
  routes,
})

/**
 * Where an authenticated user lands when no more specific redirect applies. Platform admins
 * hold no organization membership by design (that's a separate identity from tenant roles), so
 * sending them into the org workspace would immediately bounce them to "no organization".
 */
export function homeRouteFor(auth) {
  return { name: auth.isPlatformAdmin ? 'admin-dashboard' : 'workspace-dashboard' }
}

router.beforeEach(async (to) => {
  // The customer portal is a completely separate identity (usePortalAuthStore) — it never
  // touches staff auth, so it skips this guard entirely and manages its own redirect in
  // PortalLayout.vue, the same way AcceptInviteView handles its own ad hoc auth flow.
  if (to.meta.portal) {
    return true
  }

  const auth = useAuthStore()
  await auth.bootstrap()

  if (to.meta.guestOnly && auth.isAuthenticated) {
    return homeRouteFor(auth)
  }

  if (to.meta.requiresAuth && !auth.isAuthenticated) {
    return { name: 'login', query: { redirect: to.fullPath } }
  }

  if (to.meta.requiresPlatformAdmin && !auth.isPlatformAdmin) {
    return homeRouteFor(auth)
  }

  if (
    to.meta.requiresAuth &&
    !to.meta.skipOrganizationCheck &&
    !auth.currentOrganization &&
    !auth.isPlatformAdmin
  ) {
    return { name: 'no-organization' }
  }

  if (to.name === 'no-organization' && (auth.currentOrganization || auth.isPlatformAdmin)) {
    return homeRouteFor(auth)
  }

  return true
})

export default router
