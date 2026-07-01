<template>
  <div>
    <LinkedCard
      @loading="(val) => (isTableLoading = val)"
      @finish="refPaginationTable.refetchData()"
    />

    <b-card class="mb-2">
      <!-- Table -->
      <AppSmartTable
        ref="refPaginationTable"
        group="platform"
        should-load-data
        no-header-search
        :loading="isTableLoading"
        :fetch-all="fetchAll"
        :tableColumns="tableColumns"
        :line-numbers="true"
      >
        <!-- Header -->
        <template #header="{ refresh }">
          <div class="d-flex align-items-center justify-content-between mb-50">
            <h4 class="font-weight-bolder d-block text-nowrap">
              <feather-icon icon="ToolIcon" size="18" />
              連結渠道專頁
            </h4>

            <b-button
              v-ripple.400="'rgba(186, 191, 199, 0.15)'"
              variant="outline-secondary"
              style="border: 1px solid #d8d6de !important"
              class="btn-icon"
              @click="refresh"
            >
              <feather-icon icon="RefreshCcwIcon" size="16" />
            </b-button>
          </div>
        </template>

        <!-- Empty State -->
        <div slot="emptystate">
          <div class="p-1 text-center text-muted">目前無資料</div>
        </div>

        <!-- Table Header Row -->
        <template #table-header-row="data">
          <AppPlatformIcon :value="data.row.label" size="25" class="mr-50" />
          <span v-if="data.row.label === 'LINE'">Line 官方帳號</span>
          <span v-else>未知</span>
        </template>

        <!-- Column: Info -->
        <template #cell(info)="data">
          <div class="d-flex align-items-center pb-0">
            <feather-icon
              icon="CircleIcon"
              size="8"
              :class="
                data.row.status === 'active'
                  ? 'text-success bg-success'
                  : 'text-secondary bg-secondary'
              "
              class="rounded-circle mr-75"
            />
            <b-avatar
              :src="data.row.picture_url || data.row.meta_data?.picture_base64"
              size="3rem"
            />
            <div class="text-nowrap ml-1">
              <b-link
                :to="{
                  name: `${$route.name}-id-view`,
                  params: { id: data.row.id },
                }"
                class="font-weight-bolder d-block text-nowrap"
              >
                {{ data.row.name }}
              </b-link>
              <small class="text-muted">{{ data.row.id }}</small>
            </div>
          </div>
        </template>

        <!-- Column: Link -->
        <template #cell(link)="data">
          <b-form-group class="m-0">
            <b-input-group class="input-group-merge">
              <b-form-input
                disabled
                size="sm"
                :value="generateLink(data.row)"
              />

              <template #append>
                <b-input-group-text
                  tag="a"
                  :href="generateLink(data.row)"
                  target="_blank"
                  style="background-color: #efefef"
                  class="p-0"
                >
                  <feather-icon
                    icon="ExternalLinkIcon"
                    class="cursor-pointer"
                  />
                </b-input-group-text>

                <b-input-group-text
                  style="background-color: #efefef"
                  class="px-50"
                  @click="clipboardText(generateLink(data.row))"
                >
                  <feather-icon icon="ClipboardIcon" class="cursor-pointer" />
                </b-input-group-text>
              </template>
            </b-input-group>
          </b-form-group>
        </template>

        <!-- Column: Status -->
        <template #cell(status)="data">
          <b-badge v-if="data.row.status === 'active'" variant="success">
            運作中
          </b-badge>

          <b-badge v-else>{{ data.row.status || "N/A" }}</b-badge>
        </template>

        <!-- Column: Action -->
        <template #cell(action)="data">
          <div>
            <b-button
              v-if="data.row.status !== 'active'"
              :disabled="
                data.row.platform !== 'FACEBOOK' &&
                data.row.platform !== 'INSTAGRAM' &&
                data.row.platform !== 'LINE'
              "
              size="sm"
              variant="outline-primary"
              class="ml-50"
              @click="changeStatus(data.row, 'active')"
            >
              要求連結
            </b-button>

            <b-button
              v-if="data.row.status === 'active'"
              :disabled="
                data.row.platform !== 'FACEBOOK' &&
                data.row.platform !== 'INSTAGRAM' &&
                data.row.platform !== 'LINE'
              "
              size="sm"
              variant="outline-secondary"
              class="ml-50"
              @click="changeStatus(data.row, 'inactive')"
            >
              取消連結
            </b-button>

            <b-button
              v-if="data.row.platform === 'LINE'"
              v-ripple.400="'rgba(255, 255, 255, 0.15)'"
              variant="outline-info"
              size="sm"
              class="ml-50"
              @click="syncMembers(data.row)"
            >
              <feather-icon icon="RefreshCwIcon" size="14" class="mr-25" />
              同步會員
            </b-button>

            <b-button
              v-ripple.400="'rgba(255, 255, 255, 0.15)'"
              variant="outline-success"
              size="sm"
              class="btn-icon ml-50"
              @click="
                () =>
                  $router.push({
                    name: `${$route.name}-id`,
                    params: { id: data.row.id },
                  })
              "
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
          </div>
        </template>
        <!-- / End Table -->
      </AppSmartTable>
    </b-card>
  </div>
