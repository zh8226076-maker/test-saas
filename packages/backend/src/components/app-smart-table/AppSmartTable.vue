<template>
  <div>
    <slot
      name="header"
      v-bind="{ refresh: () => refetchData() }"
    >
      <AppTableHeader
        :search-term.sync="localParams.search_term"
        :selected="selectedRecords"
        :header-search="!noHeaderSearch"
        :header-bulk-action="$scopedSlots['header-bulk-dropdown-item'] && !noHeaderBulkAction"
        :header-add-action="$listeners['add-handler'] && !noHeaderAddAction"
        :header-refresh-action="!noHeaderRefreshAction"
        :header-export-action="$listeners['export-handler']"
        @add-handler="$emit('add-handler')"
        @export-handler="$emit('export-handler')"
        @refresh-handler="refetchData"
      >
        <template #header-bulk-dropdown-item>
          <slot
            name="header-bulk-dropdown-item"
            v-bind="{ rows: selectedRecords }"
          />
        </template>

        <template #header-action>
          <slot name="header-action" />
        </template>

        <template #header-export-action>
          <slot name="header-export-action" />
        </template>

      </AppTableHeader>
    </slot>

    <!--  -->
    <vue-good-table
      ref="refDataListTable"
      mode="remote"
      :is-loading="tableLoading || loading"
      :columns="columns"
      :rows="typeof group === 'string' ? groupBy(records, group) : records"
      :total-rows="itemsCount"
      :group-options="{ enabled: typeof group === 'string' }"
      @on-page-change="onPageChange"
      @on-per-page-change="onPerPageChange"
      :pagination-options="{ enabled: true }"
      @on-sort-change="onSortChange"
      :sort-options="sortOptions"
      @on-search="onSearch"
      :search-options="{ enabled: true, trigger: 'enter', externalQuery: localParams.search_term }"
      @on-column-filter="onColumnFilter"
      :filter-options="{ enabled: false }"
      @on-selected-rows-change="onSelectRowsChange"
      :select-options="{
        enabled: $scopedSlots['header-bulk-dropdown-item'] && !$attrs['no-header-bulk-action'],
        selectOnCheckboxOnly: $attrs['select-on-checkbox-only'],
        selectionInfoClass: 'custom-class',
        selectionText: '已選中',
        clearSelectionText: '清除',
      }"
      :row-style-class="row => `${row.vgtSelected && 'bg-light-primary'} ${$scopedSlots['header-bulk-dropdown-item'] && !$attrs['select-on-checkbox-only'] && 'clickable'}`"
      :line-numbers="records.length === 0 ? false : $attrs['line-numbers']"
      style-class="vgt-table striped"
    >
      <!-- Empty State -->
      <template #emptystate>
        <slot name="emptystate" />
      </template>

      <!-- Table Actions -->
      <template #table-actions>
        <slot name="table-actions" />
      </template>

      <!-- Table Actions Bottom -->
      <template #table-actions-bottom>
        <slot name="table-actions-bottom" />
      </template>

      <!-- Loading -->
      <template #loadingContent>
        <div class="text-center">
          <b-spinner
            variant="primary"
            label="Text Centered"
          />
        </div>
      </template>
      <!-- Loading End -->

      <!-- Selected Row Actions -->
      <template #selected-row-actions>
        <!-- <b-button
          size="sm"
          variant="gradient-danger"
          class="p-50 px-25"
          @click="onBatchDelete"
        >
          <feather-icon icon="Trash2Icon" />
        </b-button> -->
      </template>
      <!-- Selected Row Actions End -->

      <!-- Table Column -->
      <template #table-column="data">
        {{ data.column.label }}
      </template>
      <!-- Table Column End -->

      <!-- Table Header Row -->
      <template #table-header-row="data">
        <slot
          name="table-header-row"
          v-bind="data"
        />
      </template>

      <!-- Table Row -->
      <template #table-row="data">
        <!-- Selete Checkbox Row -->
        <template v-if="data.column.field === 'checkbox'">
          <b-form-checkbox
            :id="`checkbox-${data.index}`"
            :disabled="data.row.vgtDisabled"
            :checked="data.row.vgtSelected"
            class="m-0 p-0"
            @change="onCheckboxClicked(data.row, data.index, $event)"
          />
        </template>

        <template v-for="(index, name) in $scopedSlots">
          <slot
            v-if="`cell(${data.column.field})` === name"
            :name="name"
            v-bind="{
              row: data.row,
              value: data.formattedRow[data.column.field],
            }"
          />
        </template>

        <template v-if="typeof ($scopedSlots[`cell(${data.column.field})`]) === 'undefined' && columns.findIndex(element => element.field === data.column.field) !== -1">
          {{ data.formattedRow[data.column.field] }}
        </template>

      </template>
      <!-- Table Row End -->

      <!-- Pagination Bottom -->
      <template #pagination-bottom="{ total, pageChanged, perPageChanged }">
        <slot
          name="pagination-bottom"
          v-bind="{ total, pageChanged, perPageChanged }"
        >
          <AppPagination
            ref="refPagination"
            :per-page-dropdown="perPageDropdown"
            :table-loading="tableLoading"
            :row-total="records.length"
            :total="total"
            @page-changed="value => pageChanged({ currentPage: value })"
            @per-page-changed="value => perPageChanged({ currentPerPage: value })"
          />
        </slot>
      </template>
      <!-- Pagination Bottom End -->
    </vue-good-table>
  </div>
