<template>
  <div class="pb-1">
    <b-card>
      <!-- 側邊欄處理 -->
      <handler-sidebar-active
        ref="refHandlerSidebar"
        @refresh="refPaginationTable.refetchData()"
      />

      <AppCustomSearch
        should-load-data
        :columns="[
          {
            label: '標籤',
            field: 'tags.id',
            options: Object.fromEntries(
              refTagSelect?.options?.map(({ id, name }) => [
                id,
                getNameByLocale(name),
              ]) || []
            ),
          },
          { field: 'searchJoin', hidden: true },
          { field: 'searchFields', hidden: true },
        ]"
        :filters="{ ...$attrs['filters'], 'tags.id': $route.query?.tag_id }"
        :customFilters="{ searchJoin: 'and' }"
        @search="(params) => refPaginationTable.refetchData(params)"
      >
        <template #default="{ filter }">
          <b-row>
            <b-form-group class="col">
              <AppSelect
                ref="refTagSelect"
                v-model="filter['tags.id']"
                label="name"
                placeholder="-- 請選擇標籤 --"
                :http="{
                  lazy: true,
                  method: 'post',
                  url: '/api/backend/tags/options',
                  then: (response) => response.data.data,
                }"
                :getOptionLabel="(option) => getNameByLocale(option.name)"
                :reduce="(option) => option.id"
              />
            </b-form-group>
          </b-row>
        </template>
      </AppCustomSearch>

      <!-- Table -->
      <AppSmartTable
        ref="refPaginationTable"
        :fetch-all="fetchAll"
        :tableColumns="tableColumns"
        :line-numbers="true"
        group="channel_id"
        class="mt-1"
      >
        <!-- Export and Import Dropdown -->
        <template #header-export-action>
          <b-dropdown
            v-ripple.400="'rgba(113, 102, 240, 0.15)'"
            text="功能"
            variant="flat-secondary"
            class="ml-50 btn-icon"
          >
            <b-dropdown-item @click="openImportModal">
              <feather-icon icon="FileTextIcon" size="14" class="mr-25" />
              匯入/匯出
            </b-dropdown-item>
          </b-dropdown>
        </template>
        <!-- Table Header Row -->
        <template #table-header-row="data">
          <AppPlatformIcon
            v-if="data.row?.children?.[0]?.channel"
            :value="data.row?.children?.[0]?.channel?.platform"
            size="20"
            variant="transparent"
            class="badge-minimal"
          />
          {{ data.row?.children?.[0]?.channel?.name || "N/A" }}
        </template>

        <!-- Column: Display Name -->
        <template #cell(name)="data">
          <div class="d-flex align-items-center">
            <b-avatar
              size="45"
              :src="data.row.picture_url"
              :text="avatarText(data.row.name)"
              badge-offset="-0.5em"
              badge-variant="secondary"
              variant="light-primary"
              class="mr-1"
            >
              <template #badge>
                <feather-icon
                  icon="RefreshCwIcon"
                  size="12"
                  class="text-w cursor-pointer text-white"
                  @click="updateRecord(data.row)"
                />
              </template>
            </b-avatar>

            <div class="d-flex flex-column">
              <b-link @click="refHandlerSidebar.handleClick(data.row)">
                {{ data.value }}
              </b-link>

              <!-- 專屬專員 -->
              <small
                v-if="data.row.attribution_user"
                class="d-flex align-items-center"
                style="color: #4caf50"
                title="專屬專員"
              >
                <feather-icon icon="UserIcon" size="12" class="mr-25" />
                <span>專員: {{ data.row.attribution_user.name }}</span>
              </small>
            </div>
          </div>
        </template>

        <!-- Column: Tags -->
        <template #cell(tags)="data">
          <b-badge
            v-for="(tag, index) in getVisibleTags(data.row.tags || [])
              .visibleTags"
            :key="index"
            variant="light-secondary"
            class="mr-25"
          >
            {{ getNameByLocale(tag.name) }}
          </b-badge>

          <template v-if="getVisibleTags(data.row.tags || []).hiddenCount > 0">
            <b-badge
              :id="`popover-keys-${data.id}`"
              href="#"
              variant="dark"
              @click="refHandlerSidebar.handleClick(data.row)"
            >
              +{{ getVisibleTags(data.row.tags || []).hiddenCount }}
            </b-badge>
          </template>
        </template>

        <!-- Column: Status -->
        <template #cell(status)="data">
          <b-badge
            v-if="data.row.status === 'follow'"
            variant="success"
            class="mr-25"
          >
            追蹤
          </b-badge>
          <b-badge
            v-else-if="data.row.status === 'notfriend'"
            variant="warning"
            class="mr-25"
          >
            非好友
          </b-badge>
          <b-badge
            v-else-if="
              data.row.status === 'unfollow' || data.row.status === 'blocked'
            "
            variant="danger"
            class="mr-25"
          >
            封鎖
          </b-badge>
          <b-badge v-else variant="secondary" class="mr-25">
            {{ data.row.status || "未知" }}
          </b-badge>
        </template>

        <!-- Column: Bot Paused At -->
        <template #cell(bot_paused_at)="data">
          <b-badge v-if="data.row.bot_paused_at" variant="warning">
            暫停中
          </b-badge>
          <b-badge v-else variant="success"> 運作中 </b-badge>
        </template>

        <!-- Column: Action -->
        <template #cell(action)="data">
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

    <!-- Import/Export Modal -->
    <b-modal
      id="import-export-modal"
      ref="refImportExportModal"
      title="匯入/匯出會員資料"
      size="lg"
      @hidden="resetImportForm"
    >
      <b-tabs content-class="mt-2">
        <!-- 匯出 Tab -->
        <b-tab title="匯出" active>
          <b-alert variant="info" class="mb-2">
            <strong>匯出說明：</strong>
            <ul class="mb-0 mt-1">
              <li>點擊下方按鈕可匯出所有會員資料為 Excel 檔案</li>
              <li>匯出的檔案包含所有基本欄位和 Meta 欄位</li>
              <li>可用於備份或批量編輯後再匯入</li>
            </ul>
          </b-alert>

          <b-button variant="primary" block @click="handleExport">
            <feather-icon icon="CornerUpRightIcon" size="16" class="mr-25" />
            匯出會員資料
          </b-button>
        </b-tab>

        <!-- 匯入 Tab -->
        <b-tab title="匯入">
          <b-form-group label="選擇 Excel 檔案" label-for="import-file">
            <b-form-file
              id="import-file"
              v-model="importForm.file"
              accept=".xlsx,.xls"
              placeholder="選擇檔案或拖放檔案到此處"
              drop-placeholder="拖放檔案到此處"
              @change="handleFileSelect"
            />
          </b-form-group>

          <div v-if="importForm.fileName" class="mt-2 mb-2">
            <b-badge variant="success">
              <feather-icon icon="FileIcon" size="14" class="mr-25" />
              {{ importForm.fileName }}
            </b-badge>
          </div>

          <b-button
            variant="primary"
            block
            :disabled="!importForm.file"
            @click="handleImport"
          >
            <feather-icon icon="UploadIcon" size="16" class="mr-25" />
            開始匯入
          </b-button>
        </b-tab>
      </b-tabs>

      <template #modal-footer="{ cancel }">
        <b-button variant="secondary" @click="cancel"> 關閉 </b-button>
      </template>
    </b-modal>
  </div>
