<template>
  <b-form-group
    label="按鈕訊息"
    label-for="message"
    description="觸發的文字"
  >
    <b-form-textarea
      id="message"
      v-model="value.text"
      rows="2"
      size="sm"
    />
  </b-form-group>
</template>

<script setup>
const props = defineProps({
  value: {
    type: Object,
    default: () => ({
      text: null,
    }),
  },
})

const emit = defineEmits({
  input: null,
})
</script>

<style>
</style>
