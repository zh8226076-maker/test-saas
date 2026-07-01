<template>
  <b-row>
    <b-col
      cols="12"
      md="4"
    >
      <h5 class="font-weight-bolder">
        模擬檢視
      </h5>

      <div
        :id="`flex-mock-view`"
        style="background: #849ebf; padding-top: 2rem; padding: 1rem;"
      >
        暫時不支援預覽功能
      </div>
    </b-col>

    <b-col
      cols="12"
      md="8"
    >
      <h5 class="font-weight-bolder">
        容器設計

        <!-- 檢視 Json 格式 -->
        <feather-icon
          icon="CodeIcon"
          class="mt-25 cursor-pointer float-right"
          v-b-modal.json-editor
        />

        <!-- 編輯 Json 格式 -->
        <b-modal
          id="json-editor"
          no-fade
          ok-only
          ok-title="確定"
          size="lg"
          @ok="$emit('input', JSON.parse(jsonTextData))"
          @show="() => jsonTextData = JSON.stringify(value, null, 4)"
          @hide="() => jsonTextData = null"
        >
          <b-form-textarea
            v-model="jsonTextData"
            rows="30"
          />
        </b-modal>
      </h5>

      <b-tabs>
        <!-- Render Tabs, supply a unique `key` to each tab -->
        <b-tab
          v-for="(content, index) in value.contents.contents"
          :key="index"
          :title="(index + 1).toString()"
        >
          <bubble-container
            :id="`bubble-${index}`"
            title="頂部容器 (Header)"
            type="header"
            v-model="content.header"
          />

          <bubble-container
            :id="`bubble-${index}`"
            title="中上容器 (Hero)"
            type="hero"
            v-model="content.hero"
          />

          <bubble-container
            :id="`bubble-${index}`"
            title="中下容器 (Body)"
            type="body"
            v-model="content.body"
          />

          <bubble-container
            :id="`bubble-${index}`"
            title="底部容器 (Footer)"
            type="footer"
            v-model="content.footer"
          />

          <div class="float-right">
            <b-button
              size="sm"
              variant="danger"
              class="mr-50"
              @click="value.contents.contents.splice(index, 1)"
            >
              刪除這頁
            </b-button>

            <b-button
              size="sm"
              variant="success"
              @click="value.contents.contents.push(JSON.parse(JSON.stringify(content)))"
            >
              複製這頁
            </b-button>
          </div>
        </b-tab>

        <!-- New Tab Button (Using tabs-end slot) -->
        <template #tabs-end>
          <b-nav-item
            role="presentation"
            @click.prevent="value.contents.contents.push({ type: 'bubble' })"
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

    </b-col>

  </b-row>
</template>

<script setup>
import { ref, watch } from 'vue'
import BubbleContainer from './containers/BubbleContainer.vue'

// ------------------------------------------------
const props = defineProps({
  value: {
    type: Object,
    default: () => ({
      type: 'flex',
      altText: 'Flex Message',
      contents: {
        type: 'carousel',
        contents: [
          {
            type: 'bubble',
          },
        ],
      },
    }),
  },
})

// ------------------------------------------------
const emit = defineEmits({
  input: null,
})

watch(() => props.value, value => {
  emit('input', value)
}, { deep: true })

const jsonTextData = ref(null)

</script>

<style lang="scss">
// 讓輪播有滾輪
.lyInner {
  overflow-x: scroll;
  padding-bottom: 1rem;
}

// 統一 popover 視窗最小寬度
.b-popover {
  min-width: 250px;
}
</style>
