<template>
  <AppSidebar
    v-model="isHandlerSidebar"
    :record="record"
    class="text-center"
    @hidden="onReset"
    @input="(val) => $emit('input', val)"
  >
    <template #form="{ recordLocal }">
      <b-avatar size="74" :src="recordLocal.picture_url" class="mb-1" />

      <div>{{ recordLocal.display_name || recordLocal.name }}</div>

      <hr />

      <b-form-group
        label="最近互動"
        label-align="right"
        label-cols="3"
        label-size="sm"
        label-class="text-secondary pr-1 align-self-center"
        content-cols="9"
        class="m-50"
      >
        <b-form-input
          size="sm"
          plaintext
          :value="
            $d(new Date(recordLocal.updated_at), { format: 'YYYY-MM-DD HH:mm' })
          "
        />
      </b-form-group>

      <b-form-group
        label="綁定帳號"
        label-align="right"
        label-cols="3"
        label-size="sm"
        label-class="text-secondary pr-1 align-self-center"
        content-cols="9"
        class="m-50"
      >
        <b-form-input
          size="sm"
          plaintext
          :value="recordLocal.meta_data?.crm_user_id"
        />
      </b-form-group>

      <b-form-group
        label="渠道名稱"
        label-align="right"
        label-cols="3"
        label-size="sm"
        label-class="text-secondary pr-1 align-self-center"
        content-cols="9"
        class="m-50"
      >
        <div class="d-flex align-items-center">
          <AppPlatformIcon
            :value="recordLocal.channel?.platform"
            size="14"
            class="mr-25"
          />
          <b-form-input
            size="sm"
            plaintext
            :value="recordLocal.channel?.name"
          />
        </div>
      </b-form-group>

      <b-form-group
        label="使用者ID"
        label-align="right"
        label-cols="3"
        label-size="sm"
        label-class="text-secondary pr-1 align-self-center"
        content-cols="9"
        class="m-50"
      >
        <b-form-input
          size="sm"
          plaintext
          :value="recordLocal.platform_user_id"
        />
      </b-form-group>

      <b-form-group
        label="圖文選單ID"
        label-align="right"
        label-cols="3"
        label-size="sm"
        label-class="text-secondary pr-1 align-self-center"
        content-cols="9"
        class="m-50"
      >
        <b-input-group>
          <template #append>
            <div
              v-if="recordLocal.meta_data?.page_run_menu_id"
              class="align-content-center"
              @click="removeMetaData(recordLocal.id, 'page_run_menu_id')"
            >
              <feather-icon
                icon="Trash2Icon"
                variant="danger"
                class="cursor-pointer text-danger"
              />
            </div>
          </template>

          <b-form-input
            size="sm"
            plaintext
            :value="recordLocal.meta_data?.page_run_menu_id"
          />
        </b-input-group>
      </b-form-group>

      <b-form-group
        label="會員等級"
        label-align="right"
        label-cols="3"
        label-size="sm"
        label-class="text-secondary pr-1 align-self-center"
        content-cols="9"
        class="m-50"
      >
        <b-form-select
          size="sm"
          :value="recordLocal.meta_data?.card_tier"
          :options="cardTypeOptions"
          @input="(val) => onCardTierChange(recordLocal.platform_user_id, val)"
        />
      </b-form-group>

      <b-form-group
        label="專屬專員"
        label-align="right"
        label-cols="3"
        label-size="sm"
        label-class="text-secondary pr-1 align-self-center"
        content-cols="9"
        class="m-50"
      >
        <b-form-input
          size="sm"
          plaintext
          :value="recordLocal.attribution_user?.name"
        />
      </b-form-group>

      <b-form-group
        label="人員帳號"
        label-align="right"
        label-cols="3"
        label-size="sm"
        label-class="text-secondary pr-1 align-self-center"
        content-cols="9"
        class="m-50"
      >
        <b-form-input
          size="sm"
          plaintext
          :value="recordLocal.team_user?.name"
        />
      </b-form-group>

      <b-form-group
        label="電商帳號"
        label-align="right"
        label-cols="3"
        label-size="sm"
        label-class="text-secondary pr-1 align-self-center"
        content-cols="9"
        class="m-50"
      >
        <b-input-group>
          <template #append>
            <div
              v-if="recordLocal.meta_data?.ecommerce_account"
              class="align-content-center"
              @click="removeMetaData(recordLocal.id, 'ecommerce_account')"
            >
              <feather-icon
                icon="Trash2Icon"
                variant="danger"
                class="cursor-pointer text-danger"
              />
            </div>
          </template>

          <b-form-input
            size="sm"
            plaintext
            :value="recordLocal.meta_data?.ecommerce_account"
          />
        </b-input-group>
      </b-form-group>

      <b-form-group
        label="手機號碼"
        label-align="right"
        label-cols="3"
        label-size="sm"
        label-class="text-secondary pr-1 align-self-center"
        content-cols="9"
        class="m-50"
      >
        <b-input-group>
          <b-form-input
            v-if="editingPhone"
            v-model="phoneNumber"
            size="sm"
            type="tel"
            placeholder="請輸入手機號碼"
            @keyup.enter="
              saveMetaData(recordLocal.id, 'phone_number', phoneNumber)
            "
          />
          <b-form-input
            v-else
            size="sm"
            plaintext
            :value="recordLocal.meta_data?.phone_number || '未設定'"
            @click="startEditingPhone"
            class="cursor-pointer"
          />
          <template #append>
            <div v-if="editingPhone" class="d-flex align-items-center">
              <feather-icon
                icon="CheckIcon"
                variant="success"
                class="cursor-pointer text-success mr-1"
                @click="
                  saveMetaData(recordLocal.id, 'phone_number', phoneNumber)
                "
              />
              <feather-icon
                icon="XIcon"
                variant="secondary"
                class="cursor-pointer text-secondary"
                @click="cancelEditingPhone"
              />
            </div>
            <div
              v-else-if="recordLocal.meta_data?.phone_number"
              class="align-content-center"
            >
              <feather-icon
                icon="EditIcon"
                variant="primary"
                class="cursor-pointer text-primary mr-1"
                @click="startEditingPhone"
              />
              <feather-icon
                icon="Trash2Icon"
                variant="danger"
                class="cursor-pointer text-danger"
                @click="removeMetaData(recordLocal.id, 'phone_number')"
              />
            </div>
            <div v-else class="align-content-center">
              <feather-icon
                icon="PlusIcon"
                variant="primary"
                class="cursor-pointer text-primary"
                @click="startEditingPhone"
              />
            </div>
          </template>
        </b-input-group>
      </b-form-group>

      <b-form-group
        label="電子郵件"
        label-align="right"
        label-cols="3"
        label-size="sm"
        label-class="text-secondary pr-1 align-self-center"
        content-cols="9"
        class="m-50"
      >
        <b-input-group>
          <b-form-input
            v-if="editingEmail"
            v-model="emailAddress"
            size="sm"
            type="email"
            placeholder="請輸入電子郵件"
            @keyup.enter="saveMetaData(recordLocal.id, 'email', emailAddress)"
          />
          <b-form-input
            v-else
            size="sm"
            plaintext
            :value="recordLocal.meta_data?.email || '未設定'"
            @click="startEditingEmail"
            class="cursor-pointer"
          />
          <template #append>
            <div v-if="editingEmail" class="d-flex align-items-center">
              <feather-icon
                icon="CheckIcon"
                variant="success"
                class="cursor-pointer text-success mr-1"
                @click="saveMetaData(recordLocal.id, 'email', emailAddress)"
              />
              <feather-icon
                icon="XIcon"
                variant="secondary"
                class="cursor-pointer text-secondary"
                @click="cancelEditingEmail"
              />
            </div>
            <div
              v-else-if="recordLocal.meta_data?.email"
              class="align-content-center"
            >
              <feather-icon
                icon="EditIcon"
                variant="primary"
                class="cursor-pointer text-primary mr-1"
                @click="startEditingEmail"
              />
              <feather-icon
                icon="Trash2Icon"
                variant="danger"
                class="cursor-pointer text-danger"
                @click="removeMetaData(recordLocal.id, 'email')"
              />
            </div>
            <div v-else class="align-content-center">
              <feather-icon
                icon="PlusIcon"
                variant="primary"
                class="cursor-pointer text-primary"
                @click="startEditingEmail"
              />
            </div>
          </template>
        </b-input-group>
      </b-form-group>

      <hr />

      <b-form-group
        label="標籤"
        label-for="tags-validation"
        class="px-sm-3 px-1 text-left"
      >
        <b-form-tags
          v-model="recordLocal.tags"
          no-outer-focus
          plaintext
          class="py-0 form-control-plaintext"
        >
          <template
            #default="{ tags, inputAttrs, inputHandlers, addTag, removeTag }"
          >
            <b-input-group
              aria-controls="my-custom-tags-list"
              size="sm"
              class="mb-50"
            >
              <input
                v-model="tagName"
                v-bind="inputAttrs"
                v-on="inputHandlers"
                placeholder="請輸入標籤名稱後按 Enter 鍵"
                class="form-control"
                @keyup.enter="onAddTag(addTag)"
              />

              <template #append>
                <b-input-group-text @click="onAddTag(addTag)">
                  <feather-icon
                    icon="PlusIcon"
                    variant="primary"
                    class="cursor-pointer text-primary"
                  />
                </b-input-group-text>
              </template>
            </b-input-group>

            <li v-for="tag in tags" :key="tag" class="list-inline-item">
              <b-form-tag
                :title="tag"
                variant="primary"
                class="m-0 mb-50"
                @remove="onRemoveTag(tag, removeTag)"
              >
                {{ tag }}
              </b-form-tag>
            </li>
          </template>
        </b-form-tags>
      </b-form-group>

      <b-form-group
        v-if="recordLocal.recent_orders?.length > 0"
        label="最近的訂單"
        label-for="tags-validations"
        class="px-sm-3 px-1 text-left"
      >
        <b-card
          v-for="(order, orderIndex) in recordLocal.recent_orders"
          :key="`order-${orderIndex}`"
          border-variant="secondary"
          bg-variant="transparent"
          header-class="pb-50"
          class="shadow-none"
        >
          <template #header>
            <b-badge variant="light-secondary">{{ order.status }}</b-badge>
          </template>

          <template #default>
            <div>
              <small class="text-muted mr-25">訂單編號:</small>
              <span>{{ order.order_number }}</span>
            </div>
            <div>
              <small class="text-muted mr-25">訂單總額:</small>
              <span>{{ order.total }}</span>
            </div>
            <div>
              <small class="text-muted mr-25">訂單日期:</small>
              <span>{{
                $d(new Date(order.created_at), { format: "YYYY-MM-DD" })
              }}</span>
            </div>
            <div
              v-for="(item, itemIndex) in order.items"
              :key="`order-item-${itemIndex}`"
              class="d-flex justify-content-between align-items-center mt-50"
            >
              <b-media no-body>
                <b-media-aside class="mr-75">
                  <b-avatar
                    rounded
                    size="42"
                    :src="
                      item.product?.images?.[0] || 'https://fakeimg.pl/80x80/'
                    "
                  />
                </b-media-aside>
                <b-media-body class="my-auto">
                  <h6 class="mb-0">{{ item.product?.name }}</h6>
                  <small class="text-muted">x{{ item.quantity }}</small>
                </b-media-body>
              </b-media>
            </div>
          </template>
        </b-card>
      </b-form-group>
    </template>
  </AppSidebar>
