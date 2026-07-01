<template>
  <form
    class="p-3"
    @submit.prevent="onSubmit"
  >
    <div class="flex items-center text-sm">
      <b-icon
        icon="chevron-left"
        class="text-zinc-500 cursor-pointer mr-2"
        @click="useRouter.visit($route('store.dashboard', $route().params?.tenant))"
      />

      <h2 class="text-base/7 font-semibold text-gray-900">個人設定</h2>

      <div class="ml-auto">
        <button
          :disabled="form.processing"
          type="submit"
          class="disabled:opacity-30 rounded-md bg-indigo-600 px-3 py-2 text-sm font-semibold text-white shadow-sm hover:bg-indigo-500 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-indigo-600"
        >
          更新
        </button>
      </div>
    </div>

    <div class="py-12 space-y-6">
      <div class="col-span-full">
        <label
          for="photo"
          class="block text-sm/6 font-bold text-gray-900"
        >
          個人頭像
        </label>

        <div class="mt-2 flex items-center gap-x-3">
          <img
            v-if="preview || form.picture_url"
            :src="preview || form.picture_url"
            class="inline-block h-12 w-12 rounded-full ring-2 ring-white"
          >

          <svg
            v-else
            class="h-12 w-12 text-gray-300"
            viewBox="0 0 24 24"
            fill="currentColor"
            aria-hidden="true"
            data-slot="icon"
          >
            <path
              fill-rule="evenodd"
              d="M18.685 19.097A9.723 9.723 0 0 0 21.75 12c0-5.385-4.365-9.75-9.75-9.75S2.25 6.615 2.25 12a9.723 9.723 0 0 0 3.065 7.097A9.716 9.716 0 0 0 12 21.75a9.716 9.716 0 0 0 6.685-2.653Zm-12.54-1.285A7.486 7.486 0 0 1 12 15a7.486 7.486 0 0 1 5.855 2.812A8.224 8.224 0 0 1 12 20.25a8.224 8.224 0 0 1-5.855-2.438ZM15.75 9a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0Z"
              clip-rule="evenodd"
            />
          </svg>

          <input
            ref="refFileInput"
            type="file"
            accept="image/*"
            class="hidden"
            @change="handleFileChange"
          />

          <button
            type="button"
            class="rounded-md bg-white px-2.5 py-1.5 text-sm font-semibold text-gray-900 shadow-sm ring-1 ring-inset ring-gray-300 hover:bg-gray-50"
            @click="refFileInput.click()"
          >
            上傳圖片
          </button>
        </div>
        <span class="mt-3 text-sm/6 text-gray-600">支援 png, jpeg 等常見圖片格式，大小需小於 1 MB。</span>
      </div>

      <b-form-group
        :invalid-feedback="form.errors?.name"
        :state="!Boolean(form.errors?.name)"
      >
        <template #label>
          <span class="block text-sm/6 font-bold text-gray-900">
            使用者名稱
          </span>
        </template>

        <b-form-input
          v-model="form.name"
          @change="form.clearErrors('name')"
        />
      </b-form-group>

      <b-form-group
        :invalid-feedback="form.errors?.email"
        :state="!Boolean(form.errors?.email)"
      >
        <template #label>
          <span class="block text-sm/6 font-bold text-gray-900">
            電子信箱
          </span>
        </template>

        <b-form-input
          v-model="form.email"
          disabled
          @change="form.clearErrors('email')"
        />
      </b-form-group>

      <b-form-group
        :invalid-feedback="form.errors?.group"
        :state="!Boolean(form.errors?.group)"
      >
        <template #label>
          <span class="block text-sm/6 font-bold text-gray-900">
            所屬群組
          </span>
        </template>

        <b-form-input
          disabled
          :value="form.group?.name"
          @change="form.clearErrors('group')"
        />
      </b-form-group>

      <TButton
        requires-confirmation
        size="medium"
        variant="outline-red"
        @click="useRouter.post($route('store.logout', $route().params?.tenant))"
      >
        登出
      </TButton>
    </div>
  </form>
</template>

<script setup>
import { ref } from 'vue'
import { usePage, useForm, router as useRouter } from '@inertiajs/vue2'
import TButton from '@inertia/components/TButton.vue'

//
const props = defineProps({
  value: {
    type: Object,
    required: true,
  },
})

// Page
const page = usePage()

// Form
const form = useForm(props.value)

// DOM Element (Ref)
const refFileInput = ref(null)

// Preview Image
const preview = ref(null)

// 送出表單
const onSubmit = () => {
  form.post(page.url, {
    preserveState: true,
  })
}

// File Input
const handleFileChange = e => {
  const file = e.target.files[0]

  if (file && file.type.startsWith('image/')) {
    const reader = new FileReader()
    reader.readAsDataURL(file)
    reader.onload = e => {
      preview.value = e.target.result
    }

    form.picture_url = file
  }

  refFileInput.value.value = null
}
</script>

<style>
</style>
