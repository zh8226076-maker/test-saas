<template>
  <b-sidebar
    :visible="value"
    :no-close-on-backdrop="loading"
    backdrop
    right
    bg-variant="white"
    sidebar-class="sidebar-lg"
    @hidden="onHidden"
    @change="emit('change')"
  >
    <template #header="{ hide }">
      <div class="d-flex justify-content-between align-items-center w-100">
        <h5 class="mb-0">
          {{ headerTitle }}
        </h5>

        <feather-icon
          class="cursor-pointer"
          icon="XIcon"
          size="16"
          @click="loading ? null : hide"
        />
      </div>
    </template>

    <template #default="{ hide }">
      <b-overlay
        :show="record === null || formStore.processing || loading"
        rounded="sm"
        variant="light"
        blur="1px"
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

          <!-- Form Actions -->
          <div
            v-if="$listeners['submit']"
            class="d-flex m-1"
          >
            <b-button
              variant="primary"
              class="mr-1"
              type="submit"
            >
              {{ record?.id ? '保存' : '發布' }}
            </b-button>
            <b-button
              type="reset"
              variant="outline-secondary"
            >
              重置
            </b-button>
          </div>
        </b-form>
      </b-overlay>
    </template>
  </b-sidebar>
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
  loading: Boolean,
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
