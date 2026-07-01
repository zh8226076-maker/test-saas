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
          placeholder="name"
          class="col-12 col-md-6"
          @change="formStore.validate(value, 'name')"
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
          :options="[
            { text: '常態性運行選單', value: 'normal' },
            { text: '限定期間運行選單', value: 'period' },
          ]"
          @change="formStore.validate(value, 'type')"
        />
      </b-form-group>

      <b-form-group
        label="選單運行期間"
        label-for="selected"
      >
        <div class="d-flex align-items-center my-1">
          <small class="text-nowrap text-muted mr-1">開始時間</small>
          <AppFlatPickr
            v-model="value.starts_at"
            type="datetime"
            size="sm"
            placeholder="起始"
            :disabled="value.type !== 'period'"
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
            :disabled="value.type !== 'period'"
            :config="{ defaultHour: 23, defaultMinute: 59, defaultSeconds: 59, altFormat: 'Y-m-d H:i', altInput: true, dateFormat: 'Z' }"
            input-class="col-12 col-md-6"
            @input="formStore.validate(value, 'ends_at')"
          />
        </div>
      </b-form-group>
    </b-card>

    <b-card title="選單指令設定">
      <div
        v-for="(command, commandIndex) in value.commands || []"
        :key="commandIndex"
        class="mt-50"
      >
        <a
          :id="`command-action-popover-target-${commandIndex}`"
          href="#"
          class="col-12 col-md-6 p-1 bg-white rounded shadow command d-inline-block w-100"
        >
          指令 {{ commandIndex + 1 }}
        </a>

        <AppActionPopover
          type="richmenu"
          only-type="message"
          :target="`command-action-popover-target-${commandIndex}`"
          :value="command"
          @input="val => command = val"
          @delete-handler="() => value.commands.splice(commandIndex, 1)"
        />
      </div>

      <b-button
        v-ripple.400="'rgba(255, 255, 255, 0.15)'"
        variant="primary"
        block
        class="col-12 col-md-6 mt-1"
        @click="onAddCommand"
      >
        + 新增指令項目
      </b-button>
    </b-card>
  </div>
</template>

<script setup>
import Vue, { ref } from 'vue'
import AppFlatPickr from '@/components/app-flat-pickr/AppFlatPickr.vue'
import AppActionPopover from '@/pages/tenancy/components/AppActionPopover.vue'
import { useRouter, useRoute } from 'vue-router/composables'
import { useFormStore } from '@/stores/useFormStore'

// ------------------------------------------------
const props = defineProps({
  value: {
    type: Object,
    default: () => ({}),
  },
})

const emit = defineEmits({
  input: null,
})

// 取得路由參數
const router = useRouter()
const route = useRoute()

// Store 方法 (API)
const formStore = useFormStore()

const onAddCommand = () => {
  if (!props.value.commands) Vue.set(props.value, 'commands', [])

  props.value.commands.push({ type: 'message' })
}
</script>

<style lang="scss" scoped>
.command:hover {
  border: 2px solid #d9dae1;
}
</style>
