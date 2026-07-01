<template>
  <div>
    <div
      class="d-flex flex-wrap flex-md-nowrap justify-content-between align-items-center"
    >
      <b-tabs v-model="tabIndex" small>
        <b-tab
          v-for="(availableOption, index) in availablePlatforms"
          :key="index"
        >
          <template #title>
            <AppPlatformIcon
              :value="availableOption.value"
              variant="border"
              size="26"
            />
            <span class="ml-50">{{ availableOption.label }}</span>
          </template>
        </b-tab>
      </b-tabs>
    </div>

    <app-collapse type="margin">
      <MenuTable
        :rows="menuOptions.filter((f) => f.parent_id === null)"
        @refetch="loadData"
      >
        <template #collapse-item-header>
          <div class="text-primary">
            <feather-icon icon="HomeIcon" size="16" class="align-text-top" />

            <span class="font-weight-bolder ml-50">預設選單組</span>
          </div>

          <b-button
            v-ripple.400="'rgba(113, 102, 240, 0.15)'"
            variant="outline-primary"
            size="sm"
            @click="
              $event.stopPropagation() ||
                $router.push({
                  name: `${$route.name}-id`,
                  params: { id: 'add' },
                  query: {
                    platform: availablePlatforms.find((f) => f.tab === tabIndex)
                      .value,
                  },
                })
            "
          >
            <feather-icon icon="PlusIcon" class="mr-25" />
            <span class="align-middle">新增選單</span>
          </b-button>
        </template>
      </MenuTable>

      <div
        class="d-flex flex-wrap flex-md-nowrap justify-content-between align-items-center"
      >
        <b-button
          v-ripple.400="'rgba(113, 102, 240, 0.15)'"
          variant="primary"
          size="sm"
          pill
          v-b-modal.modal-1
          class="ml-auto"
        >
          <feather-icon icon="FolderIcon" class="mr-50" />
          <span class="align-middle">建立選單組</span>
        </b-button>

        <b-modal
          id="modal-1"
          title="建立分類組"
          ok-only
          ok-title="確定"
          @hidden="
            inputText = null;
            cardTier = null;
          "
          @ok="onGroupSubmit"
        >
          <b-form-group label="選單名稱" label-for="name">
            <b-form-input
              v-model="inputText"
              id="name"
              placeholder="輸入選單名稱"
            />
          </b-form-group>

          <b-form-group label="等級標籤" label-for="card_tier">
            <b-form-select
              v-model="cardTier"
              id="card_tier"
              placeholder="--選擇等級標籤--"
              :options="cardTierOptions"
            />
          </b-form-group>
        </b-modal>
      </div>

      <MenuTable
        v-for="(group, index) in groupOptions"
        :key="`group-${index}`"
        :rows="menuOptions.filter((f) => f.parent_id === group.id)"
        @refetch="loadData"
      >
        <template #collapse-item-header>
          <div class="text-secondary d-flex align-items-center">
            <feather-icon icon="FolderIcon" size="32" class="align-text-top" />

            <span class="font-weight-bolder ml-50 text-nowrap">{{
              group.name +
              (group.meta_data.card_tier
                ? ` (${group.meta_data.card_tier_label})`
                : "")
            }}</span>

            <b-avatar-group size="30px" class="ml-1 w-100">
              <b-avatar
                v-for="(member, index) in group.members"
                :key="`member-${index}`"
                :badge-variant="`${
                  resolveUserStatusVariant(member.pivot?.status).color
                }`"
                badge
                v-b-tooltip.hover="
                  `${member.name}-${
                    resolveUserStatusVariant(member.pivot?.status).label
                  }: ${member.pivot?.status_message}`
                "
                class="pull-up"
              >
                <span
                  v-if="member.picture_url"
                  class="b-avatar-img"
                  @click="unassignMenu(group, member, $event)"
                >
                  <img :src="member.picture_url" />
                </span>

                <span
                  v-else
                  class="b-avatar pull-up badge-secondary rounded-circle"
                  @click="unassignMenu(group, member, $event)"
                >
                  <b-icon icon="person-fill" />
                </span>
              </b-avatar>
            </b-avatar-group>
          </div>

          <div>
            <b-dropdown
              v-ripple.400="'rgba(113, 102, 240, 0.15)'"
              split
              split-variant="outline-primary"
              variant="outline-primary"
              class="rounded-pill"
              size="sm"
              pill
              @click="
                $event.stopPropagation() ||
                  $router.push({
                    name: `${$route.name}-id`,
                    params: { id: 'add' },
                    query: { platform: group.platform, parent_id: group.id },
                  })
              "
            >
              <template #button-content>
                <feather-icon icon="PlusIcon" class="mr-25" />
                <span class="align-middle">新增選單</span>
              </template>

              <b-dropdown-item @click="assignMenu(group, $event)">
                分配會員
              </b-dropdown-item>

              <b-dropdown-item @click.stop="editRecord(group, $event)">
                修改選單
              </b-dropdown-item>

              <b-dropdown-item @click.stop="removeRecord(group, $event)">
                刪除選單
              </b-dropdown-item>
            </b-dropdown>
          </div>
        </template>
      </MenuTable>
    </app-collapse>

    <!-- 分配會員：可搜尋的會員選單 -->
    <b-modal
      id="modal-assign-member"
      :visible="assignModalVisible"
      title="選擇會員"
      ok-title="確定分配"
      cancel-title="取消"
      :ok-disabled="!selectedMemberForAssign"
      @show="onAssignModalShow"
      @hide="assignModalVisible = false"
      @hidden="onAssignModalHidden"
      @ok="onAssignMemberConfirm"
    >
      <b-form-group label="搜尋並選擇會員" label-for="member-select">
        <v-select
          id="member-select"
          v-model="selectedMemberForAssign"
          :options="memberOptionsForAssign"
          :loading="memberOptionsLoading"
          label="name"
          :reduce="(opt) => opt.id"
          placeholder="輸入關鍵字搜尋會員…"
          filterable
          clearable
        />
      </b-form-group>
    </b-modal>
  </div>
</template>

<script setup>
import Vue, { ref, onMounted, watch } from "vue";
import axios from "@axios";
import vSelect from "vue-select";
import "vue-select/dist/vue-select.css";
import AppSmartTable from "@/components/app-smart-table/AppSmartTable.vue";
import AppCustomSearch from "@/components/app-smart-table/AppCustomSearch.vue";
import AppCollapse from "@core/components/app-collapse/AppCollapse.vue";
import AppCollapseItem from "@core/components/app-collapse/AppCollapseItem.vue";
import AppPlatformIcon from "@/components/app-platform/AppPlatformIcon.vue";
import MenuTable from "./components/MenuTable.vue";
import { useRouter, useRoute } from "vue-router/composables";
import { useMenuStore } from "./useMenuStore";

// 取得路由參數
const router = useRouter();
const route = useRoute();

// Store 方法 (API)
const store = useMenuStore();

// DOM Element (Ref)
const refPaginationTable = ref(null);

// Tab 頁籤
const tabIndex = ref(0);

const groupOptions = ref([]);
const menuOptions = ref([]);

const inputText = ref(null);
const cardTier = ref(null);

// 分配會員 Modal
const assignModalVisible = ref(false);
const assignModalRecord = ref(null);
const memberOptionsForAssign = ref([]);
const memberOptionsLoading = ref(false);
const selectedMemberForAssign = ref(null);

// 等級標籤選項（由 API 取得）
const cardTierOptions = ref([{ value: null, text: "--選擇等級標籤--" }]);

const loadCardTypeOptions = () => {
  axios
    .get("/api/backend/members/options/card-types")
    .then((response) => {
      const list = response.data?.data?.data ?? response.data?.data ?? [];
      const mapped = Array.isArray(list)
        ? list.map((item) => ({
            value: item.tier,
            text: item.name ?? "",
          }))
        : [];
      cardTierOptions.value = [
        { value: null, text: "--選擇等級標籤--" },
        ...mapped,
      ];
    })
    .catch(() => {
      cardTierOptions.value = [{ value: null, text: "--選擇等級標籤--" }];
    });
};

// Column
const availablePlatforms = [{ tab: 0, label: "Line 官方帳號", value: "LINE" }];

// Column
const tableColumns = [
  { label: "選單名稱", field: "name", class: "text-nowrap" },
  { label: "運作渠道", field: "channels", class: "text-nowrap" },
  { label: "運行狀態", field: "status", class: "text-nowrap" },
  { label: "運行期間", field: "period", class: "text-nowrap" },
  {
    label: "操作",
    field: "action",
    class: "text-nowrap text-right",
    width: "0",
  },
];

const loadData = () => {
  store
    .optionData({
      platform: availablePlatforms.find((f) => f.tab === tabIndex.value).value,
    })
    .then((response) => {
      const { data } = response.data;

      menuOptions.value = data;
    });

  store
    .optionData({
      type: "group",
      platform: availablePlatforms.find((f) => f.tab === tabIndex.value).value,
    })
    .then((response) => {
      const { data } = response.data;

      groupOptions.value = data;
    });
};

loadData();
loadCardTypeOptions();

const onGroupSubmit = () => {
  store
    .addData({
      type: "group",
      platform: availablePlatforms.find((f) => f.tab === tabIndex.value).value,
      name: inputText.value,
      card_tier: cardTier.value ?? null,
    })
    .then((response) => loadData());
};

// 開啟分配會員 Modal 並載入選項
const assignMenu = (record, e) => {
  e.stopPropagation();
  assignModalRecord.value = record;
  selectedMemberForAssign.value = null;
  loadMemberOptionsForAssign();
  assignModalVisible.value = true;
};

const loadMemberOptionsForAssign = () => {
  const platform = availablePlatforms.find(
    (f) => f.tab === tabIndex.value
  )?.value;
  if (!platform) return;
  memberOptionsLoading.value = true;
  axios
    .post("/api/backend/members/options", { platform })
    .then((response) => {
      const { data } = response.data ?? {};
      memberOptionsForAssign.value = Array.isArray(data) ? data : [];
    })
    .catch(() => {
      memberOptionsForAssign.value = [];
    })
    .finally(() => {
      memberOptionsLoading.value = false;
    });
};

const onAssignModalShow = () => {
  loadMemberOptionsForAssign();
};

const onAssignModalHidden = () => {
  assignModalRecord.value = null;
  memberOptionsForAssign.value = [];
  selectedMemberForAssign.value = null;
};

const onAssignMemberConfirm = () => {
  const record = assignModalRecord.value;
  const memberId = selectedMemberForAssign.value;
  if (!record || !memberId) return;
  store.assignData(record.id, { member_id: memberId }).then(() => {
    loadData();
    assignModalVisible.value = false;
    Vue.swal
      .mixin({
        timer: 1500,
        timerProgressBar: true,
        showConfirmButton: false,
      })
      .fire("分配會員", "分配會員成功", "success");
  });
};

//
const unassignMenu = (record, member, e) => {
  e.stopPropagation();

  Vue.swal
    .fire({
      title: "取消分配",
      text: "確定要取消分配此會員嗎？",
      icon: "warning",
      showCancelButton: true,
      confirmButtonText: "確定",
      cancelButtonText: "取消",
      confirmButtonColor: "#d33",
      cancelButtonColor: "#3085d6",
    })
    .then((result) => {
      if (result.isConfirmed) {
        store
          .unassignData(record.id, {
            member_id: member.id,
          })
          .then((response) => loadData());
      }
    });
};

const editRecord = (row) => {
  Vue.swal
    .fire({
      title: "修改選單",
      text: "輸入選單名稱",
      input: "text",
      inputPlaceholder: "輸入選單名稱",
      showCancelButton: true,
    })
    .then((result) => {
      if (result.isConfirmed) {
        store
          .updateData(row.id, { ...row, name: result.value })
          .then((response) => loadData());
      }
    });
};

const removeRecord = (row) => {
  Vue.swal
    .fire({
      title: "確認操作",
      text: "您確定要執行此操作嗎？",
      icon: "warning",
      showCancelButton: true,
      confirmButtonText: "確定",
      cancelButtonText: "取消",
    })
    .then((result) => {
      if (result.isConfirmed) {
        store.removeData(row.id).then((response) => loadData());
      }
    });
};

// Use Func
const resolveUserStatusVariant = (status) => {
  //   if (status === 0) return { label: '草稿', color: 'warning' }
  if (status === "schedule") return { label: "排程", color: "warning" };
  if (status === "running") return { label: "運行中", color: "success" };
  if (status === "closed") return { label: "已結束", color: "info" };
  if (status === "draft") return { label: "草稿", color: "secondary" };
  if (status === "pause") return { label: "暫停", color: "danger" };
  return { label: status, color: "primary" };
};
</script>

<style lang="scss" scoped>
::v-deep .b-avatar-group .b-avatar-group-inner {
  flex-wrap: nowrap;
}
</style>
