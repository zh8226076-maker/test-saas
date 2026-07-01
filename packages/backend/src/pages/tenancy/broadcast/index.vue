<template>
  <div class="pb-1">
    <b-card>
      <!-- 批量匯入按鈕 -->
      <div class="d-flex justify-content-end mb-1">
        <b-button
          v-ripple.400="'rgba(255, 255, 255, 0.15)'"
          variant="outline-primary"
          @click="showImportModal = true"
        >
          <feather-icon icon="UploadIcon" />
          <span class="ml-25">批量匯入</span>
        </b-button>
      </div>

      <!-- 批量匯入模態框 -->
      <b-modal
        v-model="showImportModal"
        title="批量匯入推播"
        ok-title="匯入"
        cancel-title="取消"
        @ok="handleImport"
        @hidden="resetImportForm"
      >
        <b-form-group
          label="上傳 Excel/CSV 檔案"
          label-for="importFile"
        >
          <b-form-file
            id="importFile"
            ref="importFile"
            v-model="importFile"
            accept=".xlsx,.xls,.csv"
            placeholder="選擇 Excel 或 CSV 檔案..."
            drop-placeholder="拖放檔案到此處..."
          />

          <!-- 詳細說明摺疊面板 -->
          <b-collapse
            id="import-instructions"
            class="mt-2"
          >
            <b-card>
              <h6 class="mb-2">
                <strong>Excel/CSV 檔案格式說明</strong>
              </h6>

              <div class="mb-3">
                <strong>欄位順序（共 7 欄）：</strong>
                <ol class="mb-0 pl-3">
                  <li class="mb-2">
                    <strong>推播名稱</strong>（必填）
                    <br>
                    <small class="text-muted">範例：雙11促銷活動、新產品發布</small>
                  </li>
                  <li class="mb-2">
                    <strong>發送平台</strong>（必填）
                    <br>
                    <small class="text-muted">可填入平台名稱或 ID，多個平台請用空格或逗號分隔</small>
                    <br>
                    <small class="text-muted">範例：我的LINE頻道 我的Telegram頻道 或 channel_123 channel_456</small>
                  </li>
                  <li class="mb-2">
                    <strong>標籤名稱</strong>（可選）
                    <br>
                    <small class="text-muted">可填入標籤名稱或 ID，多個標籤請用空格或逗號分隔</small>
                    <br>
                    <small class="text-muted">範例：VIP會員 新客戶 或 t_abc123 t_def456</small>
                    <br>
                    <small class="text-muted">留空表示不篩選標籤</small>
                  </li>
                  <li class="mb-2">
                    <strong>手機號碼</strong>（可選）
                    <br>
                    <small class="text-muted">篩選條件：只發送給符合此手機號碼的會員</small>
                    <br>
                    <small class="text-muted">範例：0912345678</small>
                    <br>
                    <small class="text-muted">留空表示不篩選手機號碼</small>
                  </li>
                  <li class="mb-2">
                    <strong>電子郵件</strong>（可選）
                    <br>
                    <small class="text-muted">篩選條件：只發送給符合此電子郵件的會員</small>
                    <br>
                    <small class="text-muted">範例：user@example.com</small>
                    <br>
                    <small class="text-muted">留空表示不篩選電子郵件</small>
                  </li>
                  <li class="mb-2">
                    <strong>發送時間</strong>（可選）
                    <br>
                    <small class="text-muted">立即發送：留空</small>
                    <br>
                    <small class="text-muted">預約發送：格式為 YYYY-MM-DD HH:mm（24小時制）</small>
                    <br>
                    <small class="text-muted">範例：2024-12-31 23:59</small>
                  </li>
                  <li class="mb-2">
                    <strong>訊息內容</strong>（必填）
                    <br>
                    <small class="text-muted">要發送的訊息文字內容</small>
                    <br>
                    <small class="text-muted">範例：您好，這是測試訊息</small>
                  </li>
                </ol>
              </div>

              <div class="mb-3">
                <strong>注意事項：</strong>
                <ul class="mb-0 pl-3">
                  <li>支援 Excel (.xlsx, .xls) 和 CSV (.csv) 格式</li>
                  <li>CSV 檔案：所有欄位請使用逗號（,）分隔，如果欄位內容包含逗號，請用雙引號（"）包圍整個欄位</li>
                  <li>Excel 檔案：請確保每列對應一個推播資料，欄位順序與 CSV 相同</li>
                  <li>平台和標籤可以使用名稱或 ID，系統會自動識別</li>
                  <li>多個平台或標籤請用空格或逗號分隔</li>
                  <li>建議先下載「ID 對照表」查看可用的平台和標籤</li>
                </ul>
              </div>

              <div>
                <strong>完整範例：</strong>
                <pre class="bg-light p-2 rounded small mb-0">推播名稱,發送平台,標籤名稱,手機號碼,電子郵件,發送時間,訊息內容
