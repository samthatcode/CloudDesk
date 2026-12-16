<template>
  <div class="rounded-lg border border-subtle bg-surface p-4">
    <div class="flex items-center gap-3">
      <SkeletonBlock v-if="avatar" width="40px" height="40px" circle />
      <div class="flex-1 space-y-2">
        <SkeletonBlock width="50%" height="0.875rem" />
        <SkeletonBlock width="30%" height="0.75rem" />
      </div>
    </div>
    <SkeletonText v-if="lines > 0" class="mt-4" :lines="lines" />
  </div>
</template>

<script>
import SkeletonBlock from './SkeletonBlock.vue'
import SkeletonText from './SkeletonText.vue'

export default {
  name: 'SkeletonCard',
  components: { SkeletonBlock, SkeletonText },
  props: {
    avatar: { type: Boolean, default: true },
    lines: { type: Number, default: 2 },
  },
}
</script>
