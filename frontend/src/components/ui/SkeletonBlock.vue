<template>
  <span
    class="inline-block animate-pulse bg-surface-2"
    :class="[circle ? 'rounded-full' : rounded]"
    :style="{ width, height }"
  />
</template>

<script>
export default {
  name: 'SkeletonBlock',
  props: {
    width: { type: String, default: '100%' },
    height: { type: String, default: '1rem' },
    rounded: { type: String, default: 'rounded-md' },
    circle: { type: Boolean, default: false },
  },
}
</script>