雙11促銷,我的LINE頻道,VIP會員,,,2024-12-25 10:00,雙11特價活動開始了！
新產品發布,channel_123 channel_456,,0912345678,,,新產品上架通知</pre>
              </div>
            </b-card>
          </b-collapse>

          <b-button
            v-b-toggle.import-instructions
            variant="link"
            size="sm"
            class="p-0 mt-1"
          >
            <feather-icon icon="ChevronDownIcon" size="14" />
            <span class="ml-25">查看詳細說明</span>
          </b-button>

          <div class="d-flex gap-2 mt-2">
            <b-link
              href="#"
              @click.prevent="downloadTemplate"
            >
              <feather-icon icon="DownloadIcon" size="14" />
              <span class="ml-25">下載範本檔案</span>
            </b-link>
            <b-link
              href="#"
              @click.prevent="downloadReferenceTable"
            >
              <feather-icon icon="FileTextIcon" size="14" />
              <span class="ml-25">下載 ID 對照表</span>
            </b-link>
          </div>
        </b-form-group>

      </b-modal>

      <!-- Table -->
      <AppSmartTable
        ref="refPaginationTable"
        should-load-data
        :fetch-all="fetchAll"
        :tableColumns="tableColumns"
        :line-numbers="true"
        @add-handler="() => $router.push({ name: `${$route.name}-id`, params: { id: 'add' } })"
      >
        <!-- Column: Name -->
        <template #cell(name)="data">
          <div class="d-flex align-items-center">
            <span class="mr-1">{{ data.row.name }}</span>
            <small class="d-flex align-items-center">
              <template v-if="data.row.status === 'working'">
                <feather-icon
                  icon="CircleIcon"
                  size="8"
                  class="text-warning bg-warning rounded-circle mr-25"
                />
                <span class="text-warning">處理中</span>
              </template>

              <template v-else-if="data.row.status === 'draft'">
                <feather-icon
                  icon="CircleIcon"
                  size="8"
                  class="text-secondary bg-secondary rounded-circle mr-25"
                />
                <span class="text-secondary">草稿</span>
              </template>

              <template v-else-if="data.row.status === 'failed'">
                <feather-icon
                  icon="CircleIcon"
                  size="8"
                  class="text-danger bg-danger rounded-circle mr-25"
                />
                <span class="text-danger">失敗</span>
              </template>
            </small>
          </div>
          <small
            v-if="data.row.last_broadcast_at && data.row.status === 'done'"
            class="text-success"
          >
            已發送: {{ $d(data.row.last_broadcast_at, { format: 'YYYY-MM-DD HH:mm' }) }}
          </small>
          <small
            v-else-if="data.row.scheduled_at && data.row.status === 'done'"
            class="text-warning"
          >
            預約排程: {{ $d(data.row.scheduled_at, { format: 'YYYY-MM-DD HH:mm' }) }}
          </small>
        </template>

        <!-- Column: Platform -->
        <template #cell(platform)="data">
          <div
            v-for="(channelId, index) in data.row.platform"
            :key="`channel-${index}`"
          >
            <AppPlatformIcon
              :value="channels.find(channel => channel.id === channelId)?.platform"
              size="16"
              class="mr-25"
            />
            <small>{{ channels.find(channel => channel.id === channelId)?.name }}</small>
          </div>
        </template>

        <!-- Column: Action -->
        <template #cell(action)="data">
          <b-button
            v-if="data.row.status === 'draft' || data.row.status === 'scheduled'"
            v-ripple.400="'rgba(255, 255, 255, 0.15)'"
            variant="outline-success"
            size="sm"
            class="btn-icon ml-50"
            @click="() => $router.push({ name: `${$route.name}-id`, params: { id: data.row.id } })"
          >
            <feather-icon icon="Edit2Icon" />
          </b-button>

          <b-button
            v-ripple.400="'rgba(255, 255, 255, 0.15)'"
            variant="outline-danger"
            size="sm"
            class="btn-icon ml-50"
            @click="removeRecord(data.row)"
          >
            <feather-icon icon="Trash2Icon" />
          </b-button>
        </template>
        <!-- / End Table -->
      </AppSmartTable>
    </b-card>
  </div>
