<template>
  <b-form-group
    label="自訂頁面"
    label-for="custom_page"
    description="自訂頁面路徑"
  >
    <b-form-input
      id="custom_page"
      v-model="value.route"
      rows="1"
      size="sm"
    />
  </b-form-group>
</template>

<script setup>
const props = defineProps({
  value: {
    type: Object,
    default: () => ({
      route: null,
    }),
  },
})

const emit = defineEmits({
  input: null,
})
</script>

<style>
</style>
