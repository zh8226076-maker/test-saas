<template>
  <div v-b-tooltip.hover.top="'按鈕組件'">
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

    <button-popover
      :target="`${$attrs['id']}-popover`"
      :value="value"
      @input="val => $emit('input', val)"
    />

    {{ value.action?.label }}

    <feather-icon
      v-if="value.action"
      icon="ZapIcon"
      size="14"
      class="text-danger ml-25 mb-25"
    />
  </div>
</template>

<script setup>
import ButtonPopover from './ButtonPopover.vue'

// ------------------------------------------------
const props = defineProps({
  value: {
    type: Object,
    default: () => ({
      action: {
        type: 'uri',
        label: 'action',
        uri: 'http://linecorp.com/',
      },
    }),
  },
})
</script>
