<template>
  <div
    v-b-tooltip.hover.top="'文字組件'"
    class="ellipsis-text"
  >
    <!-- 移動順序 -->
    <feather-icon
      icon="MoveIcon"
      class="mr-75 cursor-move handle"
    />

    <!-- 編輯用 -->
    <feather-icon
      :id="`${$attrs['id']}-popover`"
      icon="Edit2Icon"
      class="mt-25 cursor-pointer float-right"
    />

    <text-popover
      :target="`${$attrs['id']}-popover`"
      :value="value"
      @input="val => $emit('input', val)"
    />

    {{ value.text }}
  </div>
</template>

<script setup>
import TextPopover from './TextPopover.vue'

// ------------------------------------------------
const props = defineProps({
  value: {
    type: Object,
    default: () => ({
      type: 'text',
      text: 'hello, world',
    }),
  },
})
</script>

<style lang="scss">
.ellipsis-text {
  overflow: hidden;
  white-space: nowrap;
  text-overflow: ellipsis;
}
</style>
