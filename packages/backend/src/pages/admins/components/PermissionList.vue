<template>
  <!-- https://github.com/wsfe/vue-tree -->
  <b-overlay :show="show">
    <CTree
      v-bind="$attrs"
      default-expand-all
      checkable
      empty-text="無資料"
      :cascade="false"
      :data="options"
      :value="value"
      class="w-100"
      @input="value => $emit('input', value)"
    />
  </b-overlay>
</template>

<script setup>
import Vue, { ref } from 'vue'
import CTree from '@wsfe/ctree'

// ------------------------------------------------
const props = defineProps({
  value: [Array, null],
})

// ------------------------------------------------
const emit = defineEmits({
  open: null,
})

const show = ref(true)

const options = ref([])

// 取得設定參數
Vue.prototype.$http
  .get('/api/backend/auth/permissions')
  .then(response => options.value = response.data.data)
  .finally(() => show.value = false)
</script>

<style>
@import "@wsfe/ctree/dist/ctree.css";
</style>
