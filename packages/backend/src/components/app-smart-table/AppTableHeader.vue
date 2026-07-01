<template>
  <div class="d-sm-flex d-inline-block w-100">
    <div class="header-middle order-0 order-sm-1 w-100 mr-0 mb-50">
      <b-input-group v-if="$attrs['header-search']">
        <template #prepend>
          <b-input-group-text>
            <feather-icon
              icon="SearchIcon"
              size="16"
            />
          </b-input-group-text>
        </template>

        <b-form-input
          :value="searchTerm"
          debounce="400"
          type="text"
          :placeholder="$attrs['placeholder'] || t('Search') || '關鍵詞搜尋...'"
          @update="value => $emit('update:searchTerm', value)"
          class="d-inline-block"
        />
      </b-input-group>
    </div>

    <div
      :class="{ 'mb-50 mr-50': $attrs['header-bulk-action'] }"
      class="header-left order-1 order-sm-0 d-flex align-items-center float-left"
    >
      <b-dropdown
        v-if="$attrs['header-bulk-action']"
        :disabled="selected.length === 0"
        :text="t('Action') || '操作'"
        :toggle-attrs="{ style: 'padding: 0.736rem 1.5rem; font-size1: 0.9rem;' }"
        variant="flat-secondary"
        style="border: 1px solid #d8d6de;"
      >
        <slot name="header-bulk-dropdown-item" />
      </b-dropdown>
    </div>

    <div class="header-right order-2 order-sm-2 d-flex align-items-center float-right mb-50">
      <slot name="header-action" />

      <!-- 新增 -->
      <b-button
        v-if="$attrs['header-add-action']"
        v-ripple.400="'rgba(255, 255, 255, 0.15)'"
        variant="primary"
        :class="[$attrs['add-title'] ? 'px-75' : 'btn-icon']"
        class="ml-50"
        @click="$emit('add-handler')"
      >
        <feather-icon
          icon="PlusIcon"
          :size="$attrs['add-title'] ? '14' : '16'"
        />
        <span
          v-if="$attrs['add-title']"
          class="ml-25"
        >
          {{ $attrs['add-title'] }}
        </span>
      </b-button>

      <!-- 匯出 -->
      <slot name="header-export-action">
        <b-button
          v-if="$attrs['header-export-action']"
          v-ripple.400="'rgba(255, 255, 255, 0.15)'"
          variant="flat-secondary"
          class="mr-50 bg-light-secondary"
          :class="[$attrs['export-title'] ? 'px-75' : 'btn-icon']"
        >
          <feather-icon
            icon="CornerUpRightIcon"
            :size="$attrs['export-title'] ? '14' : '16'"
          />
          <span
            v-if="$attrs['export-title']"
            class="ml-25"
          >
            {{ $attrs['export-title'] }}
          </span>
        </b-button>
      </slot>

      <b-button-group
        v-if="$attrs['header-setting-action'] || $attrs['header-refresh-action']"
        class="ml-50"
      >
        <!-- 設定 -->
        <b-button
          v-if="$attrs['header-setting-action']"
          v-ripple.400="'rgba(186, 191, 199, 0.15)'"
          variant="outline-secondary"
          class="btn-icon"
        >
          <feather-icon
            icon="SettingsIcon"
            size="16"
          />
        </b-button>
        <!-- 重整 -->
        <b-button
          v-if="$attrs['header-refresh-action']"
          v-ripple.400="'rgba(186, 191, 199, 0.15)'"
          variant="outline-secondary"
          style="border: 1px solid #d8d6de !important;"
          class="btn-icon"
          @click="$emit('refresh-handler')"
        >
          <feather-icon
            icon="RefreshCcwIcon"
            size="16"
          />
        </b-button>
      </b-button-group>
    </div>
  </div>
</template>

<script setup>
import Vue from 'vue'

const props = defineProps({
  searchTerm: String,
  selected: Array,
})

// 語系
const t = key => Vue.prototype.$t?.(key)
</script>

<style>
</style>