</template>

<script setup>
import Vue, { ref } from 'vue'
import AppSmartTable from '@/components/app-smart-table/AppSmartTable.vue'
import AppCustomSearch from '@/components/app-smart-table/AppCustomSearch.vue'
import AppPlatformIcon from '@/components/app-platform/AppPlatformIcon.vue'
import { useRouter, useRoute } from 'vue-router/composables'
import { getNameByLocale } from '@/libs/locale'
import { useBroadcastStore } from './useBroadcastStore'
import ExcelJS from 'exceljs'

// 取得路由參數
const router = useRouter()
const route = useRoute()

// Store 方法 (API)
const store = useBroadcastStore()

// DOM Element (Ref)
const refPaginationTable = ref(null)
const importFile = ref(null)

// 批量匯入相關
const showImportModal = ref(false)
const importResult = ref(null)

// 渠道列表
const channels = ref([])

// Column
const tableColumns = [
  { label: '推播名稱', field: 'name', class: 'text-nowrap', width: '0' },
  { label: '管道名稱', field: 'platform', class: 'text-nowrap' },
  { label: '建立於', field: 'created_at', class: 'text-nowrap', width: '0', formatFn: value => Vue.prototype.$d(value && new Date(value), { format: 'YYYY-MM-DD HH:mm' }), },
  { label: '', field: 'action', class: 'text-nowrap text-right', width: '0' },
]

const fetchAll = (ctx, callback) => {
  store
    .fetchList(ctx)
    .then(response => {
      const { data, meta } = response.data

      callback(data, meta.total)
    })
}

const removeRecord = row => {
  refPaginationTable.value.removeClosure(() => {
    store
      .removeData(row.id)
      .then(response => {
        refPaginationTable.value.refetchData('remove')
      })
  })
}

// 批量匯入處理
const handleImport = () => {
  if (!importFile.value) {
    Vue.swal.fire({
      title: '請選擇檔案',
      type: 'warning',
    })
    return
  }

  const formData = new FormData()
  formData.append('file', importFile.value)

  Vue.swal.fire({
    title: '匯入中，請稍候...',
    allowOutsideClick: false,
    willOpen: () => {
      Vue.swal.showLoading()
    },
  })

  store
    .importBroadcasts(formData)
    .then(response => {
      Vue.swal.close()
      const { data } = response.data

      // 檢查是否有錯誤
      const hasErrors = data.failed_count > 0 || (data.errors && data.errors.length > 0)

      if (hasErrors) {
        // 有錯誤時，使用 SweetAlert 顯示詳細錯誤
        let errorHtml = `<div style="text-align: left; max-height: 400px; overflow-y: auto;">`
        errorHtml += `<p><strong>匯入結果：成功 ${data.success_count} 筆，失敗 ${data.failed_count} 筆</strong></p>`

        if (data.errors && data.errors.length > 0) {
          errorHtml += `<p><strong>錯誤詳情（共 ${data.errors.length} 個錯誤）：</strong></p>`
          errorHtml += `<ul style="margin: 0; padding-left: 20px;">`

          data.errors.forEach((error, index) => {
            const errorLine = typeof error === 'object' ? error.line : '?'
            const errorMessage = typeof error === 'object' ? error.message : error
            const errorData = typeof error === 'object' ? error.data : null

            errorHtml += `<li style="margin-bottom: 10px;">`
            errorHtml += `<strong style="color: #dc3545;">第 ${errorLine} 行：</strong>${errorMessage}`

            if (errorData) {
              errorHtml += `<div style="margin-top: 5px; padding: 5px; background: #f8f9fa; border-radius: 4px; font-size: 12px;">`
              errorHtml += `<strong>該行資料：</strong><br>`
              Object.keys(errorData).forEach(key => {
                errorHtml += `${key}：${errorData[key]}<br>`
              })
              errorHtml += `</div>`
            }

            errorHtml += `</li>`
          })

          errorHtml += `</ul>`
        }

        errorHtml += `</div>`

        Vue.swal.fire({
          title: '匯入完成（有錯誤）',
          html: errorHtml,
          type: 'error',
          width: '600px',
          confirmButtonText: '我知道了',
          allowOutsideClick: false,
        }).then(() => {
          // 關閉模態框並重新整理列表
          showImportModal.value = false
          if (data.success_count > 0) {
            refPaginationTable.value?.refetchData('import')
          }
        })
      } else {
        // 全部成功
        Vue.swal.fire({
          title: '匯入成功',
          text: `成功匯入 ${data.success_count} 筆推播`,
          type: 'success',
          confirmButtonText: '確定',
        }).then(() => {
          showImportModal.value = false
          refPaginationTable.value?.refetchData('import')
        })
      }
    })
    .catch(error => {
      Vue.swal.close()
      const errorResponse = error.response?.data
      const errorMessage = errorResponse?.message || '匯入失敗，請檢查檔案格式是否正確'
      const errors = errorResponse?.errors || [errorMessage]

      // 格式化錯誤訊息
      let errorHtml = `<div style="text-align: left;">`
      errorHtml += `<p><strong>${errorMessage}</strong></p>`

      if (Array.isArray(errors) && errors.length > 0) {
        errorHtml += `<ul style="margin: 0; padding-left: 20px;">`
        errors.forEach(error => {
          const errorText = typeof error === 'object' ? error.message || JSON.stringify(error) : error
          errorHtml += `<li>${errorText}</li>`
        })
        errorHtml += `</ul>`
      }

      errorHtml += `</div>`

      Vue.swal.fire({
        title: '匯入失敗',
        html: errorHtml,
        type: 'error',
        width: '500px',
        confirmButtonText: '我知道了',
      })
    })
}