</template>

<script setup>
import Vue, { ref, onMounted } from "vue";
import axios from "@axios";
import AppSidebar from "@/components/app-view/AppSidebar.vue";
import AppPage from "@/components/app-view/AppPage.vue";
import AppPlatformIcon from "@/components/app-platform/AppPlatformIcon.vue";
import { useRouter, useRoute } from "vue-router/composables";
import { useMemberStore } from "../useMemberStore";

const emit = defineEmits({
  refresh: null,
  input: null,
});

// 取得路由參數
const router = useRouter();
const route = useRoute();

// Store 方法 (API)
const store = useMemberStore();

// 資料定義
const isHandlerSidebar = ref(false);
const showLoading = ref(false);
const tagName = ref(null);
const record = ref(null);
const editingPhone = ref(false);
const editingEmail = ref(false);
const phoneNumber = ref("");
const emailAddress = ref("");

// 會員等級選項（card-types API）
const cardTypeOptions = ref([{ value: null, text: "—請選擇—" }]);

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
      cardTypeOptions.value = [{ value: null, text: "—請選擇—" }, ...mapped];
    })
    .catch(() => {
      cardTypeOptions.value = [{ value: null, text: "—請選擇—" }];
    });
};

const onCardTierChange = (platformUserId, value) => {
  Vue.prototype.$http
    .put(`/api/backend/members/${platformUserId}/update-card-tier`, {
      channel_id: record.value.channel_id,
      card_tier: value,
    })
    .then((response) => {
      handleClick(record.value);
      emit("refresh");
    })
    .catch((error) => {
      Vue.swal({
        icon: "error",
        title: "儲存失敗",
        text: error.response?.data?.message || "請聯絡管理員",
      });
    });
};

