<template>
  <b-overlay
    :show="showLoading"
    rounded="sm"
    variant="light"
    blur="1px"
  >
    <div
      v-b-tooltip.hover.top="'圖片組件'"
      class="text-center"
    >
      <!-- 移動順序 -->
      <feather-icon
        icon="MoveIcon"
        class="mr-75 cursor-move handle float-left"
      />

      <!-- 編輯用 -->
      <feather-icon
        :id="`${$attrs['id']}-popover`"
        icon="Edit2Icon"
        class="mt-25 cursor-pointer float-right"
        style="z-Index: 1000;"
      />

      <image-popover
        :target="`${$attrs['id']}-popover`"
        :value="value"
        @input="val => $emit('input', val)"
        @change-loading="val => showLoading = val"
        @request-upload="() => fileInputRef?.click()"
      />
      <input
        ref="fileInputRef"
        type="file"
        accept="image/*"
        style="display: none"
        @change="handleFileUpload"
      />

      <b-img
        :src="value.url"
        alt="img"
        width="100px"
      />

      <feather-icon
        v-if="value.action"
        icon="ZapIcon"
        size="14"
        class="text-danger ml-25 mb-25"
      />
    </div>
  </b-overlay>
</template>

<script setup>
import Vue from 'vue'
import { ref } from 'vue'

import ImagePopover from './ImagePopover.vue'

// ------------------------------------------------
const props = defineProps({
  value: Object,
})

// ------------------------------------------------
const emit = defineEmits({
  open: null,
  input: null,
})

const showLoading = ref(false)
const fileInputRef = ref(null)

function handleFileUpload(event) {
  const files = event.target.files
  if (!files?.length) return

  const file = files[0]
  showLoading.value = true
  Vue.prototype.$http
    .postForm('/api/backend/upload', { file, folder: 'upload' })
    .then((response) => {
      const { location } = response.data
      if (!location) return

      const updatedValue = props.value
        ? { ...props.value, url: location }
        : { url: location }
      emit('input', updatedValue)
    })
    .catch((err) => {
      console.error('圖片上傳失敗:', err.response?.data ?? err.message)
    })
    .finally(() => {
      showLoading.value = false
      fileInputRef.value && (fileInputRef.value.value = '')
    })
}
</script>

<style lang="scss">
.ellipsis-text {
  overflow: hidden;
  white-space: nowrap;
  text-overflow: ellipsis;
}
</style>
