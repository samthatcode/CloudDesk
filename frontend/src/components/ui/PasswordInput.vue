<template>
  <div class="relative">
    <input
      :id="id"
      :value="modelValue"
      :type="visible ? 'text' : 'password'"
      :required="required"
      :autocomplete="autocomplete"
      class="h-9 w-full rounded-md border bg-inset px-3 pr-9 text-sm text-primary focus:border-brand"
      :class="invalid ? 'border-danger' : 'border-default'"
      @input="$emit('update:modelValue', $event.target.value)"
    />
    <button
      type="button"
      tabindex="-1"
      class="absolute inset-y-0 right-0 flex w-9 items-center justify-center text-tertiary hover:text-primary"
      :aria-label="visible ? 'Hide password' : 'Show password'"
      @click="visible = !visible"
    >
      <EyeOff v-if="visible" :size="16" />
      <Eye v-else :size="16" />
    </button>
  </div>
</template>

<script>
import { Eye, EyeOff } from '@lucide/vue'

export default {
  name: 'PasswordInput',
  components: { Eye, EyeOff },
  props: {
    modelValue: { type: String, default: '' },
    id: { type: String, default: undefined },
    required: { type: Boolean, default: false },
    autocomplete: { type: String, default: 'current-password' },
    invalid: { type: Boolean, default: false },
  },
  emits: ['update:modelValue'],
  data() {
    return { visible: false }
  },
}
</script>