// 重置匯入表單
const resetImportForm = () => {
  importFile.value = null
  importResult.value = null
}

// 下載範本檔案
const downloadTemplate = async () => {
  try {
    // 創建新的 Excel 工作簿
    const workbook = new ExcelJS.Workbook()
    const worksheet = workbook.addWorksheet('推播匯入範本')

    // 設定欄位寬度
    worksheet.columns = [
      { header: '推播名稱', key: 'name', width: 20 },
      { header: '發送平台', key: 'platform', width: 30 },
      { header: '標籤名稱', key: 'tags', width: 30 },
      { header: '手機號碼', key: 'phone', width: 15 },
      { header: '電子郵件', key: 'email', width: 25 },
      { header: '發送時間', key: 'scheduled_at', width: 20 },
      { header: '訊息內容', key: 'message', width: 40 },
    ]

    // 設定標題列樣式
    worksheet.getRow(1).font = { bold: true }
    worksheet.getRow(1).fill = {
      type: 'pattern',
      pattern: 'solid',
      fgColor: { argb: 'FFE0E0E0' },
    }
    worksheet.getRow(1).alignment = { vertical: 'middle', horizontal: 'center' }

    // 設定特定欄位為文字格式（避免 Excel 自動轉換）
    // D 欄：手機號碼（第 4 欄）
    worksheet.getColumn(4).numFmt = '@' // @ 表示文字格式

    // 添加說明行（第二行）
    worksheet.insertRow(2, ['必填', '必填', '選填', '選填', '選填', '選填', '必填'])
    worksheet.getRow(2).font = { italic: true, size: 10 }
    worksheet.getRow(2).alignment = { vertical: 'middle', horizontal: 'center' }

    // 添加範例資料
    const exampleData = [
      {
        name: '範例推播1',
        platform: '平台名稱1 平台名稱2',
        tags: '標籤名稱1 標籤名稱2',
        phone: '',
        email: '',
        scheduled_at: '2024-12-31 23:59',
        message: '這是範例訊息內容',
      },
      {
        name: '範例推播2',
        platform: '平台名稱1',
        tags: '',
        phone: '0912345678',
        email: '',
        scheduled_at: '',
        message: '這是立即發送的推播',
      },
    ]

    exampleData.forEach((row, index) => {
      const rowNumber = index + 3 // 從第 3 行開始（第 1 行是標題，第 2 行是說明）
      const addedRow = worksheet.addRow(row)

      // 確保手機號碼欄位（D 欄）的值被設定為文字格式
      if (row.phone) {
        const phoneCell = addedRow.getCell(4) // D 欄是第 4 欄
        phoneCell.value = row.phone
        phoneCell.numFmt = '@' // 強制設定為文字格式
      }
    })

    // 生成 Excel 檔案
    const buffer = await workbook.xlsx.writeBuffer()
    const blob = new Blob([buffer], {
      type: 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
    })
    const url = URL.createObjectURL(blob)
    const link = document.createElement('a')
    link.href = url
    link.setAttribute('download', '推播匯入範本.xlsx')
    link.style.visibility = 'hidden'
    document.body.appendChild(link)
    link.click()
    document.body.removeChild(link)
    URL.revokeObjectURL(url)
  } catch (error) {
    console.error('下載範本失敗:', error)
    Vue.swal.fire({
      title: '下載失敗',
      text: '無法生成 Excel 範本檔案',
      type: 'error',
    })
  }
}

