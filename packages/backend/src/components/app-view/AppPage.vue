<template>
  <!-- 資料處理 Loading 渲染 -->
  <b-overlay
    :show="record === null || formStore.processing"
    rounded="sm"
    variant="light"
    blur="1px"
    class="pb-1"
  >
    <portal to="pageTitle">
      <slot name="page-title" />
    </portal>

    <div class="d-flex align-items-center justify-content-between">
      <h4
        style="font-weight: 700;"
        class="mb-0"
      >
        <span>{{ headerTitle }}</span>
        <div class="small mt-25">{{ headerSubTitle }}</div>
      </h4>

      <component
        :is="tagActions"
        to="actions"
        class="d-flex align-items-center"
      >
        <b-button
          v-if="$route.query.to || $route.meta.backTo || $route.meta.navActiveLink"
          variant="flat-secondary"
          class="bg-light-secondary"
          @click="$route.query.to && $router.push($route.query.to) || $route.meta.backTo && $router.go(-1) || $router.push({ name: $route.meta.navActiveLink })"
        >
          <feather-icon icon="ChevronsLeftIcon" />
          <span class="d-none d-sm-inline ml-50">{{ t('Previous Page') || '上一頁' }}</span>
        </b-button>

        <slot name="header-action" />

        <div
          v-if="$listeners['submit']"
          :class="{ 'border-left': $route.query.to || $route.meta.backTo || $route.meta.navActiveLink }"
          class="pl-1 d-inline-block ml-1"
        >
          <b-button
            type="button"
            variant="outline-secondary"
            :disabled="formStore.processing"
            class="mr-1"
            @click="resetRecordLocal"
          >
            <feather-icon
              icon="RefreshCcwIcon"
              class="d-inline d-sm-none"
            />
            <span class="d-none d-sm-inline">{{ t('Reset') || '重置' }}</span>
          </b-button>

          <!-- <b-button
            v-if="record?.id"
            variant="flat-danger"
            :disabled="formStore.processing"
            class="bg-light-danger mr-1"
          >
            <b-spinner
              v-if="formStore.processing"
              small
              class="mr-50"
            />
            <feather-icon
              icon="Trash2Icon"
              class="d-inline d-sm-none"
            />
            <span class="d-none d-sm-inline">{{ t('Delete') || '刪除'}}</span>
          </b-button> -->

          <slot
            name="submit-action"
            :on-submit="onSubmitAction"
            :record-local="recordLocal"
          >
            <b-button
              v-if="record !== null "
              :variant="record?.id ? 'flat-primary' : 'primary'"
              :disabled="formStore.processing"
              :class="{ 'bg-light-success': record?.id }"
              @click="onSubmitAction"
            >
              <b-spinner
                v-if="formStore.processing"
                small
                class="mr-50"
              />
              <feather-icon
                icon="SaveIcon"
                class="d-inline d-sm-none"
              />
              <span class="d-none d-sm-inline">{{ t(record?.id ? 'Save' : 'Publish') || (record?.id ? '保存' : '發布')}}</span>
            </b-button>
          </slot>
        </div>
      </component>
    </div>

    <component
      :is="tag"
      no-body
      class="mt-1"
    >
      <b-alert
        :show="formStore.message !== null"
        variant="danger"
      >
        <h4
          v-if="formStore.message !== null"
          class="alert-heading"
        >
          {{ formStore.message }}
        </h4>
      </b-alert>

      <b-card-text>
        <slot
          v-if="record"
          name="form"
          :recordLocal="recordLocal"
        />
      </b-card-text>
    </component>
  </b-overlay>
</template>

<script setup>
import {
  BOverlay, BCard, BCardHeader, BCardBody,
  BButton,
} from 'bootstrap-vue'
import Vue, { ref, watch, getCurrentInstance } from 'vue'
import { useFormStore } from '@/stores/useFormStore'
import cloneDeep from 'lodash.clonedeep'

// ------------------------------------------------
const props = defineProps({
  tag: {
    type: String,
    default: 'div',
  },
  tagActions: {
    type: String,
    default: 'div',
  },
  headerTitle: {
    type: String,
    default: '',
  },
  headerSubTitle: {
    type: String,
    default: '',
  },
  record: {
    type: Object,
    default: () => ({}),
    // required: true,
  },
})

// ------------------------------------------------
const emit = defineEmits({
  // submit(payload) {
  //   // return `true` or `false` to indicate
  //   // validation pass / fail
  // },
  submit: null,
})

// Store 方法 (API)
const formStore = useFormStore()

// 語系
const t = key => Vue.prototype.$t?.(key)

// ------------------------------------------------
// recordLocal
// ------------------------------------------------
// const recordLocal = ref(JSON.parse(JSON.stringify(props.record)))
const recordLocal = ref(cloneDeep(props.record))
const resetRecordLocal = () => {
  // recordLocal.value = JSON.parse(JSON.stringify(props.record))
  recordLocal.value = cloneDeep(props.record)
}
watch(() => props.record, () => {
  resetRecordLocal()
})

const onSubmitAction = () => {
  // const recordData = JSON.parse(JSON.stringify(recordLocal.value))
  const recordData = cloneDeep(recordLocal.value)

  emit('submit', recordData)
}

// 讓外部可以取得屬性, 預設不會暴露
defineExpose({
  recordLocal,
})
</script>