onMounted(() => {
  loadCardTypeOptions();
});

// 編輯觸發點擊
const handleClick = (ctx) => {
  isHandlerSidebar.value = true;

  showLoading.value = true;

  // 重置編輯狀態
  editingPhone.value = false;
  editingEmail.value = false;
  phoneNumber.value = "";
  emailAddress.value = "";

  store
    .fetchOne(ctx.id)
    .then((response) => {
      const { data } = response.data;

      record.value = response.data;
    })
    .finally(() => (showLoading.value = false));
};

// 重置
const onReset = () => {
  tagName.value = null;
  record.value = null;
  editingPhone.value = false;
  editingEmail.value = false;
  phoneNumber.value = "";
  emailAddress.value = "";
};

// 新增標籤
const onAddTag = (addTag) => {
  addTag();

  if (!tagName.value) return;

  const name = tagName.value.trim();

  tagName.value = "";

  Vue.prototype.$http
    .post("/api/backend/tags/attach", {
      member_id: record.value.id,
      name,
    })
    .then((response) => {
      handleClick(record.value);

      emit("refresh");
    });
};

// 移除標籤
const onRemoveTag = (name, removeTag) => {
  removeTag(name);

  Vue.prototype.$http
    .post("/api/backend/tags/detach", {
      member_id: record.value.id,
      name: name,
    })
    .then((response) => {
      handleClick(record.value);

      emit("refresh");
    });
};

