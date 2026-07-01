<template>
  <div>
    <b-card title="基本設定">
      <b-form-group
        label="選單名稱"
        label-for="name"
        :invalid-feedback="formStore.errors['name']"
        :state="formStore.invalid('name')"
      >
        <b-form-input
          id="name"
          v-model="value.name"
          :disabled="disabled"
          placeholder="name"
          class="col-12 col-md-6"
          @change="formStore.validate(value, 'name')"
        />
      </b-form-group>

      <b-form-group
        label="選單列顯示文字"
        label-for="chat_bar_text"
        :invalid-feedback="formStore.errors['chat_bar_text']"
        :state="formStore.invalid('chat_bar_text')"
      >
        <template #label>
          <div class="d-flex align-items-center">
            選單列顯示文字
            <feather-icon
              v-b-tooltip.hover.top="'顯示於聊天室下方的選單列中的文字'"
              icon="HelpCircleIcon"
              class="text-muted cursor-pointer ml-25"
            />
          </div>
        </template>

        <b-form-input
          id="chat_bar_text"
          v-model="value.chat_bar_text"
          :disabled="disabled"
          placeholder="chat_bar_text"
          class="col-12 col-md-6"
          @change="formStore.validate(value, 'chat_bar_text')"
        />
      </b-form-group>

      <b-form-group
        label="預設顯示方式"
        label-for="selected"
        :invalid-feedback="formStore.errors['selected']"
        :state="formStore.invalid('selected')"
      >
        <template #label>
          <div class="d-flex align-items-center">
            預設顯示方式
            <feather-icon
              v-b-tooltip.hover.top="'您可預設當使用者開啟聊天訊息時是否要顯示圖文選單'"
              icon="HelpCircleIcon"
              class="text-muted cursor-pointer ml-25"
            />
          </div>
        </template>

        <b-form-radio-group
          v-model="value.selected"
          :disabled="disabled"
          :options="[
            { text: '顯示', value: true },
            { text: '隱藏', value: false }
          ]"
          @change="formStore.validate(value, 'selected')"
        />
      </b-form-group>

      <b-form-group
        label="選單類型"
        label-for="type"
        :invalid-feedback="formStore.errors['type']"
        :state="formStore.invalid('type')"
      >
        <b-form-radio-group
          v-model="value.type"
          :disabled="disabled"
          :options="[
            { text: '常態性運行選單', value: 'normal' },
            { text: '限定期間運行選單', value: 'period' },
            { text: '頁面選單', value: 'page' },
          ]"
          @change="formStore.validate(value, 'type')"
        />
      </b-form-group>

      <b-form-group
        v-if="value.type !== 'page'"
        label="選單運行期間"
        label-for="period"
      >
        <div class="d-flex align-items-center my-1">
          <small class="text-nowrap text-muted mr-1">開始時間</small>
          <AppFlatPickr
            v-model="value.starts_at"
            type="datetime"
            size="sm"
            placeholder="起始"
            :disabled="value.type !== 'period' || disabled"
            :config="{ defaultHour: 0, defaultMinute: 0, altFormat: 'Y-m-d H:i', altInput: true, dateFormat: 'Z' }"
            input-class="col-12 col-md-6"
            @input="formStore.validate(value, 'starts_at')"
          />
        </div>

        <div class="d-flex align-items-center">
          <small class="text-nowrap text-muted mr-1">結束時間</small>
          <AppFlatPickr
            v-model="value.ends_at"
            type="datetime"
            size="sm"
            placeholder="截止"
            :disabled="value.type !== 'period' || disabled"
            :config="{ defaultHour: 23, defaultMinute: 59, defaultSeconds: 59, altFormat: 'Y-m-d H:i', altInput: true, dateFormat: 'Z' }"
            input-class="col-12 col-md-6"
            @input="formStore.validate(value, 'ends_at')"
          />
        </div>
      </b-form-group>
    </b-card>

    <b-card title="圖文上傳與版型設定">
      <b-form-group
        label="選單類型"
        label-for="selected"
      >
        <b-form-radio-group
          v-model="value.size"
          :disabled="disabled"
          :options="[
            { text: 'Compact', value: 'compact' },
            { text: 'Large', value: 'large' }
          ]"
          @change="emit('input', Object.assign({}, value, {
            image: null,
            areas: [],
          }))"
        />
      </b-form-group>

      <b-alert
        variant="success"
        show
      >
        <div class="alert-body">
          <feather-icon
            class="mr-25"
            icon="AlertCircleIcon"
          />
          <span
            v-if="value.size === 'compact'"
            class="text-dark"
          >
            上傳小於 1 MB 的 JPG、JPEG 或 PNG 檔。<br>適用的圖片規格：2500 x 843、1200 x 405、800 x 270。
          </span>
          <span
            v-if="value.size === 'large'"
            class="text-dark"
          >
            上傳小於 1 MB 的 JPG、JPEG 或 PNG 檔。<br>適用的圖片規格：2500 x 1686、1200 x 810、800 x 540。
          </span>
        </div>
      </b-alert>

      <b-form-group
        :invalid-feedback="formStore.errors['image']"
        :state="formStore.invalid('image')"
      >
        <AppDraggableResizable
          v-model="value.areas"
          :disabled="disabled"
          :menu-type="value.type"
          :parent-id="value.parent_id"
          :image.sync="value.image"
          :origin-width="originWidth || 0"
          :origin-height="originHeight || 0"
          :width="layoutWidth || 0"
          :height="layoutHeight || 0"
          :aspect-ratio="aspectRatio || 0"
        />
      </b-form-group>
    </b-card>
  </div>
</template>

<script setup>
import Vue, { computed, ref } from 'vue'
import AppFlatPickr from '@/components/app-flat-pickr/AppFlatPickr.vue'
import AppDraggableResizable from './AppDraggableResizable.vue'
import { useFormStore } from '@/stores/useFormStore'

// ------------------------------------------------
const props = defineProps({
  view: Boolean,
  disabled: Boolean,
  value: {
    type: Object,
    default: () => ({}),
  },
})

const emit = defineEmits({
  input: null,
})

// DOM Element (Ref)
const refAppPage = ref(null)

// Store 方法 (API)
const formStore = useFormStore()

const originWidth = computed(() => 2500)
const originHeight = computed(() => props.value?.size === 'compact' && 843 || props.value?.size === 'large' && 1686)
const layoutWidth = computed(() => props.value?.size === 'compact' && 440 || props.value?.size === 'large' && 434)
const layoutHeight = computed(() => props.value?.size === 'compact' && 146 || props.value?.size === 'large' && 293)
const aspectRatio = computed(() => props.value?.size === 'compact' && 2.96296 || props.value?.size === 'large' && 1.48148)

if (!props.value?.size) Vue.set(props.value, 'size', 'compact')

if (!props.value?.chat_bar_text) Vue.set(props.value, 'chat_bar_text', '功能選單')

if (!props.value?.selected) Vue.set(props.value, 'selected', true)
</script>

<style lang="scss" scoped>
.command:hover {
  border: 2px solid #d9dae1;
}
</style>
