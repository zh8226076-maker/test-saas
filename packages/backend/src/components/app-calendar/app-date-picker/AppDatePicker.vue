<template>
  <v-date-picker
    v-bind="$attrs"
    is24hr
    :mode="mode"
    :timezone="timezone"
    :locale="locale"
    :value="value"
    class="d-block w-100"
    @input="value => $emit('input', value === null ? undefined : value)"
  >
    <template v-slot="{ inputValue, inputEvents }">
      <input
        v-if="typeof inputValue === 'string'"
        v-on="inputEvents"
        :value="inputValue"
        :disabled="disabled"
        :placeholder="placeholder"
        :class="[`form-control-${size}`, { 'bg-white': disabled === false }]"
        class="form-control"
      />
      <div
        v-else-if="typeof inputValue === 'object'"
        class="d-flex align-items-center justify-content-center"
      >
        <input
          v-on="inputEvents.start"
          :value="inputValue.start"
          :disabled="disabled"
          :placeholder="placeholder"
          :class="[`form-control-${size}`, { 'bg-white': disabled === false }]"
          class="form-control"
        />
        <svg
          style="width: 2.5rem; height: 2.5rem;"
          class="mx-50"
          fill="none"
          viewBox="0 0 24 24"
          stroke="currentColor"
        >
          <path
            stroke-linecap="round"
            stroke-linejoin="round"
            stroke-width="2"
            d="M14 5l7 7m0 0l-7 7m7-7H3"
          />
        </svg>
        <input
          v-on="inputEvents.end"
          :value="inputValue.end"
          :disabled="disabled"
          :placeholder="placeholder"
          :class="[`form-control-${size}`, { 'bg-white': disabled === false }]"
          class="form-control"
        />
      </div>
    </template>
  </v-date-picker>
</template>

<script setup>
import Vue, { computed, ref, watch, getCurrentInstance } from 'vue'
import VDatePicker from 'v-calendar/lib/components/date-picker.umd'

const props = defineProps({
  value: null,
  mode: null,
  disabled: {
    type: Boolean,
    default: () => false,
  },
  size: {
    type: String,
    default: 'md',
  },
  placeholder: null,
  timezone: null,
  locale: null,
})

const emit = defineEmits({
  input: null,
})
</script>

<style lang="scss">
</style>
