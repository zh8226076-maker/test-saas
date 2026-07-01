<template>
  <b-popover
    v-bind="$attrs"
    triggers="focus"
    no-fade
  >
    <template #title>
      編輯窗

      <feather-icon
        icon="Trash2Icon"
        class="float-right cursor-pointer mb-25"
        @click="$emit('input', undefined)"
      />
    </template>

    <b-form-group
      label="按鈕間距(m)"
      label-for="margin"
    >
      <b-form-select
        v-model="value.margin"
        :options="['', 'xs', 'sm', 'md', 'lg', 'xl']"
        size="sm"
        @input="val => val === '' ? $delete(value, 'margin') : null"
      />
    </b-form-group>

    <b-form-group
      label="按鈕高度"
      label-for="height"
    >
      <b-form-select
        v-model="value.height"
        :options="['', 'sm', 'md']"
        size="sm"
        @input="val => val === '' ? $delete(value, 'height') : null"
      />
    </b-form-group>

    <b-form-group
      label="按鈕樣式"
      label-for="height"
    >
      <b-form-select
        v-model="value.style"
        :options="['', 'link', 'primary', 'secondary']"
        size="sm"
        @input="val => val === '' ? $delete(value, 'style') : null"
      />
    </b-form-group>

    <b-form-group
      label="顏色"
      label-for="color"
    >
      <b-form-input
        id="color"
        v-model="value.color"
        size="sm"
        @input="val => !val ? $delete(value, 'color') : null"
      />
    </b-form-group>

    <hr class="my-2">

    <!-- 動作 -->
    <template-action
      :value="value"
      @input="val => $emit('input', val)"
    />
  </b-popover>
</template>

<script setup>
import TemplateAction from '../../template-action/TemplateAction.vue'

// ------------------------------------------------
const props = defineProps({
  value: Object,
})
</script>
