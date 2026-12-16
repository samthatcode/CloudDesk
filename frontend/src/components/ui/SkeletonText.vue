<template>
  <div class="space-y-2">
    <SkeletonBlock
      v-for="line in lines"
      :key="line"
      height="0.875rem"
      :width="line === lines ? lastLineWidth : '100%'"
    />
  </div>
</template>

<script>
import SkeletonBlock from './SkeletonBlock.vue'

export default {
  name: 'SkeletonText',
  components: { SkeletonBlock },
  props: {
    lines: { type: Number, default: 3 },
    lastLineWidth: { type: String, default: '60%' },
  },
}
</script>
