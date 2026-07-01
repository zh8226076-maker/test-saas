<template>
  <div class="d-flex justify-content-between flex-wrap mt-75">
    <!-- Page length -->
    <div class="d-flex justify-content-center align-items-center">
      <span class="text-muted">
        {{ dataMeta.loadText || (`顯示 ${ dataMeta.from } 到 ${ dataMeta.to } 筆 共 ${ dataMeta.of } 筆`) }}
      </span>
    </div>

    <!-- Pagination -->
    <div class="d-flex justify-content-center align-items-center">
      <b-form-select
        v-model="currentPerPage"
        :options="perPageDropdown"
        size="sm"
        class="mr-1"
        @input="value => $emit('per-page-changed', value)"
      />
      <b-pagination
        v-model="currentPage"
        :total-rows="total"
        :per-page="currentPerPage"
        first-number
        last-number
        align="right"
        prev-class="prev-item"
        next-class="next-item"
        class="m-0"
        @input="value => $emit('page-changed', value)"
      >
        <template #prev-text>
          <feather-icon
            icon="ChevronLeftIcon"
            size="18"
          />
        </template>
        <template #next-text>
          <feather-icon
            icon="ChevronRightIcon"
            size="18"
          />
        </template>
      </b-pagination>
    </div>
  </div>
</template>

<script setup>
import { ref, computed } from 'vue'

const props = defineProps({
  tableLoading: {
    type: Boolean,
    default: false,
  },
  rowTotal: {
    type: Number,
    required: true,
  },
  total: {
    type: Number,
    required: true,
  },
  perPageDropdown: {
    type: Array,
    default: () => [1, 5, 10, 20, 30, 100],
  },
  defaultPerPage: {
    type: Number,
    required: false,
  },
})

// 分頁頁碼
const currentPage = ref(1)

// 每頁顯示筆數
const currentPerPage = ref(props?.perPageDropdown?.[0] || 0)

// 底部頁碼計算
const dataMeta = computed(() => {
  if (props.tableLoading) return { loadText: '努力加載中...' }
  return {
    from: currentPerPage.value * (currentPage.value - 1) + (props.rowTotal ? 1 : 0),
    to: currentPerPage.value * (currentPage.value - 1) + props.rowTotal,
    of: props.total,
  }
})

// 讓外部可以取得屬性, 預設不會暴露
defineExpose({
  currentPage,
  currentPerPage,
})
</script>

<style>
</style>
