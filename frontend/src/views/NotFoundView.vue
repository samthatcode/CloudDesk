<template>
  <div class="flex min-h-screen flex-col items-center justify-center bg-app px-4 text-center">
    <p class="text-sm font-medium text-brand">404</p>
    <h1 class="mt-2 text-lg font-semibold text-primary">Page not found</h1>
    <p class="mt-1 text-sm text-secondary">The page you're looking for doesn't exist.</p>
    <RouterLink
      :to="{ name: 'workspace-dashboard' }"
      class="mt-5 inline-flex h-9 items-center gap-2 rounded-md bg-brand px-4 text-sm font-medium text-on-brand hover:bg-brand-hover"
    >
      Go to dashboard
    </RouterLink>
  </div>
</template>

<script>
export default {
  name: 'NotFoundView',
}
</script>