</template>

<script setup>
import Vue, { ref, computed } from "vue";
import AppSmartTable from "@/components/app-smart-table/AppSmartTable.vue";
import AppCustomSearch from "@/components/app-smart-table/AppCustomSearch.vue";
import AppPlatformIcon from "@/components/app-platform/AppPlatformIcon.vue";
import AppSelect from "@/components/app-select/AppSelect.vue";
import HandlerSidebarActive from "./components/MemberHandlerSidebar.vue";
import { useRouter, useRoute } from "vue-router/composables";
import { avatarText } from "@core/utils/filter";
import { getNameByLocale } from "@/libs/locale";
import { useMemberStore } from "./useMemberStore";
import moment from "moment";

// 取得路由參數
const router = useRouter();
const route = useRoute();

// Store 方法 (API)
const store = useMemberStore();

// DOM Element (Ref)
const refPaginationTable = ref(null);
const refHandlerSidebar = ref(null);
const refTagSelect = ref(null);
const refImportExportModal = ref(null);

// Column
const tableColumns = [
  { label: "帳號名稱", field: "name", class: "text-nowrap", width: "192px" },
  {
    label: "使用者ID",
    field: "platform_user_id",
    class: "text-nowrap",
  },
  { label: "標籤", field: "tags", class: "text-nowrap" },
  {
    label: "加入時間",
    field: "created_at",
    class: "text-nowrap",
    width: "0",
    formatFn: (value) => moment(value).fromNow(),
  },
  {
    label: "最後互動",
    field: "updated_at",
    class: "text-nowrap",
    width: "0",
    formatFn: (value) => moment(value).fromNow(),
  },
  {
    label: "狀態",
    field: "status",
    class: "text-nowrap text-center",
    width: "0",
  },
  {
    label: "機器人",
    field: "bot_paused_at",
    class: "text-nowrap text-center",
    width: "0",
  },
  { label: "", field: "action", class: "text-nowrap text-right", width: "0" },
];

const fetchAll = (ctx, callback) => {
  store.fetchList(ctx).then((response) => {
    const { data, meta } = response.data;

    callback(data, meta.total);
  });
};

