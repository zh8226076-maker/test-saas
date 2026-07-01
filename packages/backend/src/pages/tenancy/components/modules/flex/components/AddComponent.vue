<template>
  <b-dropdown
    text="請點擊一下新增組件"
    variant="outline-secondary"
    block
    no-caret
    class="mt-50"
    menu-class="w-100"
    size="sm"
  >
    <b-dropdown-item
      v-if="!value || value.layout !== 'baseline'"
      @click="onBoxAction"
    >
      容器
    </b-dropdown-item>

    <b-dropdown-item
      v-if="value && value.layout !== 'baseline' || type === 'hero'"
      @click="onImageAction"
    >
      圖片
    </b-dropdown-item>

    <b-dropdown-item
      v-if="value"
      @click="onTextAction"
    >
      文字
    </b-dropdown-item>

    <b-dropdown-item
      v-if="value && value.layout !== 'baseline'"
      @click="onButtonAction"
    >
      按鈕
    </b-dropdown-item>
  </b-dropdown>
</template>

<script setup>
// ------------------------------------------------
const props = defineProps({
  type: [String, null],
  value: {
    type: [Array, Object, null],
    default: () => null,
  },
})

// ------------------------------------------------
const emit = defineEmits({
  input: null,
})

const onBoxAction = () => {
  if (Array.isArray(props.value)) {
    props.value.push({
      type: 'box',
      layout: 'vertical',
      contents: [],
    })
  } else {
    emit('input', {
      type: 'box',
      layout: 'vertical',
      contents: [],
    })
  }
}

const onImageAction = () => {
  if (Array.isArray(props.contentData)) {
    props.value.push({
      type: 'image',
      url: '',
    })
  } else {
    emit('input', {
      type: 'image',
      url: '',
    })
  }
}

const onTextAction = () => {
  emit('input', {
    type: 'text',
    text: 'hello, world',
  })
}

const onButtonAction = () => {
  props.value.push({
    type: 'button',
    action: {
      type: 'uri',
      label: '按鈕',
      uri: window.location.origin,
    },
  })
}
</script>

<style lang="scss">
.btn-outline-secondary {
  .flex-container & {
    font-size: 14px;
    border: 0 !important;
  }

  .flex-control & {
    border: 1px dashed #82868b !important;
    background-color: transparent;
  }
}

// 滑鼠觸碰才顯示新增組件
.flex-control {
  display: none;

  .list-group-item:hover & {
    display: block;
  }

  .box-action:hover & {
    display: block;
  }
}
</style>
