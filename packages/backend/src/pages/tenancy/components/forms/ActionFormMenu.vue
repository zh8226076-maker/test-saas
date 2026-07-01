<template>
  <div>
    <AppSelect
      input-id="menu_id"
      v-model="value.menu_id"
      placeholder="-- 請選擇選單 --"
      :http="{
        lazy: true,
        method: 'post',
        url: `/api/backend/menus/options?self_id=${$route.params.id || ''}&parent_id=${parentId || ''}&platform=LINE`,
        then: resolveMenuOptions,
      }"
      :getOptionLabel="option => option.name"
      :reduce="option => option.id"
      class="select-size-sm mb-1"
    >
      <template #option="{ id, name }">
        <feather-icon
          v-if="id === 'go_home'"
          icon="HomeIcon"
          size="16"
          class="mr-50 flex-shrink-0"
        />
        <span class="text-truncate">{{ name }}</span>
      </template>
    </AppSelect>
  </div>
</template>

<script setup>
import { computed } from 'vue'
import AppSelect from '@/components/app-select/AppSelect.vue'

const props = defineProps({
  value: {
    type: Object,
    default: () => ({
      menu_id: null,
    }),
  },
  menuType: {
    type: String,
    default: null,
  },
  parentId: {
    type: String,
    default: null,
  },
})

const resolveMenuOptions = ({ data }) => {
  const rawList = data?.data || []
  const list = rawList.map(item => ({
    id: item.id,
    name: item.name,
  }))
  return props.menuType === 'page'
    ? [{ id: 'go_home', name: '返回主選單' }, ...list]
    : list
}

const emit = defineEmits({
  input: null,
})
</script>
