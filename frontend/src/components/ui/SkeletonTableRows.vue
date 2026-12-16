<template>
  <tbody>
    <tr v-for="row in rows" :key="row" class="h-11 border-b border-subtle">
      <td v-for="col in columns" :key="col" class="px-3">
        <SkeletonBlock height="0.875rem" :width="col === 1 ? '70%' : '50%'" />
      </td>
    </tr>
  </tbody>
</template>

<script>
import SkeletonBlock from './SkeletonBlock.vue'

export default {
  name: 'SkeletonTableRows',
  components: { SkeletonBlock },
  props: {
    rows: { type: Number, default: 5 },
    columns: { type: Number, default: 4 },
  },
}
</script>
