<template>
  <div>
    <!-- 文字訊息 -->
    <b-form-group
      label="文字訊息"
      label-for="text"
    >
      <b-form-textarea
        id="text"
        v-model="value.text"
        placeholder="不可超過 1600 個字元"
        rows="5"
      />
    </b-form-group>

    <div
      v-for="(action, actionIndex) in value.actions"
      :key="`action-${actionIndex}`"
    >
      <b-badge
        :id="`text-action-popover-target-${actionIndex}`"
        href="#"
        variant="success"
        block
        :style="{ zIndex: 1 }"
        class="mb-50"
      >
        <span>動作 {{ actionIndex + 1 }}</span>
      </b-badge>

      <AppActionPopover
        :target="`text-action-popover-target-${actionIndex}`"
        v-model="value.actions[actionIndex]"
        @delete-handler="() => value.actions.splice(actionIndex, 1)"
      />
    </div>

    <b-button
      size="sm"
      variant="success"
      block
      :disabled="value.actions.length >= limit"
      class="mt-50"
      @click="addButtonAction(value.actions)"
    >
      新增按鈕
    </b-button>
  </div>
</template>

<script setup>
import { ref, watch } from 'vue'

import AppActionPopover from '@/pages/tenancy/components/AppActionPopover.vue'

const props = defineProps({
  value: {
    type: Object,
    default: () => ({
      text: null,
      actions: [],
    }),
  },
  limit: {
    type: Number,
    default: 5,
  }
})

const emit = defineEmits({
  input: null,
})

const addButtonAction = item => {
  if (item.length > props.limit) return

  item.push({
    type: 'message',
  })
}

watch(() => props.value, value => {
  emit('input', value)
}, { deep: true })
</script>

<style>
</style>
