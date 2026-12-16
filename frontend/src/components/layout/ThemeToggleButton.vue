<template>
  <button
    type="button"
    class="flex h-9 w-9 items-center justify-center rounded-md border border-default text-secondary transition hover:bg-surface-2 hover:text-primary"
    :title="`Theme: ${themeMode} (click to change)`"
    @click="cycle()"
  >
    <Sun v-if="themeMode === 'light'" :size="16" />
    <Moon v-else-if="themeMode === 'dark'" :size="16" />
    <Monitor v-else :size="16" />
  </button>
</template>

<script>
import { Monitor, Moon, Sun } from "@lucide/vue";
import { mapActions, mapState } from "pinia";

import { useThemeStore } from "@/stores/theme";

export default {
  name: "ThemeToggleButton",
  components: { Monitor, Moon, Sun },
  computed: {
    ...mapState(useThemeStore, { themeMode: "mode" }),
  },
  methods: {
    ...mapActions(useThemeStore, ["cycle"]),
  },
};
</script>
