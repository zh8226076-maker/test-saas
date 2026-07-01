<template>
  <b-popover
    :target="target"
    triggers="focus"
    no-fade
  >
    <template #title>
      編輯窗
      <feather-icon
        v-if="$listeners['delete-handler']"
        icon="Trash2Icon"
        class="float-right cursor-pointer mb-25"
        @click="$emit('delete-handler')"
      />
    </template>

    <b-form-group
      label="圖片網址"
      label-for="url"
    >
      <b-form-textarea
        id="url"
        rows="5"
        size="sm"
        :value="value"
        @input="$emit('input', $event)"
      />
    </b-form-group>
  </b-popover>
</template>

<script setup>
const props = defineProps({
  value: String,
  target: String,
})

</script>

<style>
</style>
