<template>
  <div class="flex min-h-screen bg-app">
    <aside class="hidden w-60 shrink-0 border-r border-subtle bg-surface p-4 lg:block">
      <div class="flex items-center gap-2 pb-6">
        <SkeletonBlock width="28px" height="28px" rounded="rounded-md" />
        <SkeletonBlock width="100px" height="1rem" />
      </div>
      <div class="space-y-2">
        <SkeletonBlock v-for="item in 6" :key="item" height="2rem" rounded="rounded-md" />
      </div>
    </aside>

    <div class="flex min-w-0 flex-1 flex-col">
      <header class="flex h-14 shrink-0 items-center justify-between border-b border-subtle bg-surface px-4">
        <SkeletonBlock width="160px" height="1.25rem" />
        <SkeletonBlock width="32px" height="32px" circle />
      </header>

      <main class="flex-1 space-y-4 p-4 lg:p-6">
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
          <SkeletonCard v-for="card in 4" :key="card" :avatar="false" :lines="1" />
        </div>
        <SkeletonCard :avatar="false" :lines="5" />
      </main>
    </div>
  </div>
</template>

<script>
import SkeletonBlock from '@/components/ui/SkeletonBlock.vue'
import SkeletonCard from '@/components/ui/SkeletonCard.vue'

export default {
  name: 'AppShellSkeleton',
  components: { SkeletonBlock, SkeletonCard },
}
</script>
