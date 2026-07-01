<template>
  <AppPage
    :record="record"
    @submit="submit"
  >
    <template #form="{ recordLocal }">
      <b-card title="基本設定">
        <!-- 模板名稱 -->
        <b-form-group
          label="模板名稱"
          label-for="name"
          :invalid-feedback="formStore.errors['name']"
          :state="formStore.invalid('name')"
        >
          <b-form-input
            id="name"
            v-model="recordLocal.name"
            autofocus
            trim
            placeholder="name"
            class="col-6"
            @change="formStore.validate(recordLocal, 'name')"
          />
        </b-form-group>

        <!-- 識別符 -->
        <b-form-group
          label="識別符"
          label-for="handle"
          :invalid-feedback="formStore.errors['handle']"
          :state="formStore.invalid('handle')"
        >
          <b-form-input
            id="handle"
            v-model="recordLocal.handle"
            trim
            placeholder="handle"
            class="col-6"
            @change="formStore.validate(recordLocal, 'handle')"
          />
        </b-form-group>

        <LineMessageModule
          v-model="recordLocal.event_messages"
          prefix-acl="autoreplies."
          :invalid-feedback="formStore.errors['event_messages']"
          :state="formStore.invalid('event_messages')"
          @input="formStore.validate(recordLocal, 'event_messages')"
        />
      </b-card>
    </template>
  </AppPage>
</template>

<script setup>
import { ref } from "vue"
import AppPage from "@/components/app-view/AppPage.vue"
import LineMessageModule from '@/pages/tenancy/components/LineMessageModule.vue'
import { useRouter, useRoute } from "vue-router/composables"
import { useFormStore } from '@/stores/useFormStore'
import { useTemplateStore } from './useTemplateStore'

// 取得路由參數
const router = useRouter()
const route = useRoute()

// Store 方法 (API)
const store = useTemplateStore()
const formStore = useFormStore()

// 資料定義
const record = ref(null)

//
if (route.params.id === "add") {
  formStore.install((params, headers) => store.addData(params, headers));

  record.value = {
    event_messages: [],
  };
} else {
  formStore.install((params, headers) =>
    store.updateData(route.params.id, params, headers)
  );

  store.fetchOne(route.params.id).then((response) => {
    const { data } = response.data;

    record.value = Object.assign(
      {
        time_type: data.scheduled_at === null ? "immdediate" : "scheduled",
      },
      data
    );
  });
}

//
const submit = (recordData) => {
  formStore.submit(recordData).then((response) => {
    const { data } = response.data

    router.push({ name: route.meta.navActiveLink })
  })
}
</script>

<route lang="yaml">
meta:
  navActiveLink: tenancy-template
</route>
