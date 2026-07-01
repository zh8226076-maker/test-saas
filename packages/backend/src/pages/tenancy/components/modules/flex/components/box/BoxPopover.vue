<template>
  <b-popover v-bind="$attrs" triggers="focus" no-fade>
    <template #title>
      編輯窗

      <feather-icon
        icon="Trash2Icon"
        class="float-right cursor-pointer mb-25"
        @click="$emit('input', undefined)"
      />
    </template>

    <b-form-group label="容器布局" label-for="flex">
      <b-form-select
        v-model="value.layout"
        :options="['horizontal', 'vertical']"
        size="sm"
        @input="(val) => (val === '' ? $delete(value, 'layout') : null)"
      />
    </b-form-group>

    <b-form-group label="容器間距(f)" label-for="flex">
      <b-form-select
        v-model="value.flex"
        :options="['', 0, 1, 2, 3, 4, 5]"
        size="sm"
        @input="(val) => (val === '' ? $delete(value, 'flex') : null)"
      />
    </b-form-group>

    <b-form-group label="容器間距(s)" label-for="spacing">
      <b-form-select
        v-model="value.spacing"
        :options="['', 'xs', 'sm', 'md', 'lg', 'xl']"
        size="sm"
        @input="(val) => (val === '' ? $delete(value, 'spacing') : null)"
      />
    </b-form-group>

    <b-form-group label="容器間距(m)" label-for="margin">
      <b-form-select
        v-model="value.margin"
        :options="['', 'xs', 'sm', 'md', 'lg', 'xl']"
        size="sm"
        @input="(val) => (val === '' ? $delete(value, 'margin') : null)"
      />
    </b-form-group>

    <b-form-group label="容器內距(all)" label-for="paddingAll">
      <b-form-select
        v-model="value.paddingAll"
        :options="['', 'none', 'xs', 'sm', 'md', 'lg', 'xl']"
        size="sm"
        @input="(val) => (val === '' ? $delete(value, 'paddingAll') : null)"
      />
    </b-form-group>
  </b-popover>
</template>

<script setup>
// ------------------------------------------------
const props = defineProps({
  value: Object,
});
</script>
