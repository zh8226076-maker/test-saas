<template>
  <div>
    <div
      :style="`aspect-ratio: calc(${aspectRatio}) / 1;`"
      class="position-relative border border-primary"
    >
      <b-img
        :src="image"
        style="user-select: none;"
        class="w-100"
      />

      <div
        v-for="(block, blockIndex) in value"
        :key="`block-${blockIndex}`"
        :style="`top: ${block.bounds.y/originHeight*100}%; left: ${block.bounds.x/originWidth*100}%; width: ${block.bounds.width/originWidth*100}%; height: ${block.bounds.height/originHeight*100}%;`"
        style="background-color: #2f2f2f80 !important;"
        class="position-absolute block"
      >
        <b-badge
          :id="`action-popover-target-${blockIndex}`"
          href="#"
          variant="success"
          :style="{ zIndex: 1 }"
        >
          <span>{{ blockIndex + 1 }}</span>
        </b-badge>

        <AppActionPopover
          type="richmenu"
          v-model="block.action"
          :disabled="disabled"
          :menu-type="menuType"
          :parent-id="parentId"
          :target="`action-popover-target-${blockIndex}`"
        />
      </div>
    </div>

    <div class="d-flex align-items-center justify-content-between mt-1">
      <b-button
        variant="danger"
        :disabled="image === null || disabled"
        @click="isHandlerModalActive = true"
      >
        編輯版面
      </b-button>

      <AppFileBase64
        upload-url="/api/backend/upload"
        :upload-path="value.id ? `richmenu/${value.id}` : `richmenu`"
        accept="image/*"
        :width="originWidth === 2500 && 1200"
        :height="originHeight === 1686 && 810 || originHeight === 843 && 405"
        :value="image"
        @input="val => $emit('update:image', val)"
      >
        <template #action="{ upload }">
          <b-button
            :disabled="disabled"
            variant="primary"
            @click="upload"
          >
            上傳底圖
          </b-button>
        </template>
      </AppFileBase64>
    </div>

    <b-modal
      v-model="isHandlerModalActive"
      ok-only
      no-close-on-backdrop
      no-enforce-focus
      no-stacking
      @ok="emit('input', valueLocal)"
    >
      <b-button
        :disabled="disabled"
        variant="danger"
        class="mb-1"
        @click="valueLocal.push({ bounds: { x: 0, y: 0, width: 400, height: 400 }, action: { type: null } })"
      >
        新增區域
      </b-button>

      <div
        style="aspect-ratios: 1 / 1; background-color: rgb(217 218 225);"
        class="d-flex align-items-center justify-content-center w-100 bg-secondary bg-lighten-5"
      >
        <div
          :style="`width: ${width}px; height: ${height}px; margin: 0 auto;`"
          class="position-relative"
        >
          <VueDragResize
            v-for="(itemLocal, index) in valueLocal"
            :key="`resize-blocks-${index}`"
            :parentLimitation="true"
            :parentW="(width)"
            :parentH="(height)"
            :w="itemLocal.bounds.width * (width / originWidth)"
            :h="itemLocal.bounds.height * (height / originHeight)"
            :x="itemLocal.bounds.x * (width / originWidth)"
            :y="itemLocal.bounds.y * (height / originHeight)"
            style="background-color: #2f2f2f80 !important;"
            @resizing="rect => onResizeAndPosition(rect, itemLocal, index, 'resizing')"
            @dragging="rect => onResizeAndPosition(rect, itemLocal, index, 'dragging')"
          >
            <feather-icon
              icon="XIcon"
              style="cursor: pointer; top: 0; right: 0;"
              class="position-absolute bg-white m-25"
              @click="value.splice(index, 1)"
            />
            <div class="text-white">{{ index }}</div>
          </VueDragResize>

          <b-img
            :src="image"
            style="top: 0; right: 0; bottom: 0; left: 0; height: 100%; width: 100%; user-select: none;"
            class="w-100 borsder border-sprimary"
          />
        </div>
      </div>
    </b-modal>
  </div>
</template>

<script setup>
import Vue, { ref, watch } from 'vue'
import AppFileBase64 from '@/components/app-file-base64/AppFileBase64.vue'
import AppActionPopover from '@/pages/tenancy/components/AppActionPopover.vue'
import VueDragResize from 'vue-drag-resize'
import VueDraggableResizable from 'vue-draggable-resizable'
// import 'vue-draggable-resizable/dist/VueDraggableResizable.css'
import cloneDeep from 'lodash.clonedeep'

// ------------------------------------------------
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
  image: {
    type: String,
    default: null,
  },
  originWidth: {
    type: [String, Number],
    default: 2500,
  },
  originHeight: {
    type: [String, Number],
    default: 1686,
  },
  width: {
    type: [String, Number],
    default: 434,
  },
  height: {
    type: [String, Number],
    default: 293,
  },
  value: {
    type: [Array],
    default: () => [],
  },
  aspectRatio: {
    type: Number,
    default: 0,
  },
})

const emit = defineEmits({
  input: null,
})

const isHandlerModalActive = ref(false)

const valueLocal = ref(cloneDeep(props.value))

watch(() => props.value, value => {
  valueLocal.value = cloneDeep(value)
}, { deep: true })

const onResizeAndPosition = (rect, item, index, type) => {
  // 暫存座標和尺寸
  let rectLocal = cloneDeep(valueLocal.value[index]?.bounds)

  // 更新座標和尺寸
  if (typeof rect.width === 'number') rectLocal.width = rect.width / (props.width / props.originWidth)
  if (typeof rect.height === 'number') rectLocal.height = rect.height / (props.height / props.originHeight)
  if (typeof rect.left === 'number') rectLocal.x = rect.left / (props.width / props.originWidth)
  if (typeof rect.top === 'number') rectLocal.y = rect.top / (props.height / props.originHeight)

  // 更新座標和尺寸
  valueLocal.value.splice(index, 1, Object.assign(valueLocal.value[index], { bounds: rectLocal }))
}
</script>

<style lang="scss" scoped>
.block {
  display: flex;
  position: absolute;
  align-items: center;
  justify-content: center;
  transition: background-color 0.4s;
  outline: 1px dashed white;

  &:hover {
    outline: 2px solid #29606c;
    outline-offset: -1px;
    z-index: 1;
  }
}
</style>
