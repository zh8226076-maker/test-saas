<template>
  <div
    :style="{ borderColor: state === false ? '#ea5455' : '#cfd4da' }"
    style="border: 1px solid rgb(194, 198, 204); border-radius: 4px;"
    class="p-1 mt-3"
  >
    <div class="d-flex justify-content-between">
      <h4 class="font-weight-bolder">
        樣板內容設計
      </h4>

      <!-- <b-dropdown
        variant="link"
        no-caret
        toggle-class="p-0"
        right
      >
        <template #button-content>
          <feather-icon
            icon="SettingsIcon"
            size="22"
            class="text-muted cursor-pointer"
          />
        </template>

        <b-dropdown-item v-b-modal.template-save-modal>
          儲存為模板
        </b-dropdown-item>

        <b-dropdown-item v-b-modal.template-choose-modal>
          切換模板
        </b-dropdown-item>

      </b-dropdown> -->

      <!-- <line-message-module-index-template-save
        :templates-data="templatesData"
        :samples="showData.samples"
        @refresh-data="fetchAllTemplate"
      />

      <line-message-module-index-template-choose
        :templates-data="templatesData"
        @import-data="samples => showData.samples = samples"
        @refresh-render="$emit('refresh-render')"
      /> -->
    </div>

    <small>單次最多只能設定五則訊息</small>

    <draggable
      v-bind="{ animation: 200 }"
      v-model="valueLocal"
      handle=".handle"
      class="dragArea list-group"
    >
      <div
        v-for="(element, index) in value"
        :key="`element-sample-` + index"
        class="p-0 mt-2"
      >
        <b-card
          no-body
          border-variant="secondary"
          class="card-payment"
          style="border-color: #cfd4da !important;"
        >
          <b-card-header class="p-50 border-bottom">
            <!-- 移動 -->
            <div class="d-flex align-items-center justify-content-center">
              <feather-icon
                icon="MoveIcon"
                size="20"
                class="cursor-move handle mr-25"
              />
              <span class="h6 font-weight-bolder m-0 ">
                {{ sampleOptions.find(f => f.type === element.type).text }}
              </span>
              <div
                v-b-tooltip.hover
                :title="`僅適用於下列平台`"
                class="ml-25"
              >
                <AppPlatformIcon
                  v-for="(platform, index) in sampleOptions.find(f => f.type === element.type).availablePlatforms"
                  :key="index"
                  :value="platform"
                  size="16px"
                />
              </div>
            </div>

            <!-- 刪除 -->
            <feather-icon
              icon="XIcon"
              size="24"
              class="cursor-pointer handle"
              @click="value.splice(index, 1)"
            />
          </b-card-header>

          <b-card-body class="p-1">
            <component
              :is="sampleOptions.find(f => f.type === element.type)?.component"
              :id="`${element.type}-${index}`"
              v-model="element.value"
            />
          </b-card-body>
        </b-card>
      </div>
    </draggable>

    <!-- 樣板新增 -->
    <div class="mt-2 border-top">
      <p class="m-50 font-weight-bolder">
        新增訊息模組 ( {{ value.length || 0 }}/5 模板)
      </p>

      <div class="d-flex flex-wrap">
        <template v-for="(item, index) in sampleOptions">
          <b-card
            v-if="$can(prefixAcl + item.action)"
            :key="index"
            class="icon-card cursor-pointer text-center mb-2 mx-50 bg-light-primary position-relative"
            @click="newMessageModule(item)"
          >
            <div class="icon-wrapper">
              <feather-icon
                :icon="item.icon"
                size="24"
              />
            </div>

            <span>{{ item.text }}</span>

            <b-avatar-group
              v-b-tooltip.hover
              :title="`${item.text}僅適用於下列平台`"
              size="10px"
              class="position-absolute bottom-0 w-100"
            >
              <AppPlatformIcon
                v-for="(platform, index) in item.availablePlatforms"
                :key="index"
                :value="platform"
              />
            </b-avatar-group>
          </b-card>
        </template>
      </div>
    </div>
    <div
      v-if="state === false"
      class="d-block invalid-feedback"
    >
      {{ invalidFeedback }}
    </div>
  </div>
</template>

<script setup>
import { computed, onMounted, ref, watch } from 'vue'
import AppPlatformIcon from '@/components/app-platform/AppPlatformIcon.vue'
import TextMessageModule from './modules/text/TextMessageModule.vue'
import ImageMessageModule from './modules/image/ImageMessageModule.vue'
import VideoMessageModule from './modules/video/VideoMessageModule.vue'
import ImageMapMessageModule from './modules/image-map/ImageMapMessageModule.vue'
import CarouselMessageModule from './modules/carousel/CarouselMessageModule.vue'
import FlexMessageModule from './modules/flex/FlexMessageModule.vue'
import draggable from 'vuedraggable'

const props = defineProps({
  value: {
    type: Array,
    default: () => ([]),
  },
  prefixAcl: {
    type: String,
    default: () => '',
  },
  invalidFeedback: {
    type: String,
    default: () => null,
  },
  state: {
    type: Boolean,
    default: () => null,
  },
})

const emit = defineEmits({
  input: null,
})

const valueLocal = computed({
  get: () => props.value,
  set: val => emit('input', val.map((item, index) => ({ ...item, sort_order: index }))),
})

const sampleOptions = ref([
  {
    action: 'text',
    component: TextMessageModule,
    availablePlatforms: ['LINE', 'TELEGRAM'],
    icon: 'FileTextIcon',
    text: '文字訊息',
    type: 'text',
  },
  {
    action: 'image',
    component: ImageMessageModule,
    availablePlatforms: ['LINE', 'TELEGRAM'],
    icon: 'ImageIcon',
    text: '圖像訊息',
    type: 'image',
  },
  {
    action: 'video',
    component: VideoMessageModule,
    availablePlatforms: ['LINE', 'TELEGRAM'],
    icon: 'FilmIcon',
    text: '影片訊息',
    type: 'video',
  },
  {
    action: 'imagemap',
    component: ImageMapMessageModule,
    availablePlatforms: ['LINE'],
    icon: 'LayoutIcon',
    text: '影像地圖',
    type: 'imagemap',
    defaultValue: {
      baseUrl: null,
      actions: [],
    },
  },
  {
    action: 'carouse',
    component: CarouselMessageModule,
    availablePlatforms: ['LINE'],
    icon: 'ColumnsIcon',
    text: '橫向卷軸',
    type: 'carouse',
    defaultValue: [],
  },
  {
    action: 'module',
    component: FlexMessageModule,
    availablePlatforms: ['LINE'],
    icon: 'PackageIcon',
    text: '模組訊息',
    type: 'module',
    defaultValue: {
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
    },
  },
])

const newMessageModule = item => {
  if (valueLocal.value.length < 5) {
    const { defaultValue } = JSON.parse(JSON.stringify(item))

    valueLocal.value.push({ type: item.type, parameter_value: defaultValue, sort_order: valueLocal.value.length })

    emit('input', valueLocal.value)
  }
}
</script>

<style>
</style>
