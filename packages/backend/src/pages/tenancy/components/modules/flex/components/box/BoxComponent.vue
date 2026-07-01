<template>
  <div class="box-action px-75 py-50">
    <!-- 編輯用 -->
    <b-badge
      v-if="noEditAction === false"
      variant="secondary"
      style="top: 0; right: 0;"
      class="position-absolute"
    >
      <feather-icon
        :id="`${$attrs['id']}-popover`"
        icon="Edit2Icon"
        class="cursor-pointer"
      />

      <box-popover
        :target="`${$attrs['id']}-popover`"
        :value="value"
        @input="val => $emit('input', val)"
      />
    </b-badge>

    <!-- 移動組件 -->
    <draggable
      :list="value"
      v-bind="{ animation: 200 }"
      group="people"
      handle=".handle"
      class="dragArea list-group"
    >
      <template v-if="value?.length">
        <div
          v-for="(element, index) in value"
          :key="index"
          class="list-group-item"
        >
          <box-component
            v-if="element.type === 'box'"
            :id="`${$attrs['id']}-box-component-${index}`"
            v-model="element.contents"
            @input="val => val ? null : value.splice(index, 1)"
          />

          <image-component
            v-else-if="element.type === 'image'"
            :id="`${$attrs['id']}-image-component-${index}`"
            :value="element"
            @input="val => val ? null : value.splice(index, 1)"
          />

          <text-component
            v-else-if="element.type === 'text'"
            :id="`${$attrs['id']}-text-component-${index}`"
            :value="element"
            @input="val => val ? null : value.splice(index, 1)"
          />

          <button-component
            v-else-if="element.type === 'button'"
            :id="`${$attrs['id']}-button-component-${index}`"
            :value="element"
            @input="val => val ? null : value.splice(index, 1)"
          />

          <unknown-component
            v-else
            :id="`${$attrs['id']}-unknown-component-${index}`"
            :value="element"
            @input="val => val ? null : value.splice(index, 1)"
          />
        </div>
      </template>

      <template v-else>
        <small class="text-danger">*此區必須要有組件</small>
      </template>

      <!-- 新增組件 -->
      <add-component
        :value="value"
        class="flex-control"
        @input="val => value.push(val)"
      />

    </draggable>

  </div>
</template>

<script>
export default {
  name: 'BoxComponent',
}
</script>

<script setup>
import draggable from 'vuedraggable'
import BoxPopover from './BoxPopover.vue'
import ImageComponent from '../image/ImageComponent.vue'
import TextComponent from '../text/TextComponent.vue'
import ButtonComponent from '../button/ButtonComponent.vue'
import UnknownComponent from '../unknown/UnknownComponent.vue'
import AddComponent from '../AddComponent.vue'

// ------------------------------------------------
const props = defineProps({
  noEditAction: Boolean,
  value: {
    type: Array,
    default: () => [],
  },
})
</script>
