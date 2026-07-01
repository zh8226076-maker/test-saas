<template>
  <div v-if="value">
    <b-avatar
      :src="editCcustomer.picture_url"
      size="6rem"
      class="flex place-self-center"
    />

    <b-form-group label="姓名">
      <b-form-input
        :disabled="loading"
        :value="editCcustomer.display_name || editCcustomer.name"
        id="input-1"
        trim
        @input="val => editCcustomer.display_name = val"
      />
    </b-form-group>

    <b-form-group label="標籤">
      <b-form-tags
        v-model="editCcustomer.tags"
        :disabled="loading"
        no-outer-focus
        plaintext
        class="form-control-plaintext"
      >
        <template #default="{ tags, inputAttrs, inputHandlers, addTag, removeTag }">
          <b-input-group
            aria-controls="my-custom-tags-list"
            size="sm"
            class="mb-1"
          >
            <input
              v-bind="inputAttrs"
              v-on="inputHandlers"
              placeholder="請輸入標籤名稱後按 Enter 鍵"
              class="form-control"
            >

            <template #append>
              <b-input-group-text @click="addTag">
                <b-icon
                  icon="plus"
                  class="cursor-pointer text-primary"
                />
              </b-input-group-text>
            </template>
          </b-input-group>

          <li
            v-for="tag in tags"
            :key="tag"
            class="list-inline-item"
          >
            <b-form-tag
              :title="tag"
              variant="primary"
              class="m-0 mb-1"
              @remove="onRemoveTag(tag, removeTag)"
            >
              {{ tag }}
            </b-form-tag>
          </li>
        </template>
      </b-form-tags>
    </b-form-group>

    <button
      type="button"
      :disabled="loading"
      class="disabled:opacity-30 rounded-md bg-indigo-600 px-3 py-2 text-sm font-semibold text-white shadow-sm hover:bg-indigo-500 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-indigo-600"
      @click="updateData(editCcustomer)"
    >
      更新
    </button>
  </div>
</template>

<script setup>
import { ref } from 'vue'
import { usePage, router as useRouter } from '@inertiajs/vue2'

// ------------------------------------------------
const props = defineProps({
  loading: Boolean,
  value: Object,
})

// ------------------------------------------------
const emit = defineEmits({
  loading: null,
  close: null,
})

const page = usePage()

const editCcustomer = ref(props.value)

const updateData = data => {
  emit('loading', true)

  useRouter.put(page.url, {
    'display_name': data.display_name,
    'tags': data.tags,
  }, {
    replace: true,
    onSuccess: () => {
      emit('close')
    },
    onFinish: () => {
      emit('loading', false)
    },
  })
}
</script>

<style>
</style>
