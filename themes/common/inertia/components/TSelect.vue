<template>
  <div
    ref="refDropdown"
    class="relative"
  >
    <button
      type="button"
      class="relative w-full cursor-default rounded-md bg-white py-1.5 pl-3 pr-10 text-left text-gray-900 shadow-sm ring-1 ring-inset ring-gray-300 focus:outline-none focus:ring-2 focus:ring-indigo-500 sm:text-sm/6"
      aria-haspopup="listbox"
      aria-expanded="true"
      aria-labelledby="listbox-label"
      @click="isOpen = !isOpen"
    >
      <span class="flex items-center">
        <slot
          name="selected-option"
          v-bind="options.find(option => option[props.valueField] === value)"
        >
          <img
            src="https://images.unsplash.com/photo-1472099645785-5658abf4ff4e?ixlib=rb-1.2.1&ixid=eyJhcHBfaWQiOjEyMDd9&auto=format&fit=facearea&facepad=2&w=256&h=256&q=80"
            alt=""
            class="h-5 w-5 flex-shrink-0 rounded-full"
          >
          <span class="ml-3 block truncate">{{ options.find(option => option[props.valueField] === value)?.textField }}</span>
        </slot>
      </span>
      <span class="pointer-events-none absolute inset-y-0 right-0 ml-3 flex items-center pr-2">
        <svg
          class="h-5 w-5 text-gray-400"
          viewBox="0 0 20 20"
          fill="currentColor"
          aria-hidden="true"
          data-slot="icon"
        >
          <path
            fill-rule="evenodd"
            d="M10.53 3.47a.75.75 0 0 0-1.06 0L6.22 6.72a.75.75 0 0 0 1.06 1.06L10 5.06l2.72 2.72a.75.75 0 1 0 1.06-1.06l-3.25-3.25Zm-4.31 9.81 3.25 3.25a.75.75 0 0 0 1.06 0l3.25-3.25a.75.75 0 1 0-1.06-1.06L10 14.94l-2.72-2.72a.75.75 0 0 0-1.06 1.06Z"
            clip-rule="evenodd"
          />
        </svg>
      </span>
    </button>

    <ul
      v-if="isOpen"
      class="absolute z-10 mt-1 max-h-56 w-full overflow-auto rounded-md bg-white py-1 text-base shadow-lg ring-1 ring-black ring-opacity-5 focus:outline-none sm:text-sm"
      tabindex="-1"
      role="listbox"
      aria-labelledby="listbox-label"
      aria-activedescendant="listbox-option-3"
    >
      <!--
        Select option, manage highlight styles based on mouseenter/mouseleave and keyboard navigation.

        Highlighted: "bg-indigo-600 text-white", Not Highlighted: "text-gray-900"
      -->
      <li
        v-for="(option, index) in options"
        :key="`option-${index}`"
        class="relative cursor-default select-none py-2 pl-3 pr-9 text-gray-900"
        id="listbox-option-0"
        role="option"
        :class="{ 'bg-indigo-600 text-white': activeIndex === index }"
        @mouseenter="activeIndex = index"
        @click="selectOption(option)"
      >
        <div class="flex items-center">
          <slot
            name="option"
            v-bind="option"
          >
            <img
              src="https://images.unsplash.com/photo-1491528323818-fdd1faba62cc?ixlib=rb-1.2.1&ixid=eyJhcHBfaWQiOjEyMDd9&auto=format&fit=facearea&facepad=2&w=256&h=256&q=80"
              alt=""
              class="h-5 w-5 flex-shrink-0 rounded-full"
            >
            <!-- Selected: "font-semibold", Not Selected: "font-normal" -->
            <span
              class="ml-3 block truncate font-normal"
              :class="{ 'font-semibold': activeIndex === index }"
            >
              {{ option[textField] }}
            </span>
          </slot>
        </div>

        <!--
          Checkmark, only display for selected option.

          Highlighted: "text-white", Not Highlighted: "text-indigo-600"
        -->
        <span
          v-if="option[valueField] === value"
          class="absolute inset-y-0 right-0 flex items-center pr-4 text-indigo-600"
          :class="{ 'text-white': activeIndex === index }"
        >
          <svg
            class="h-5 w-5"
            viewBox="0 0 20 20"
            fill="currentColor"
            aria-hidden="true"
            data-slot="icon"
          >
            <path
              fill-rule="evenodd"
              d="M16.704 4.153a.75.75 0 0 1 .143 1.052l-8 10.5a.75.75 0 0 1-1.127.075l-4.5-4.5a.75.75 0 0 1 1.06-1.06l3.894 3.893 7.48-9.817a.75.75 0 0 1 1.05-.143Z"
              clip-rule="evenodd"
            />
          </svg>
        </span>
      </li>

      <!-- More items... -->
    </ul>
  </div>
</template>

<script setup>
import { onMounted, onUnmounted, ref } from 'vue'

// ------------------------------------------------
const props = defineProps({
  value: {
    type: [String, Number, null],
    default: () => null,
  },
  options: {
    type: Array,
    default: () => [],
  },
  textField: {
    type: String,
    default: () => 'name',
  },
  valueField: {
    type: String,
    default: () => 'id',
  },
})

// ------------------------------------------------
const emit = defineEmits({
  input: null,
})

// 點擊外部區域時關閉下拉選單
const refDropdown = ref(null)

// 控制下拉選單開啟與否
const isOpen = ref(false)

// 當前高亮的選項索引
const activeIndex = ref(0)

// 選擇並關閉下拉選單
const selectOption = event => {
  emit('input', event[props.valueField])

  isOpen.value = false
}

const handleClickOutside = event => {
  if (refDropdown.value && !refDropdown.value.contains(event.target)) isOpen.value = false
}

onMounted(() => {
  document.addEventListener('click', handleClickOutside)
})

onUnmounted(() => {
  document.removeEventListener('click', handleClickOutside)
})
</script>

<style>
</style>