// 下載 ID 對照表
const downloadReferenceTable = () => {
  Vue.swal.fire({
    title: '產生對照表中，請稍候...',
    allowOutsideClick: false,
    willOpen: () => {
      Vue.swal.showLoading()
    },
  })

  store
    .getReferenceTable()
    .then(response => {
      Vue.swal.close()
      const { data } = response.data

      // 建立 CSV 內容（Excel 可開啟的格式）
      let csvContent = '\ufeff'

      // 標題
      csvContent += '推播匯入 ID 對照表\n'
      csvContent += `產生時間：${new Date().toLocaleString('zh-TW')}\n`
      csvContent += '\n'

      // 平台對照表
      csvContent += '【平台對照表】\n'
      csvContent += 'ID,平台名稱,平台類型\n'
      if (data.channels && data.channels.length > 0) {
        data.channels.forEach(channel => {
          // 使用等號格式強制 Excel 將 ID 視為文字格式
          // 格式：="ID" 這樣 Excel 會將其視為文字
          const id = `="${channel.id}"`
          const name = (channel.name || '').replace(/"/g, '""')
          const platform = (channel.platform || '').replace(/"/g, '""')
          csvContent += `${id},"${name}","${platform}"\n`
        })
      } else {
        csvContent += '（目前沒有可用的平台）\n'
      }

      csvContent += '\n'

      // 標籤對照表
      csvContent += '【標籤對照表】\n'
      csvContent += 'ID,標籤名稱(中文),標籤名稱(英文)\n'
      if (data.tags && data.tags.length > 0) {
        data.tags.forEach(tag => {
          // 使用等號格式強制 Excel 將 ID 視為文字格式
          const id = `="${tag.id}"`
          const nameZh = (getNameByLocale(tag.name, 'zh_TW') || (tag.name_zh_TW || tag.name || '')).replace(/"/g, '""')
          const nameEn = (getNameByLocale(tag.name, 'en') || (tag.name_en || tag.name || '')).replace(/"/g, '""')
          csvContent += `${id},"${nameZh}","${nameEn}"\n`
        })
      } else {
        csvContent += '（目前沒有可用的標籤）\n'
      }

      csvContent += '\n'
      csvContent += '【使用說明】\n'
      csvContent += '1. 在匯入 CSV 檔案時，可以使用平台/標籤的 ID 或名稱\n'
      csvContent += '2. 多個平台或標籤請用空格或逗號分隔\n'
      csvContent += '3. 範例：channel_123 或 "我的LINE頻道"\n'

      // 下載檔案（使用 CSV 格式，Excel 可以開啟）
      const blob = new Blob([csvContent], { type: 'text/csv;charset=utf-8;' })
      const link = document.createElement('a')
      const url = URL.createObjectURL(blob)
      link.setAttribute('href', url)
      link.setAttribute('download', `推播ID對照表_${new Date().toISOString().split('T')[0]}.csv`)
      link.style.visibility = 'hidden'
      document.body.appendChild(link)
      link.click()
      document.body.removeChild(link)
    })
    .catch(error => {
      Vue.swal.close()
      Vue.swal.fire({
        title: '下載失敗',
        text: error.response?.data?.message || '無法下載對照表',
        type: 'error',
      })
    })
}

// 取得渠道列表
Vue.prototype.$http
  .post('/api/backend/channels/options')
  .then(response => {
    channels.value = response.data.data
  })
</script>

<style>
</style>
