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
      label="文字"
      label-for="text"
    >
      <b-form-textarea
        id="text"
        v-model="value.text"
        rows="2"
        size="sm"
      />
    </b-form-group>

    <b-form-group
      label="文字大小"
      label-for="size"
    >
      <b-form-select
        v-model="value.size"
        :options="['', 'xs', 'sm', 'md', 'lg', 'xl']"
        size="sm"
        @input="val => val === '' ? $delete(value, 'size') : null"
      />
    </b-form-group>

    <b-form-group
      label="文字間距(f)"
      label-for="flex"
    >
      <b-form-select
        v-model="value.flex"
        :options="['', 0, 1, 2, 3, 4, 5]"
        size="sm"
        @input="val => val === '' ? $delete(value, 'flex') : null"
      />
    </b-form-group>

    <b-form-group
      label="文字間距(m)"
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
      label="文字粗體"
      label-for="weight"
    >
      <b-form-select
        v-model="value.weight"
        :options="['', 'bold']"
        size="sm"
        @input="val => val === '' ? $delete(value, 'weight') : null"
      />
    </b-form-group>

    <b-form-group
      label="文字對其"
      label-for="align"
    >
      <b-form-select
        v-model="value.align"
        :options="['', 'start', 'end', 'center']"
        size="sm"
        @input="val => val === '' ? $delete(value, 'align') : null"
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
  </b-popover>
</template>

<script setup>
// ------------------------------------------------
const props = defineProps({
  value: Object,
})
</script>
