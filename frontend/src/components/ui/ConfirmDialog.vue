<template>
  <Modal :model-value="modelValue" :title="title" :full-screen-on-mobile="false" @update:model-value="$emit('update:modelValue', $event)">
    <p class="text-sm text-secondary">{{ description }}</p>
    <div class="mt-5 flex justify-end gap-2">
      <button
        type="button"
        class="h-9 rounded-md border border-default px-4 text-sm font-medium text-primary hover:bg-surface-2"
        @click="$emit('update:modelValue', false)"
      >
        Cancel
      </button>
      <button
        type="button"
        :disabled="loading"
        class="flex h-9 items-center gap-2 rounded-md px-4 text-sm font-medium text-on-brand transition disabled:cursor-not-allowed disabled:opacity-50"
        :class="danger ? 'bg-danger hover:opacity-90' : 'bg-brand hover:bg-brand-hover'"
        @click="$emit('confirm')"
      >
        <LoaderCircle v-if="loading" :size="16" class="animate-spin" />
        {{ confirmLabel }}
      </button>
    </div>
  </Modal>
</template>

<script>
import { LoaderCircle } from '@lucide/vue'

import Modal from './Modal.vue'

export default {
  name: 'ConfirmDialog',
  components: { LoaderCircle, Modal },
  props: {
    modelValue: { type: Boolean, default: false },
    title: { type: String, default: 'Are you sure?' },
    description: { type: String, default: '' },
    confirmLabel: { type: String, default: 'Delete' },
    danger: { type: Boolean, default: true },
    loading: { type: Boolean, default: false },
  },
  emits: ['update:modelValue', 'confirm'],
}
</script>