</template>

<script setup>
import Vue, { ref, computed, reactive, useListeners, onMounted, watch } from 'vue'
import AppPagination from './AppPagination.vue'
import AppTableHeader from './AppTableHeader.vue'
import { VueGoodTable } from 'vue-good-table'
import { debounce } from 'lodash'

// ------------------------------------------------
const listeners = useListeners()

// ------------------------------------------------
const props = defineProps({
  loading: {
    type: Boolean,
    required: false,
  },
  shouldLoadData: {
    type: Boolean,
    required: false,
  },
  customSearch: {
    type: Boolean,
    required: false,
  },
  perPageDropdown: {
    type: Array,
    default: () => [15, 25, 50, 100],
  },
  tableColumns: {
    type: Array,
    default: () => [],
  },
  tableRows: {
    type: [Array, null],
    required: false,
  },
  fetchAll: {
    type: [Function, null],
    required: false,
  },
  // 分組參數
  group: String,
  // 額外參數
  noHeaderBulkAction: Boolean,
  noHeaderAddAction: Boolean,
  noHeaderRefreshAction: Boolean,
  noHeaderSearch: Boolean,
})

// 語系
const t = key => Vue.prototype.$t?.(key)

// Table Loading 狀態
const tableLoading = ref(false)

// 取得 DOM Element 元件資料
const refDataListTable = ref(null)

// 取得 DOM Element 元件資料
const refPagination = ref(null)

// Swal Instance
const refSwalInstance = ref(null)

// 列表資料
const columns = computed(() => {
  if (records.value.length === 0) return []

  // 處理資料
  const columnsMap = props.tableColumns
    .map(m => ({ ...m, thClass: (m.thClass || m.class), tdClass: (m.tdClass || m.class) }))
    .map(m => {
      if (typeof m.field === 'function') return { ...m, sortable: false }
      else return ({ ...m, sortable: m.sortable || false })
    })
  // 批量刪除監聽
  if (listeners['on-batch-delete']) return [{ label: 'checkbox', field: 'checkbox', sortable: false }, ...columnsMap]
  // 其他
  return columnsMap
})

// 初始排序
const sortOptions = computed(() => {
  const initialSortBy = props.tableColumns
    .filter(m => m.sortable && m.firstSortType)
    .map(m => ({ field: m.field, type: m.firstSortType }))

  if (initialSortBy.length === 0) return {}

  return { initialSortBy }
})

// 集合項目進行分組
const groupBy = (array, key, mode = 'span') => {
  // Return the reduced array
  const reduce = array.reduce((result, currentItem) => {
    // If an array already present for key, push it to the array. Otherwise create an array and push the object.
    // eslint-disable-next-line
    (result[currentItem[key]] = result[currentItem[key]] || []).push(currentItem)
    // return the current iteration `result` value, this will be the next iteration's `result` value and accumulate
    return result
  }, {}) // Empty object is the initial value for result object

  // Edit: to add it in the array format instead
  return Object.keys(reduce).map(label => ({
    mode,
    label,
    children: reduce[label],
  }))
}

// Table 的內容資料
const records = ref([])

// Table 已選中的資料
const selectedRecords = ref([])

// 資料總筆數
const itemsCount = ref(0)

// 通信參數
const localParams = ref({
  columnFilters: null,
  customSearch: null,
  search_term: '',
  sort: null,
})

// 請求參數
const paginationParams = computed(() => ({
  page: refPagination?.value?.currentPage,
  per_page: refPagination?.value?.currentPerPage,
}))

