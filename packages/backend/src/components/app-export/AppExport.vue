<template>
  <b-button
    v-ripple.400="'rgba(255, 255, 255, 0.15)'"
    variant="outline-primary"
    class="text-nowrap"
    @click.stop.prevent="exportAction"
  >
    匯出
  </b-button>
</template>

<script setup>
import Vue, { ref } from 'vue'

// ------------------------------------------------
const props = defineProps({
  http: Object,
  filename: String,
})

// 下載檔案
const downLoadBlob = (data, filename) => {
  const url = URL.createObjectURL(new Blob([data], { type: 'application/vnd.ms-excel' }))
  const fileLink = document.createElement('a')
  fileLink.href = url
  fileLink.setAttribute('download', filename)
  document.body.appendChild(fileLink)
  fileLink.click()
  fileLink.parentNode.removeChild(fileLink)
}

// 匯出
const exportAction = () => {
  Vue.swal.fire({
    title: `匯出中，請稍候！`,
    allowOutsideClick: false,
    willOpen: () => {
      Vue.swal.showLoading()
    },
  })

  Vue.prototype
    .$http({
      method: props.http?.method,
      url: props.http?.url,
      responseType: 'blob',
    })
    .then(response => {
      downLoadBlob(props.http?.then(response), props.filename || `${new Date().getTime()}-export.xlsx`)

      Vue.swal.close();
    })
    .catch(error => {
      console.error(error.response);
      Vue.swal.fire({
        title: `Excel 匯入失敗`,
        type: 'error',
      })
    })
}
</script>

<style>
</style>