const removeMetaData = (id, key) => {
  Vue.swal({
    icon: "warning",
    title: "刪除資料",
    text: "確定要刪除資料嗎？",
    showCancelButton: true,
    confirmButtonText: "刪除",
    cancelButtonText: "取消",
    reverseButtons: true,
    customClass: {
      confirmButton: "btn btn-danger",
      cancelButton: "btn btn-flat-secondary",
    },
  }).then((result) => {
    if (result.isConfirmed) {
      Vue.prototype.$http
        .delete(`/api/backend/members/${id}/metas/${key}`)
        .then((response) => {
          handleClick(record.value);

          emit("refresh");
        });
    }
  });
};

// 保存 meta 資料
const saveMetaData = (id, key, value) => {
  Vue.prototype.$http
    .put(`/api/backend/members/${id}/metas/${key}`, {
      value: value.trim(),
    })
    .then((response) => {
      editingPhone.value = false;
      editingEmail.value = false;
      phoneNumber.value = "";
      emailAddress.value = "";
      handleClick(record.value);
      emit("refresh");
    })
    .catch((error) => {
      Vue.swal({
        icon: "error",
        title: "儲存失敗",
        text: error.response?.data?.message || "請聯絡管理員",
      });
    });
};

// 開始編輯手機號碼
const startEditingPhone = () => {
  editingPhone.value = true;
  phoneNumber.value =
    record.value?.meta_data?.phone_number || record.value?.phone_number || "";
};

// 取消編輯手機號碼
const cancelEditingPhone = () => {
  editingPhone.value = false;
  phoneNumber.value = "";
};

// 開始編輯電子郵件
const startEditingEmail = () => {
  editingEmail.value = true;
  emailAddress.value =
    record.value?.meta_data?.email || record.value?.email || "";
};

// 取消編輯電子郵件
const cancelEditingEmail = () => {
  editingEmail.value = false;
  emailAddress.value = "";
};

// 讓外部可以取得屬性, 預設不會暴露
defineExpose({
  handleClick,
});
</script>
