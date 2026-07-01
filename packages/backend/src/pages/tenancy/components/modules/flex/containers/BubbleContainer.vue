<template>
  <div class="mb-1 position-relative">
    <h6 class="font-weight-bolder">
      {{ title }}
    </h6>

    <template v-if="value">
      <div v-if="value.type === 'box'">
        <div
          style="top: 0; right: 0px;"
          class="position-absolute"
        >
          <!-- 編輯容器 -->
          <feather-icon
            v-if="value.contents"
            :id="`${$attrs['id']}-${type}-popover`"
            icon="Edit2Icon"
            class="cursor-pointer mr-50"
          />

          <box-popover
            :target="`${$attrs['id']}-${type}-popover`"
            :value="value"
            @input="val => $emit('input', val)"
          />

          <!-- 刪除容器 -->
          <feather-icon
            v-if="value.contents"
            v-b-tooltip.hover.top="`刪除當前 ${title}`"
            icon="Trash2Icon"
            class="cursor-pointer"
            @click="$emit('input', undefined)"
          />
        </div>

        <box-component
          :id="`${$attrs['id']}-${type}-box-component`"
          v-model="value.contents"
          no-edit-action
        />
      </div>

      <div v-else-if="value.type === 'image'">
        <!-- 刪除容器 -->
        <feather-icon
          v-b-tooltip.hover.top="`刪除當前 ${title}`"
          icon="Trash2Icon"
          style="top: 0; right: 0;"
          class="position-absolute cursor-pointer"
          @click="$emit('input', undefined)"
        />

        <image-component
          :id="`${$attrs['id']}-${type}-box-component`"
          :value="value"
          @input="val => $emit('input', val)"
        />
      </div>

      <div v-else>
        <!-- 刪除容器 -->
        <feather-icon
          v-b-tooltip.hover.top="`刪除當前 ${title}`"
          icon="Trash2Icon"
          style="top: 0; right: 0;"
          class="position-absolute cursor-pointer"
          @click="$emit('input', undefined)"
        />

        <unknown-component
          :id="`${$attrs['id']}-${type}-unknown-component`"
          :value="value"
        />
      </div>

    </template>

    <template v-else>
      <!-- 新增組件 -->
      <add-component
        :type="type"
        :value="value"
        style="border-style:dashed; border-width: 2px;"
        class="flex-container p-25 my-2 cursor-pointer"
        @input="value => $emit('input', value)"
      />
    </template>

  </div>
</template>

<script setup>
import BoxComponent from '../components/box/BoxComponent.vue'
import BoxPopover from '../components/box/BoxPopover.vue'
import ImageComponent from '../components/image/ImageComponent.vue'
import UnknownComponent from '../components/unknown/UnknownComponent.vue'
import AddComponent from '../components/AddComponent.vue'

// ------------------------------------------------
const props = defineProps({
  type: String,
  title: {
    type: String,
    default: () => '容器',
  },
  value: {
    type: [Object, null],
    default: () => null,
  },
})
</script>
