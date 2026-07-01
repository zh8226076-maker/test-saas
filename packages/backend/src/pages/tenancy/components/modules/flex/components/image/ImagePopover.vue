<template>
  <b-popover v-bind="$attrs" triggers="focus" no-fade>
    <template #title>
      編輯窗

      <feather-icon
        icon="Trash2Icon"
        class="float-right cursor-pointer mb-25"
        @click="$emit('input', undefined)"
      />
    </template>

    <b-form-group label="圖片間距(f)" label-for="flex">
      <b-form-select
        v-model="value.flex"
        :options="['', 0, 1, 2, 3, 4, 5]"
        size="sm"
        @input="(val) => (val === '' ? $delete(value, 'flex') : null)"
      />
    </b-form-group>

    <b-form-group label="圖片間距(m)" label-for="margin">
      <b-form-select
        v-model="value.margin"
        :options="['', 'xs', 'sm', 'md', 'lg', 'xl']"
        size="sm"
        @input="(val) => (val === '' ? $delete(value, 'margin') : null)"
      />
    </b-form-group>

    <b-form-group label="圖片網址" label-for="url">
      <b-img
        v-if="value && value.url"
        rounded
        :src="value.url"
        height="120"
        class="mb-2"
      />
      <b-card
        v-else
        no-body
        class="mb-2 cursor-pointer text-center bg-light-secondary position-relative"
        @click.stop="$emit('request-upload')"
      >
        <p class="p-1 mt-1 mb-0 small">
          檔案大小 &lt; 1mb, 最大長寬：4096 x 4096 px
        </p>
      </b-card>
      <b-form-textarea
        id="url"
        v-model="value.url"
        rows="3"
        size="sm"
        placeholder="或貼上圖片網址"
      />
    </b-form-group>

    <b-form-group label="圖片大小" label-for="size">
      <b-form-select
        v-model="value.size"
        :options="['', 'xs', 'sm', 'md', 'lg', 'xl', 'full']"
        size="sm"
        @input="(val) => (val === '' ? $delete(value, 'size') : null)"
      />
    </b-form-group>

    <b-form-group label="圖片對齊" label-for="align">
      <b-form-select
        v-model="value.align"
        :options="['', 'start', 'end', 'center']"
        size="sm"
        @input="(val) => (val === '' ? $delete(value, 'align') : null)"
      />
    </b-form-group>

    <hr class="my-2" />

    <!-- 動作 -->
    <template-action :value="value" @input="(val) => $emit('input', val)" />
  </b-popover>
</template>

<script setup>
import TemplateAction from "../../template-action/TemplateAction.vue";

// ------------------------------------------------
const props = defineProps({
  value: Object,
});

const emit = defineEmits({ input: null, 'request-upload': null });
</script>
