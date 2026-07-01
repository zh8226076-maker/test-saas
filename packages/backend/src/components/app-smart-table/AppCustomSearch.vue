<template>
  <div>
    <b-card-title>{{ t('Search Filter') || '搜尋篩選' }}</b-card-title>

    <slot v-bind="{ filter: filterLocal, customFilter: customFilterLocal }" />

    <div class="d-inline-block w-100">
      <div class="float-left">
        <span>{{ t('Active Filters') || '篩選條件' }}</span>
        <template v-for="(value, key) in activeFilters">
          <b-badge
            v-if="filterColumns.find(f => f.field === key)?.hidden !== true"
            :key="key"
            variant="light-primary"
            class="ml-25"
          >
            <span>{{ filterColumns.find(f => f.field === key)?.label || key }}</span>
            <span>:</span>
            <span>{{ filterColumns.find(f => f.field === key)?.options?.[value] || value }}</span>
          </b-badge>
        </template>
      </div>

      <b-button-group class="float-right">
        <!-- 設定 -->
        <b-button
          v-ripple.400="'rgba(255, 255, 255, 0.15)'"
          variant="flat-secondary"
          class="btn-icon bg-light-secondary"
          @click="resetFilterLocal"
        >
          <!-- <feather-icon
            icon="SearchIcon"
            size="16"
          /> -->
          {{ t('Reset') || '重置' }}
        </b-button>

        <!-- 重整 -->
        <b-button
          v-ripple.400="'rgba(255, 255, 255, 0.15)'"
          variant="primary"
          class="btn-icon"
          @click="searchAction"
        >
          <!-- <feather-icon
            icon="RefreshCwIcon"
            size="16"
          /> -->
          {{ t('Find') || '查詢' }}
        </b-button>
      </b-button-group>
    </div>
  </div>
</template>

<script setup>
import Vue, { ref, computed, watch, onMounted, getCurrentInstance } from 'vue'

const props = defineProps({
  shouldLoadData: {
    type: Boolean,
  },
  columns: {
    type: Array,
    default: () => [],
  },
  customSearchKeyName: {
    type: String,
    default: '',
  },
  filters: {
    type: Object,
    default: () => ({}),
  },
  customFilters: {
    type: Object,
    default: () => ({}),
  },
  filtersTransform: {
    type: Function,
    default: data => data,
  },
})

const emit = defineEmits({
  search: null,
})

// 語系
const t = key => Vue.prototype.$t?.(key)

// 設定
const filterLocal = ref(JSON.parse(JSON.stringify(props.filters)))
const customFilterLocal = ref(JSON.parse(JSON.stringify(props.customFilters)))

// 顯示篩選欄位
const activeFilters = computed(() => Object.assign({}, filterLocal.value, customFilterLocal.value))

// Column
const filterColumns = computed(() => props.columns.map(m => typeof m === 'object' ? m : { field: m }))

// 查詢
const searchAction = () => {
  const params = {
    customSearchKeyName: props.customSearchKeyName,
    extraFilters: props.filtersTransform(customFilterLocal.value),
    customSearch: props.filtersTransform(filterLocal.value),
  }

  emit('search', params)
}

// 重置
const resetFilterLocal = () => {
  filterLocal.value = JSON.parse(JSON.stringify(props.filters))
  customFilterLocal.value = JSON.parse(JSON.stringify(props.customFilters))
  searchAction()
}

// 深度監聽 (filterLocal, customFilterLocal) 變動並過濾 undefined
watch([filterLocal, customFilterLocal], () => {
  if (typeof filterLocal.value === 'object') {
    Object.keys(filterLocal.value).forEach(key => { // 迴圈處理 undefined 格式過濾
      if (filterLocal.value[key] === undefined) Vue.delete(filterLocal.value, key)
    })
  }

  if (typeof customFilterLocal.value === 'object') {
    Object.keys(customFilterLocal.value).forEach(key => { // 迴圈處理 undefined 格式過濾
      if (customFilterLocal.value[key] === undefined) Vue.delete(customFilterLocal.value, key)
    })
  }
}, { deep: true })

// 組件掛載完成
onMounted(() => props.shouldLoadData && searchAction())
</script>
