<template>
  <div>
    <b-form-group
      label="按鈕連結"
      label-for="uri"
      description="觸發的連結"
    >
      <b-form-textarea
        id="uri"
        v-model="value.uri"
        rows="2"
        size="sm"
      />
    </b-form-group>

    <AppSelect
      placeholder="快速載入連結"
      :value="null"
      :options="quickUriOptions"
      class="select-size-sm mb-1"
      @input="val => value.uri = val.value"
    >
      <template #option="{ label, icon }">
        <feather-icon
          :icon="icon"
          size="16"
          class="align-middle mr-50"
        />
        <span> {{ label }}</span>
      </template>
    </AppSelect>
  </div>
</template>

<script setup>
import AppSelect from '@/components/app-select/AppSelect.vue'

const props = defineProps({
  value: {
    type: Object,
    default: () => ({
      uri: null,
    }),
  },
})

const emit = defineEmits({
  input: null,
})

const quickUriOptions = [
  { icon: 'LinkIcon', label: '分享官方帳號', value: 'line://nv/recommendOA/@{{輸入加好友ID}}' },
  { icon: 'LinkIcon', label: '開啟QRCODE', value: 'https://line.me/R/nv/QRCodeReader' },
]
</script>

<style>
</style>
