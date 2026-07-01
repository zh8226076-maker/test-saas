<template>
  <b-modal
    :visible="value"
    hide-footer
    @hidden="onHidden"
  >
    <b-form
      @submit.prevent="onSubmitAction"
      @reset.prevent="resetRecordLocal"
    >
      <slot
        v-if="record"
        name="form"
        :recordLocal="recordLocal"
      />
    </b-form>
  </b-modal>
</template>

<script setup>
import Vue, { ref, watch, getCurrentInstance } from 'vue'
import { useFormStore } from '@/stores/useFormStore'
import cloneDeep from 'lodash.clonedeep'

// ------------------------------------------------
const props = defineProps({
  headerTitle: {
    type: String,
    default: '',
  },
  value: {
    type: Boolean,
    default: false,
  },
  record: null,
})

// ------------------------------------------------
const emit = defineEmits({
  input: null,
  hidden: null,
  change: null,
  submit: null,
})

// Store 方法 (API)
const formStore = useFormStore()

// 資料定義
const onHidden = () => {
  emit('input', false)

  emit('hidden')
}

// ------------------------------------------------
// recordLocal
// ------------------------------------------------
const recordLocal = ref(cloneDeep(props.record))
const resetRecordLocal = () => recordLocal.value = cloneDeep(props.record)
watch(() => props.record, () => resetRecordLocal())

// 送出表單
const onSubmitAction = () => {
  const recordData = cloneDeep(recordLocal.value)

  emit('submit', recordData)
}
</script>