const updateRecord = (row) => {
  Vue.swal.fire({
    title: "更新資料中...",
    showConfirmButton: false,
    willOpen: () => {
      Vue.swal.showLoading();
    },
  });

  store
    .updateData(row.id)
    .then((response) => {
      refPaginationTable.value.refetchData("update");
    })
    .finally(() => {
      Vue.swal.close();
    });

  return;
  Vue.swal({
    title: "更新資料",
    text: "確定要更新資料嗎？",
    icon: "warning",
    buttons: ["取消", "確定"],
    dangerMode: true,
  }).then((willUpdate) => {
    console.log("willUpdate", willUpdate);

    // if (willUpdate) {
    //   store
    //     .updateData(row.id)
    //     .then(response => {
    //       refPaginationTable.value.refetchData('update')
    //     })
    // }
  });
};

const removeRecord = (row) => {
  refPaginationTable.value.removeClosure(() => {
    store.removeData(row.id).then((response) => {
      refPaginationTable.value.refetchData("remove");
    });
  });
};

const getVisibleTags = (tags, maxChars = 15) => {
  let visibleTags = [];
  let totalChars = 0;

  for (let tag of tags) {
    const name = getNameByLocale(tag.name) || "";
    const tagLength = name.length;

    // 檢查添加當前標籤後是否超過最大字元限制
    if (totalChars + tagLength + (visibleTags.length > 0 ? 1 : 0) <= maxChars) {
      // 如果不是第一個標籤，計算一個額外的空格或分隔符的字元
      totalChars += tagLength + (visibleTags.length > 0 ? 1 : 0);
      visibleTags.push(tag);
    } else {
      break;
    }
  }

  const hiddenCount = tags.length - visibleTags.length;

  return { visibleTags, hiddenCount };
};

// 匯入表單
const importForm = ref({
  file: null,
  fileName: "",
});

// 打開匯入/匯出模態框
const openImportModal = () => {
  refImportExportModal.value.show();
};

// 處理檔案選擇
const handleFileSelect = (event) => {
  const file = event.target.files?.[0];
  if (file) {
    importForm.value.file = file;
    importForm.value.fileName = file.name;
  }
};

// 重置匯入表單
const resetImportForm = () => {
  importForm.value = {
    file: null,
    fileName: "",
  };
};

// 處理匯入
const handleImport = () => {
  if (!importForm.value.file) {
    Vue.swal.fire({
      title: "請選擇要匯入的檔案",
      icon: "warning",
    });
    return;
  }

  Vue.swal.fire({
    title: "匯入中，請稍候...",
    showConfirmButton: false,
    allowOutsideClick: false,
    willOpen: () => {
      Vue.swal.showLoading();
    },
  });

  const formData = new FormData();
  formData.append("file", importForm.value.file);

  store
    .importData(formData)
    .then((response) => {
      Vue.swal.close();
      refImportExportModal.value.hide();
      refPaginationTable.value.refetchData("update");

      const { success_count, error_count, errors } = response.data.data || {};
      let message = response.data.message || "匯入完成";

      if (errors && errors.length > 0) {
        message += `\n\n錯誤詳情：\n${errors
          .map((e) => `第 ${e.row} 行：${e.message}`)
          .join("\n")}`;
      }

      Vue.swal.fire({
        title: "匯入完成",
        html: `
          <div class="text-left">
            <p>${message}</p>
            ${
              success_count !== undefined
                ? `<p><strong>成功：</strong>${success_count} 筆</p>`
                : ""
            }
            ${
              error_count !== undefined
                ? `<p><strong>失敗：</strong>${error_count} 筆</p>`
                : ""
            }
          </div>
        `,
        icon: error_count > 0 ? "warning" : "success",
        confirmButtonText: "確定",
      });
    })
    .catch((error) => {
      console.error(error);
      Vue.swal.close();
      Vue.swal.fire({
        title: "匯入失敗",
        text: error.response?.data?.message || "請聯絡管理員",
        icon: "error",
      });
    });
};

// 處理匯出
const handleExport = () => {
  Vue.swal.fire({
    title: "匯出中，請稍候！",
    allowOutsideClick: false,
    willOpen: () => {
      Vue.swal.showLoading();
    },
  });

  store
    .exportData()
    .then((response) => {
      // 創建下載連結
      const url = URL.createObjectURL(
        new Blob([response.data], {
          type: "application/vnd.openxmlformats-officedocument.spreadsheetml.sheet",
        })
      );
      const fileLink = document.createElement("a");
      fileLink.href = url;
      fileLink.setAttribute(
        "download",
        `members-export-${new Date().getTime()}.xlsx`
      );
      document.body.appendChild(fileLink);
      fileLink.click();
      fileLink.parentNode.removeChild(fileLink);
      URL.revokeObjectURL(url);

      Vue.swal.close();

      Vue.swal.fire({
        title: "匯出成功",
        icon: "success",
        toast: true,
        position: "top",
        showConfirmButton: false,
        timer: 3000,
        timerProgressBar: true,
      });
    })
    .catch((error) => {
      console.error(error);
      Vue.swal.close();
      Vue.swal.fire({
        title: "匯出失敗",
        text: error.response?.data?.message || "請聯絡管理員",
        icon: "error",
      });
    });
};
</script>

<style></style>
