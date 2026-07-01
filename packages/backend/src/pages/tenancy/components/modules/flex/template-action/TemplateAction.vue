<template>
  <div>
    <b-form-group
      label="互動區塊"
      label-for="type"
      :class="value.action ? '' : 'mb-4'"
    >
      <b-form-select
        id="type"
        size="sm"
        :options="actionTypeOption"
        :value="value?.action?.type"
        @input="onChangeActionType"
      />
    </b-form-group>

    <template v-if="value.action">
      <b-form-group
        :label="value.type === 'button' ? '按鈕文字' : '互動標籤'"
        label-for="label"
        :description="value.type === 'button' ? '' : '顯示於績效的文字'"
      >
        <b-form-input
          id="label"
          v-model="value.action.label"
          size="sm"
        />
      </b-form-group>

      <!-- 回發動作 -->
      <template v-if="value.action.type === 'postback'">
        <b-form-group
          label="按鈕資料"
          label-for="data"
        >
          <b-form-textarea
            id="data"
            v-model="value.action.data"
            rows="2"
            size="sm"
          />
        </b-form-group>

        <b-form-group
          label="按鈕訊息"
          label-for="displayText"
          description="觸發的文字"
        >
          <b-form-textarea
            id="displayText"
            v-model="value.action.displayText"
            rows="2"
            size="sm"
          />
        </b-form-group>
      </template>

      <b-form-group
        v-if="value.action.type === 'uri'"
        label="按鈕連結"
        label-for="uri"
        description="觸發的連結"
      >
        <b-form-textarea
          id="uri"
          v-model="value.action.uri"
          rows="2"
          size="sm"
        />
      </b-form-group>

      <!-- 發送訊息 -->
      <b-form-group
        v-if="value.action.type === 'message'"
        label="按鈕訊息"
        label-for="message"
        description="觸發的文字"
      >
        <b-form-textarea
          id="message"
          v-model="value.action.text"
          rows="2"
          size="sm"
        />
      </b-form-group>
    </template>
  </div>
</template>

<script setup>
import Vue, { computed } from 'vue'

// ------------------------------------------------
const props = defineProps({
  value: Object,
})

// ------------------------------------------------
const emit = defineEmits({
  open: null,
})

// 可用的互動類型
const actionTypeOption = computed(() => {
  // 是 FLEX 按鈕
  return [
    { text: '', value: null },
    { text: '回發動作', value: 'postback' },
    { text: '開啟網頁', value: 'uri' },
    { text: '發送訊息', value: 'message' },
  ]
})

// 觸發互動類型改變
const onChangeActionType = value => {
  switch (value) {
    case null:
      Vue.delete(props.value, 'action')
      break;
    case 'postback':
      Vue.set(props.value, 'action', {
        type: 'postback',
        label: 'action',
        data: 'hello',
      })
      break;
    case 'uri':
      Vue.set(props.value, 'action', {
        type: 'uri',
        label: 'WEBSITE',
        uri: window.location.origin,
      })
      break;
    case 'message':
      Vue.set(props.value, 'action', {
        type: 'message',
        label: 'action',
        text: 'hello',
      })
      break;
  }
}
</script>
