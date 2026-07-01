<template>
  <div>
    <!-- 圖像訊息 -->
    <b-form-group
      label="圖像訊息"
      label-for="image"
      class="m-0"
    >
      <b-img
        v-if="value"
        rounded
        :src="value"
        height="200"
      />

      <b-card
        v-else
        no-body
        class="m-0 cursor-pointer text-center bg-light-secondary"
      >
        <input
          type="file"
          multiple="multiple"
          style="opacity: 0"
          class="position-absolute h-100 w-100"
          @change="handleFileUpload"
        />

        <p class="p-1 mt-1">
          {{ placeholder }}
        </p>
      </b-card>
    </b-form-group>

    <!-- 自訂 Url -->
    <b-button
      size="sm"
      class="mt-1"
      @click="modalShow = !modalShow"
    >
      自訂 Url
    </b-button>

    <b-modal
      :title="`請輸入自訂的 URL 網址`"
      v-model="modalShow"
      ok-only
      ok-title="確定"
      @ok="$emit('input', customUrl)"
    >
      <b-form-input
        v-model="customUrl"
        autofocus
        trim
        placeholder="請輸入 URL 網址"
      />
    </b-modal>
  </div>
</template>

<script setup>
import Vue, { ref } from 'vue'

const props = defineProps({
  value: String,
  order: {
    type: Number,
    default: 0,
  },
  placeholder: {
    type: String,
    default: '檔案大小 < 1mb, 最大長寬：4096 x 4096 px',
  },
})

const emit = defineEmits({
  input: null,
})

const modalShow = ref(false)

const customUrl = ref(null)

const handleFileUpload = event => {
  const files = event.target.files
  if (files.length === 0) return // No file selected
  const file = files[0]

  // Use FileReader to read file content
  const reader = new FileReader()
  reader.readAsDataURL(file) // Convert image file to Base64
  reader.onload = e => { // Emit the file content
    Vue.prototype.$http
      .postForm('/api/backend/upload', {
        file,
        dir: 'upload',
      })
      .then(response => {
        const { location } = response.data

        // Emit the resized and converted file
        emit('input', location)
      })
  }
}
</script>

<style>
</style>