// 組件掛載完成後執行, 否則會出現 refDataListTable.value 為 null 的錯誤
onMounted(() => {
  // 載入資料
  if (!props.shouldLoadData) return

  // 若有排序則不載入資料
  if (Object.keys(sortOptions.value).length !== 0) return

  loadData()
})

// 載入資料, 並將參數傳入 防抖 (debounce) 避免重複請求.
const loadData = debounce(() => {
  // 未載入完成時
  if (refDataListTable.value === null || refPagination.value === null) return

  // 強制寫入分頁, 避免分頁資料未更新
  Vue.set(refDataListTable.value, 'currentPage', refPagination?.value?.currentPage)
  Vue.set(refDataListTable.value, 'currentPerPage', refPagination?.value?.currentPerPage)

  // 排序
  const orderBy = localParams.value?.sort?.map(m => m.field).join(';')
  const sortedBy = localParams.value?.sort?.map(m => m.type).join(';')

  // 高級搜尋
  const searchAdvanced = props.customSearch ? null : Object.entries(localParams.value?.columnFilters || localParams.value?.customSearch || '')?.map(([key, value]) => `${key}:${value}`).join(';')

  // 模糊搜尋
  const searchFuzzy = localParams.value?.search_term || null

  // 搜尋
  const search = searchFuzzy || searchAdvanced

  // 自定義搜尋
  const customSearchKeyName = localParams.value?.customSearchKeyName
  const customSearch = !props.customSearch ? null : (customSearchKeyName ? { [customSearchKeyName]: localParams.value?.customSearch } : localParams.value?.customSearch)

  // 額外搜尋
  const extraFilters = localParams.value?.extraFilters

  // 請求參數
  const requestParams = {
    ...paginationParams.value,
    orderBy,
    sortedBy,
    search,
    ...customSearch,
    ...extraFilters,
  }

  // 載入資料
  tableLoading.value = true

  // 請求資料
  props.fetchAll(requestParams, (data, total) => {
    records.value = data
    itemsCount.value = total
    tableLoading.value = false

    refSwalInstance.value?.close()
  })
}, 200)

const updateParams = params => {
  // 覆寫參數
  localParams.value = Object.assign({}, localParams.value, params)

  // 載入資料
  loadData()
}

// 重新刷新資料
const refetchData = params => updateParams(params)

// 頁面變更時
const onPageChange = params => updateParams()

// 每頁變更時
const onPerPageChange = params => updateParams()

// 排序變更時
const onSortChange = params => updateParams({ sort: params })

// 搜尋字符變更時
const onSearch = params => updateParams()

// 欄位過濾變更時
const onColumnFilter = params => updateParams(params)

// 勾選變更時
const onSelectRowsChange = params => selectedRecords.value = params.selectedRows

// 刪除警示
const removeClosure = closure => {
  Vue.swal({
    title: t('Are you sure?') || '刪除警示',
    text: t(`You won't be able to revert this!`) || '您將無法還原！',
    icon: 'warning',
    showCancelButton: true,
    confirmButtonText: t('Yes, delete it!') || '是的，刪除它',
    cancelButtonText: t('Cancel') || '取消',
    customClass: { confirmButton: 'btn btn-primary', cancelButton: 'btn btn-outline-danger ml-1' },
    buttonsStyling: false,
  }).then(result => {
    if (result.value) {
      refSwalInstance.value = Vue.swal.fire({
        title: t('Processing...') || '執行中...',
        showConfirmButton: false,
        willOpen: () => {
          Vue.swal.showLoading()
        },
      })

      closure()
    }
  })
}

watch(() => props.tableRows, () => {
  if (props.tableRows) records.value = props.tableRows
}, { immediate: true })

// 讓外部可以取得屬性, 預設不會暴露
defineExpose({
  tableLoading,
  refetchData,
  removeClosure,
})
</script>

<style lang="scss">
@import "@core/scss/vue/libs/vue-good-table.scss";
// @import "vue-good-table/src/styles/style.scss";

.vgt-left-align {
  vertical-align: middle !important;
}

.vgt-table {
  th.line-numbers,
  th.vgt-checkbox-col {
    background: linear-gradient(#f4f5f8, #f1f3f6);
    input[type="checkbox" i] {
      margin: 3px 3px 3px 3px;
    }
  }
}

.vgt-table {
  thead th {
    background: linear-gradient(#f4f5f8, #f1f3f6);
    padding: 0.75em 1em 0.75em 1em;
  }

  th {
    padding: 0.75em 0.75em 0.75em 0.75em;
  }

  td {
    padding: 0.75em 1em 0.75em 1em !important;
  }
}
</style>
