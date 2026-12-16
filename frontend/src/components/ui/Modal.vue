<template>
  <Teleport to="body">
    <div v-if="modelValue" class="fixed inset-0 z-50 flex items-end justify-center md:items-center">
      <div class="absolute inset-0 bg-overlay/50" @click="close" />

      <div
        class="relative flex max-h-[90vh] w-full flex-col overflow-hidden bg-surface shadow-lg md:max-w-lg md:rounded-xl"
        :class="fullScreenOnMobile ? 'h-full rounded-t-xl md:h-auto' : 'rounded-t-xl'"
      >
        <div class="flex items-center justify-between border-b border-subtle px-4 py-3">
          <h2 class="text-base font-semibold text-primary">{{ title }}</h2>
          <button
            type="button"
            class="flex h-8 w-8 items-center justify-center rounded-md text-secondary hover:bg-surface-2 hover:text-primary"
            @click="close"
          >
            <X :size="16" />
          </button>
        </div>

        <div class="flex-1 overflow-y-auto p-4">
          <slot />
        </div>
      </div>
    </div>
  </Teleport>
</template>

<script>
import { X } from '@lucide/vue'

export default {
  name: 'Modal',
  components: { X },
  props: {
    modelValue: { type: Boolean, default: false },
    title: { type: String, default: '' },
    fullScreenOnMobile: { type: Boolean, default: true },
  },
  emits: ['update:modelValue'],
  methods: {
    close() {
      this.$emit('update:modelValue', false)
    },
  },
}
</script>
