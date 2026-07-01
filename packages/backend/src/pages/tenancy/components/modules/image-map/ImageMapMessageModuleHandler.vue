<template>
  <div>
    <div
      style="width:520px; height:520px; user-select: none;"
      class="image-draggable-resizable"
    >
      <b-img
        rounded
        height="520"
        :src="value.previewUrl"
        class="position-absolute"
      />

      <vue-draggable-resizable
        v-for="(item, index) in value.actions"
        :key="index"
        ref="drag"
        class="position-absolute border-primary container-module"
        :w="item.area.width/2"
        :h="item.area.height/2"
        :x="item.area.x/2"
        :y="item.area.y/2"
        :parent="true"
        @resizing="(x, y, width, height) => onResize(item, x, y, width, height)"
        @dragging="(left, top) => onDrag(item, left, top)"
      >
        <div>
          <!-- 編輯 -->
          <b-badge
            :id="`imagemap-action-popover-target-${index}`"
            href="#"
            variant="success"
            :style="{ zIndex: 1 }"
          >
            <span>{{ index + 1 }}</span>
          </b-badge>

          <AppActionPopover
            type="keyword"
            :target="`imagemap-action-popover-target-${index}`"
            :value="item"
            @input="value = item = value"
          />
        </div>
      </vue-draggable-resizable>
    </div>
  </div>
</template>

<script setup>
import Vue, { ref, computed } from 'vue'
import AppActionPopover from '@/pages/tenancy/components/AppActionPopover.vue'
import VueDraggableResizable from 'vue-draggable-resizable'

const props = defineProps({
  value: {
    type: Object,
    default: () => ({
      previewUrl: null,
      baseUrl: null,
      actions: [],
    }),
  },
})

const emit = defineEmits({
  input: null,
})

// 大小變化
const onResize = (item, left, top, width, height) => {
  Vue.set(item.area, 'width', width * 2)
  Vue.set(item.area, 'height', height * 2)
}

// 拖曳變化
const onDrag = (item, left, top) => {
  Vue.set(item.area, 'x', left * 2)
  Vue.set(item.area, 'y', top * 2)
}

const changeType = (item, value) => {
  Vue.delete(item, 'linkUri')
  Vue.delete(item, 'text')
  if (value === 'uri') {
    Vue.set(item, 'linkUri', 'uri')
  } else if (value === 'message') {
    Vue.set(item, 'text', 'text')
  }
}
</script>

<style lang="scss" scoped>
.image-draggable-resizable {
  .vdr {
    touch-action: none;
    position: absolute;
    box-sizing: border-box;
    border: 1px dashed black;
  }
  .handle {
    box-sizing: border-box;
    position: absolute;
    width: 10px;
    height: 10px;
    background: #eee;
    border: 1px solid #333;
  }
  .handle-tl {
    top: -10px;
    left: -10px;
    cursor: nw-resize;
  }
  .handle-tm {
    top: -10px;
    left: 50%;
    margin-left: -5px;
    cursor: n-resize;
  }
  .handle-tr {
    top: -10px;
    right: -10px;
    cursor: ne-resize;
  }
  .handle-ml {
    top: 50%;
    margin-top: -5px;
    left: -10px;
    cursor: w-resize;
  }
  .handle-mr {
    top: 50%;
    margin-top: -5px;
    right: -10px;
    cursor: e-resize;
  }
  .handle-bl {
    bottom: -10px;
    left: -10px;
    cursor: sw-resize;
  }
  .handle-bm {
    bottom: -10px;
    left: 50%;
    margin-left: -5px;
    cursor: s-resize;
  }
  .handle-br {
    bottom: -10px;
    right: -10px;
    cursor: se-resize;
  }
  @media only screen and (max-width: 768px) {
    [class*="handle-"]:before {
      content: "";
      left: -10px;
      right: -10px;
      bottom: -10px;
      top: -10px;
      position: absolute;
    }
  }
}
</style>
