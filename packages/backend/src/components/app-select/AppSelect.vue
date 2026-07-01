<template>
  <v-select
    v-bind="$attrs"
    :loading="isLoading"
    :value="value"
    :options="localOption"
    :clearable="clearable"
    :disabled="disabled"
    :filterable="filterable"
    :placeholder="placeholder"
    :getOptionLabel="getOptionLabel"
    @input="value => $emit('input', value === null ? undefined : value)"
    @open="onOpen"
    @close="$emit('close', $event)"
    @option:selecting="$emit('option:selecting', $event)"
    @option:selected="$emit('option:selected', $event)"
  >
    <template #no-options="{ search, searching, loading }">
      <span v-if="props['search']">輸入關鍵字搜索資料...</span>
      <span v-else>Sorry, no matching options.</span>
    </template>

    <template #option="ctx">
      <slot
        name="option"
        v-bind="ctx"
      />
    </template>
  </v-select>
</template>

<script setup>
import Vue, { ref, watch } from 'vue'
import vSelect from 'vue-select'

// ------------------------------------------------
const props = defineProps({
  value: [String, Number, Array, null],
  http: Object,
  options: Array,
  clearable: {
    type: Boolean,
    default: true,
  },
  disabled: {
    type: Boolean,
    default: false
  },
  filterable: {
    type: Boolean,
    default: true
  },
  placeholder: {
    type: String,
    default: ""
  },
  getOptionLabel: Function,
})

// ------------------------------------------------
const emit = defineEmits({
  open: null,
})

// 組件選項
const localOption = ref(props.options)

// 組件狀態
const isLoading = ref(false)

//
const makeHttpRequest = () => {
  isLoading.value = true

  Vue.prototype
    .$http({
      method: props.http?.method,
      url: props.http?.url,
    })
    .then(response => {
      localOption.value = props.http?.then(response)
    })
    .finally(() => isLoading.value = false)
}

// 監聽外部傳入的選項
watch(() => props.options, newValue => {
  localOption.value = newValue
})

// 處理開啟選單的事件
const onOpen = event => {
  if (props.http?.lazy) makeHttpRequest()

  emit('open', event)
}

// 如果 props 提供了 http 配置，則執行HTTP請求
if (props.http && (!props.http?.lazy || props.value)) {
  makeHttpRequest()
}

// 讓外部可以取得屬性, 預設不會暴露
defineExpose({
  options: localOption,
})
</script>

<style lang="scss">
@import "@core/scss/vue/libs/vue-select.scss";

.input-group .vs__dropdown-toggle {
  padding-right: 0 !important;
  border-right: 0 !important;
  border-top-right-radius: 0 !important;
  border-bottom-right-radius: 0 !important;
}

// placeholder specific scss
.v-select {
  .vs__search {
    &::placeholder {
      color: rgba($black, 0.5) !important;
    }
  }
}
</style>
