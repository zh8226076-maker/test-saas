<template>
  <b-input-group class="input-group-merge">
    <flat-pickr
      :config="localConfig"
      :value="value"
      :disabled="disabled"
      :placeholder="placeholder"
      :class="[`form-control-${size}`, inputClass]"
      class="form-control"
      @input="value => $emit('input', value === null ? undefined : value)"
    />
    <b-input-group-append
      v-if="value && disabled === false"
      is-text
    >
      <feather-icon
        icon="XIcon"
        class="cursor-pointer"
        @click="$emit('input', undefined)"
      />
    </b-input-group-append>
  </b-input-group>
</template>

<script setup>
import Vue, { computed, ref, watch, getCurrentInstance } from 'vue'
import flatPickr from 'vue-flatpickr-component'
import { MandarinTraditional } from 'flatpickr/dist/l10n/zh-tw'
import monthSelectPlugin from 'flatpickr/dist/plugins/monthSelect/index.js'

const props = defineProps({
  value: null,
  type: {
    type: [String, null],
    default: 'date',
  },
  config: {
    type: [Object, null],
    default: () => { },
  },
  disabled: {
    type: Boolean,
    default: () => false,
  },
  size: {
    type: String,
    default: 'md',
  },
  placeholder: null,
  inputClass: String,
})

const emit = defineEmits({
  input: null,
})

// Config 設定參數, 依照 type 設定
const localConfig = computed(() => {
  const config = {
    locale: MandarinTraditional,
    time_24hr: true,
    defaultHour: 0,
    minuteIncrement: 30,
  }

  switch (props.type) {
    case 'datetime':
      config.enableTime = true
      break;
    case 'date':
      break;
    case 'time':
      config.noCalendar = true
      break;
    case 'month':
      config.plugins = [
        new monthSelectPlugin({
          shorthand: true,
        })
      ]
      break;
  }

  return { ...config, ...props.config }
})
</script>

<style lang="scss">
// https://flatpickr.js.org/getting-started/
// https://github.com/ankurk91/vue-flatpickr-component/blob/main/README.md
@import "@core/scss/vue/libs/vue-flatpicker.scss";
@import "flatpickr/dist/plugins/monthSelect/style.css";

.form-control:disabled {
  background-color: rgb(248, 248, 248) !important;
}

// 啟用 altInput 模式需要設定
.form-control.input {
  border-radius: 0.357rem !important;
  padding: 0.188rem 0.857rem !important;
  border: 1px solid #d8d6de !important;
}

// 啟用 altInput 模式需要設定
.input-group-merge .form-control:not(:last-child) {
  padding-right: 0 !important;
  border-right: 0 !important;
  border-top-right-radius: 0 !important;
  border-bottom-right-radius: 0 !important;
}
</style>
