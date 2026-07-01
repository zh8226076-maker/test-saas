<template>
  <b-popover :target="target" triggers="focus" no-fade>
    <template #title>
      編輯
      <feather-icon
        v-if="$listeners['copy-handler']"
        icon="CopyIcon"
        class="cursor-pointer mb-25"
        @click="$emit('copy-handler')"
      />
      <feather-icon
        v-if="$listeners['delete-handler']"
        icon="Trash2Icon"
        class="float-right cursor-pointer mb-25"
        @click="$emit('delete-handler')"
      />
    </template>

    <!-- 動作 -->
    <b-form-group
      label="互動區塊"
      label-for="action"
      :class="value ? '' : 'mb-4'"
    >
      <template #label>
        <div class="d-flex align-items-center">
          <span>互動區塊</span>

          <div v-b-tooltip.hover :title="`僅適用於下列平台`" class="ml-25">
            <AppPlatformIcon
              v-for="(platform, index) in selectedOption?.availablePlatforms"
              :key="index"
              :value="platform"
              size="16px"
            />
          </div>
        </div>
      </template>

      <b-form-select
        id="action"
        v-model="value.type"
        :disabled="disabled"
        :options="actionTypeOption"
        size="sm"
      />
    </b-form-group>

    <b-form-group label="互動標籤" label-for="label">
      <b-form-input
        id="label"
        v-model="value.label"
        :disabled="disabled"
        size="sm"
      />
    </b-form-group>

    <component
      :is="selectedOption?.component"
      v-model="value"
      :disabled="disabled"
      :menu-type="menuType"
      :parent-id="parentId"
    />
  </b-popover>
</template>

<script setup>
import { computed } from "vue";
import AppPlatformIcon from "@/components/app-platform/AppPlatformIcon.vue";
import ActionFormText from "./forms/ActionFormText.vue";
import ActionFormUri from "./forms/ActionFormUri.vue";
import ActionFormMenu from "./forms/ActionFormMenu.vue";
import ActionFormCustomPage from "./forms/ActionFormCustomPage.vue";

const props = defineProps({
  disabled: Boolean,
  menuType: {
    type: String,
    default: null,
  },
  parentId: {
    type: String,
    default: null,
  },
  value: {
    type: Object,
    default: () => ({
      type: null,
    }),
  },
  target: String,
  onlyType: String,
  type: String,
});

const emit = defineEmits({
  input: null,
});

const actionTypeOption = computed(() => {
  const options = [
    {
      component: ActionFormText,
      availablePlatforms: ["LINE", "TELEGRAM"],
      text: "發送訊息",
      value: "message",
    },
    {
      component: ActionFormUri,
      availablePlatforms: ["LINE", "TELEGRAM"],
      text: "開啟網頁",
      value: "uri",
    },
  ];

  // 圖文選單
  if (props.type === "richmenu") {
    options.unshift({ text: "不動作", value: null });

    options.push({
      component: ActionFormMenu,
      availablePlatforms: ["LINE"],
      text: "切換選單",
      value: "switch_menu",
    });

    options.push({
      label: "已整合的服務",
      options: [
        {
          availablePlatforms: ["LINE"],
          text: "申請入會",
          value: "apply_membership",
        },
        {
          availablePlatforms: ["LINE"],
          text: "申請進度查詢",
          value: "apply_progress",
        },
        {
          availablePlatforms: ["LINE"],
          text: "訂位專區",
          value: "booking_area",
        },
        {
          component: ActionFormCustomPage,
          availablePlatforms: ["LINE"],
          text: "自訂頁面",
          value: "custom_page",
        },
      ],
    });
  }

  // 只顯示特定類型
  if (props.onlyType) return options.filter((f) => f.value === props.onlyType);

  return options;
});

const selectedOption = computed(() => {
  if (!props.value?.type) return null;

  // 先搜尋主選項
  const mainOption = actionTypeOption.value.find(
    (f) => f.value === props.value.type
  );
  if (mainOption) return mainOption;

  // 再搜尋巢狀選項（只處理一層）
  for (const option of actionTypeOption.value) {
    if (option.options && Array.isArray(option.options)) {
      const nestedOption = option.options.find(
        (f) => f.value === props.value.type
      );
      if (nestedOption) return nestedOption;
    }
  }

  return null;
});
</script>