</template>

<script setup>
import Vue, { ref } from "vue";
import AppSmartTable from "@/components/app-smart-table/AppSmartTable.vue";
import AppCustomSearch from "@/components/app-smart-table/AppCustomSearch.vue";
import AppPlatformIcon from "@/components/app-platform/AppPlatformIcon.vue";
import LinkedCard from "./components/LinkedCard.vue";
import { useRouter, useRoute } from "vue-router/composables";
import { useChannelStore } from "./useChannelStore";
import facebook from "@/libs/facebook.js";

// 取得路由參數
const router = useRouter();
const route = useRoute();

// Store 方法 (API)
const store = useChannelStore();

// DOM Element (Ref)
const refPaginationTable = ref(null);

// 載入中
const isTableLoading = ref(false);

// Column
const tableColumns = [
  { label: "渠道專頁", field: "info", width: "0" },
  { label: "網址開啟對話", field: "link", class: "text-nowrap" },
  { label: "", field: "action", class: "text-nowrap text-right", width: "0" },
];

const fetchAll = (ctx, callback) => {
  isTableLoading.value = true;

  store
    .fetchList(ctx)
    .then((response) => {
      const { data, meta } = response.data;

      callback(data, meta.total);
    })
    .finally(() => (isTableLoading.value = false));
};

const removeRecord = (row) => {
  refPaginationTable.value.removeClosure(() => {
    store.removeData(row.id).then((response) => {
      refPaginationTable.value.refetchData("remove");
    });
  });
};

const changeStatus = (record, value) => {
  // 根據要更改的狀態設定對話框內容
  const action = value === "link" ? "連結" : "取消連結";

  // 根據要更改的狀態設定對話框內容
  const explanation =
    value === "link"
      ? "您確定要將此項目設為連結狀態嗎？"
      : "您確定要將此項目設為取消連結狀態嗎？";

  Vue.swal
    .fire({
      title: `${action}確認`,
      text: explanation,
      icon: "warning",
      showCancelButton: true,
      confirmButtonText: "確認",
      cancelButtonText: "取消",
    })
    .then((result) => {
      if (result.isConfirmed) {
        // 使用者確認後執行狀態更改
        refPaginationTable.value.tableLoading = true;

        store
          .changeStatusData(record.id, { status: value })
          .then((response) => {
            refPaginationTable.value.refetchData();

            Vue.swal.fire(`狀態修改成功`, "", "success");
          })
          .catch((error) => {
            // 處理錯誤情況
            Vue.swal.fire(`狀態修改失敗: ${error.message}`, "", "error");
          })
          .finally(() => {
            refPaginationTable.value.tableLoading = false;
          });
      } else {
        // 使用者取消操作，可以選擇不做任何處理
        Vue.swal.fire("操作已取消", "", "info");
      }
    });
};

const clipboardText = (text) => {
  navigator.clipboard
    .writeText(text)
    .then(() => {
      Vue.swal.fire({
        title: "已複製到剪貼簿",
        icon: "success",
        toast: true,
        position: "top",
        showConfirmButton: false,
        timer: 3000,
        timerProgressBar: true,
      });
    })
    .catch((err) => {
      Vue.swal.fire("複製失敗", err, "error");
    });
};

// 生成連結字串
const generateLink = (row) => {
  switch (row.platform) {
    case "LINE":
      return `https://line.me/R/ti/p/${row.meta_data.basic_id}`;
    default:
      return "N/A";
  }
};

// 同步會員資料
const syncMembers = (record) => {
  Vue.swal
    .fire({
      title: "同步會員資料",
      text: "確定要同步此官方帳號的會員資料嗎？此操作可能需要一些時間。",
      icon: "question",
      showCancelButton: true,
      confirmButtonText: "確認",
      cancelButtonText: "取消",
    })
    .then((result) => {
      if (result.isConfirmed) {
        refPaginationTable.value.tableLoading = true;

        store
          .syncMembersData(record.id)
          .then((response) => {
            const { message, data } = response.data;
            const syncMessage = message || "同步完成";

            Vue.swal.fire(`同步完成`, syncMessage, "success");
          })
          .catch((error) => {
            Vue.swal.fire({
              title: "同步失敗",
              text:
                error.response?.data?.message ||
                error.message ||
                "請聯絡管理員",
              icon: "error",
            });
          })
          .finally(() => {
            refPaginationTable.value.tableLoading = false;
          });
      }
    });
};
</script>

<style></style>
