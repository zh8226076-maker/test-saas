<template>
  <b-tabs class="col-8">
    <!-- Render Tabs, supply a unique `key` to each tab -->
    <b-tab
      v-for="(content, contentIndex) in value"
      :key="contentIndex"
      :title="(contentIndex + 1).toString()"
    >
      <b-card>
        <div>
          <b-overlay
            :show="showLoading"
            rounded="sm"
            variant="light"
            blur="1px"
            class="mb-1"
          >
            <b-button
              :id="`image-popover-target-${contentIndex}`"
              variant="outline-primary"
              block
            >
              請按此處編輯圖片
            </b-button>

            <AppImagePopover
              :target="`image-popover-target-${contentIndex}`"
              v-model="content.image_url"
            />
          </b-overlay>
        </div>

        <!-- 輸入標題 -->
        <b-form-group
          label="輸入標題"
          :label-for="`carouse-${contentIndex}-title`"
        >
          <b-form-input
            :id="`carouse-${contentIndex}-title`"
            v-model="content.title"
            placeholder="輸入標題"
          />
        </b-form-group>

        <!-- 輸入描述 -->
        <b-form-group
          label="輸入描述"
          :label-for="`carouse-${contentIndex}-text`"
        >
          <b-form-input
            :id="`carouse-${contentIndex}-text`"
            v-model="content.text"
            placeholder="輸入描述"
          />
        </b-form-group>

        <div
          v-for="(action, actionIndex) in content.actions"
          :key="`${contentIndex}-${actionIndex}`"
        >
          <!-- 編輯 -->
          <b-badge
            :id="`action-popover-target-${contentIndex}-${actionIndex}`"
            href="#"
            variant="success"
            block
            :style="{ zIndex: 1 }"
            class="mb-50"
          >
            <span>動作 {{ actionIndex + 1 }}</span>
          </b-badge>

          <AppActionPopover
            :target="`action-popover-target-${contentIndex}-${actionIndex}`"
            v-model="content.actions[actionIndex]"
            @delete-handler="() => content.actions.splice(actionIndex, 1)"
          />
        </div>

        <b-button
          size="sm"
          variant="success"
          block
          class="mt-50"
          @click="addButtonAction(content.actions)"
        >
          新增按鈕
        </b-button>
      </b-card>

      <div class="float-right">
        <b-button
          size="sm"
          variant="danger"
          class="mr-50"
          @click="value.splice(contentIndex, 1)"
        >
          刪除這頁
        </b-button>

        <b-button
          size="sm"
          variant="success"
          @click="value.push(JSON.parse(JSON.stringify(content)))"
        >
          複製這頁
        </b-button>
      </div>
    </b-tab>

    <!-- New Tab Button (Using tabs-end slot) -->
    <template #tabs-end>
      <b-nav-item
        role="presentation"
        @click.prevent="addItem"
      >
        <b>+</b>
      </b-nav-item>
    </template>

    <!-- Render this if no tabs -->
    <template #empty>
      <div class="text-center text-muted">
        當前沒有圖卡<br>
        點擊 <b>+</b> 新增頁面.
      </div>
    </template>
  </b-tabs>
</template>

<script setup>
import { ref } from 'vue'

import AppImagePopover from '@/pages/tenancy/components/AppImagePopover.vue'
import AppActionPopover from '@/pages/tenancy/components/AppActionPopover.vue'

const props = defineProps({
  value: {
    type: Array,
    default: () => [],
  },
})

const emit = defineEmits({
  input: null,
})

const showLoading = ref(false)

const addItem = item => {
  props.value.push({
    size: 'full',
    aspectRatio: '20:13',
    aspectMode: 'cover',
    title: '輸入標題',
    text: '輸入文字說明',
    actions: [],
  })

  emit('input', props.value)
}

const addButtonAction = item => {
  if (item.length > 5) return

  item.push({
    type: 'message',
  })
}
</script>
