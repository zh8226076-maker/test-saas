<template>
  <div>
    <slot
      name="action"
      :upload="() => fileInput.click()"
    >
      <b-card
        :img-src="value"
        img-height="100%"
        img-width="100%"
        no-body
        style="border: 1px solid #d8d6de;"
        class="d-flex align-items-center justify-content-center rounded-0 m-0 cursor-pointer"
        @click="fileInput.click()"
      >
        <div
          v-if="!value"
          class="text-muted"
        >
          {{ placeholder }}
        </div>
      </b-card>
    </slot>
    <input
      ref="fileInput"
      type="file"
      :accept="accept"
      style="display: none;"
      @change="event => {
        handleFileUpload(event)

        fileInput.value = null
      }"
    >
  </div>
</template>

<script setup>
import Vue, { ref } from 'vue'
import axios from '@axios'

const props = defineProps({
  uploadUrl: String,
  uploadPath: String,
  value: null,
  accept: String,
  zoom: null,
  size: null,
  width: null,
  height: null,
  placeholder: String,
})

const emit = defineEmits({
  input: null,
})

const fileInput = ref(null)

const handleFileUpload = event => {
  const files = event.target.files
  if (files.length === 0) return // No file selected
  const file = files[0]

  // Use FileReader to read file content
  const reader = new FileReader()
  reader.readAsDataURL(file) // Convert image file to Base64
  reader.onload = e => { // Emit the file content
    // if (!props.size && (!props.width || !props.height)) {
    //   emit('input', e.target.result)
    //   return
    // }

    // Create an Image object
    const img = new Image()
    img.src = e.target.result

    img.onload = () => {
      // Create a canvas element
      const canvas = document.createElement('canvas')
      const ctx = canvas.getContext('2d')

      // Set the canvas size
      canvas.width = (props.width || props.size || img.width) * (parseFloat(props.zoom) || 1)
      canvas.height = (props.height || props.size || img.height) * (parseFloat(props.zoom) || 1)

      // Draw the image onto the canvas at the new size
      ctx.drawImage(img, 0, 0, canvas.width, canvas.height)

      //
      if (props.uploadUrl) {
        // 將 canvas 轉換為 Blob
        canvas.toBlob(async (blob) => {
          if (!blob) {
            Vue.swal.fire('上傳失敗', 'Canvas is empty', 'error')
            return
          }

          // 準備 FormData
          const formData = new FormData()
          if (props.uploadPath) formData.append('folder', props.uploadPath)
          formData.append('file', blob, file.name)

          try {
            // 使用 axios 發送 POST 請求
            const response = await axios.post(props.uploadUrl, formData, {
              headers: {
                'Content-Type': 'multipart/form-data',
                // 如果需要驗證，添加其他標頭
                // 'Authorization': `Bearer YOUR_TOKEN`,
              },
            })

            // 假設 API 返回上傳後的圖片 URL
            emit('input', response.data.location) // 根據 API 回應調整
          } catch (uploadError) {
            Vue.swal.fire('上傳失敗', uploadError, 'error')
          }
        }, file.type, 1)
      }

      // Convert the canvas to a Base64 string
      const resizedImageDataURL = canvas.toDataURL(file.type, 1)

      // Emit the resized and converted file
      emit('input', resizedImageDataURL)
    }
  }
}
</script>

<style>
</style>
