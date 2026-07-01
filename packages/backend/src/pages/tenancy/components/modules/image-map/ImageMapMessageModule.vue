<template>
  <b-overlay
    :show="showLoading"
    rounded="sm"
    variant="light"
    blur="1px"
  >
    <!-- 影像地圖 -->
    <b-form-group
      label="影像地圖"
      label-for="image"
      class="m-0"
    >
      <div v-if="value?.baseUrl">
        <!-- 新增區域 -->
        <b-button
          class="mb-1"
          variant="danger"
          @click="value?.actions.push({ type: 'message', text: 'text', area: { x: 0, y: 0, width: 200, height: 200 } })"
        >
          新增區域
        </b-button>

        <!-- 影像地圖操作 -->
        <ImageMapMessageModuleHandler v-model="value" />
      </div>

      <b-card
        v-else
        no-body
        class="m-0 cursor-pointer text-center bg-light-secondary"
      >
        <input
          type="file"
          accept="image/*"
          style="opacity: 0;"
          class="position-absolute h-100 w-100"
          @change="inputImageRenderer"
        >

        <p class="p-1 mt-1">
          {{ placeholder }}
        </p>
      </b-card>
    </b-form-group>
  </b-overlay>
</template>

<script setup>
import Vue, { ref, computed } from 'vue'
import ImageMapMessageModuleHandler from './ImageMapMessageModuleHandler.vue'

const props = defineProps({
  value: {
    type: Object,
    default: () => ({
      baseUrl: null,
      actions: [],
    }),
  },
  order: {
    type: Number,
    default: 0,
  },
  placeholder: {
    type: String,
    default: '檔案大小 < 1mb, 最大長寬：1040 x 1040 px',
  },
})

const emit = defineEmits({
  input: null,
})

const showLoading = ref(false)

const inputImageRenderer = event => {
  const files = event.target.files
  if (files.length === 0) return // No file selected
  const file = files[0]

  if (file.size >= 1048576) {
    Vue.swal.fire({
      title: '超過檔案最大限制',
      html: '<span>大小需要再 <code>1MB</code> 以下</span>',
      icon: 'error',
    })
    return
  }

  // Use FileReader to read file content
  const reader = new FileReader()
  reader.readAsDataURL(file)
  reader.onload = e => {
    const data = e.target.result
    const image = new Image()
    image.setAttribute('src', data)
    image.onload = () => {
      const w = image.width
      const h = image.height
      // 驗證檢查
      if ((w !== 1040 || h !== 1040)) {
        Vue.swal.fire({
          title: '小於圖片長寬限制',
          html: '<span>大小需要為 <code>1040x1040</code></span>',
          icon: 'error',
        })
        return
      }

      showLoading.value = true
      // 上傳圖片

      Vue.prototype.$http
        .postForm('/api/backend/upload/imagemap', {
          file,
        })
        .then(response => {
          const { location, base_url } = response.data

          // Emit the resized and converted file
          emit('input', { ...props.value, previewUrl: location, baseUrl: base_url })
        })
        .finally(() => showLoading.value = false)
    }
  }
}
</script>
