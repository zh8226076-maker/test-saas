<template>
  <AppPage :record="record" @submit="submit">
    <template #form="{ recordLocal }">
      <b-card>
        <b-form-group
          label-for="name"
          description="用於辨識推播設定"
          :invalid-feedback="formStore.errors['name']"
          :state="formStore.invalid('name')"
        >
          <template #label>
            推播名稱
            <span class="text-danger ml-25">*</span>
          </template>

          <b-form-input
            id="name"
            v-model="recordLocal.name"
            autofocus
            trim
            class="col-12 col-md-6"
            @change="formStore.validate(recordLocal, 'name')"
          />
        </b-form-group>

        <b-form-group
          label-for="platform"
          description="至少選擇一個發送平台"
          :invalid-feedback="formStore.errors['platform']"
          :state="formStore.invalid('platform')"
        >
          <template #label>
            發送平台
            <span class="text-danger ml-25">*</span>
          </template>

          <AppSelect
            input-id="platform"
            v-model="recordLocal.platform"
            multiple
            placeholder="-- 選擇發送平台 --"
            :http="{
              lazy: true,
              method: 'post',
              url: '/api/backend/channels/options?search=LINE',
              then: (response) => response.data.data,
            }"
            :get-option-label="(option) => `${option.name}`"
            :reduce="(option) => option.id"
            style="display: block"
            class="row col-12 col-md-6 w-100"
            @input="formStore.validate(recordLocal, 'platform')"
          />
        </b-form-group>

        <b-form-group label="發送對象" label-for="criteria">
          <div
            v-for="(criteria, index) in recordLocal.criteria"
            :key="`criteria-${index}`"
            :class="{ 'd-flex': recordLocal.criteria.length > 1 }"
            class="mb-50"
          >
            <b-row class="flex-grow-1">
              <AppSelect
                v-model="criteria.key"
                label="label"
                :options="store.optionCriterias"
                :reduce="(option) => option.key"
                :clearable="false"
                class="col-6"
                @input="$delete(criteria, 'value')"
              />
              <AppSelect
                v-if="criteria.key === 'tag'"
                v-model="criteria.value"
                multiple
                placeholder="輸入查詢標籤"
                :http="{
                  method: 'post',
                  url: '/api/backend/tags/options',
                  then: (response) => response.data.data,
                }"
                :getOptionLabel="(option) => getNameByLocale(option.name)"
                :reduce="(option) => option.id"
                class="col-6"
              />
              <div v-else-if="criteria.key === 'userMetas'" class="col-6">
                <AppSelect
                  v-model="criteria.value"
                  placeholder="選擇用戶資料"
                  :options="[
                    { label: '手機號碼', value: 'phone_number' },
                    { label: '電子郵件', value: 'email' },
                    { label: 'LINE ID', value: 'platform_user_id' },
                  ]"
                  :reduce="(option) => option.value"
                />
                <b-form-input
                  id="value"
                  v-model="criteria[criteria.value]"
                  placeholder="輸入查詢用戶資料"
                  @change="formStore.validate(recordLocal, 'value')"
                />
              </div>
            </b-row>

            <b-button
              v-if="recordLocal.criteria.length > 1"
              v-ripple.400="'rgba(40, 199, 111, 0.15)'"
              variant="flat-danger"
              size="sm"
              class="btn-icon ml-25"
              @click="() => recordLocal.criteria.splice(index, 1)"
            >
              <feather-icon icon="Trash2Icon" />
            </b-button>
          </div>

          <b-link
            @click="
              recordLocal.criteria.push(
                Object.assign({}, store.optionCriterias[0])
              )
            "
          >
            <feather-icon icon="PlusIcon" />
            <span class="ml-25">新增條件</span>
          </b-link>
        </b-form-group>

        <b-form-group
          label="發送時間"
          label-for="time_type"
          :invalid-feedback="formStore.errors['scheduled_at']"
          :state="formStore.invalid('scheduled_at')"
        >
          <b-form-radio
            v-model="recordLocal.time_type"
            name="radio-selected-time_type"
            value="immdediate"
            class="my-1 text-nowrap"
            @input="formStore.validate(recordLocal, 'time_type,scheduled_at')"
            @change="recordLocal.scheduled_at = null"
          >
            立即發送
          </b-form-radio>

          <div class="d-flex align-items-center">
            <b-form-radio
              v-model="recordLocal.time_type"
              name="radio-selected-time_type"
              value="scheduled"
              class="text-nowrap"
            >
              預約發送
            </b-form-radio>

            <AppFlatPickr
              v-model="recordLocal.scheduled_at"
              type="datetime"
              :config="{
                defaultHour: 0,
                defaultMinute: 0,
                altFormat: 'Y-m-d H:i',
                altInput: true,
                dateFormat: 'Z',
              }"
              :disabled="recordLocal.time_type === 'immdediate'"
              class="ml-2"
              @input="formStore.validate(recordLocal, 'scheduled_at')"
            />
          </div>
        </b-form-group>

        <LineMessageModule
          v-model="recordLocal.event_messages"
          prefix-acl="broadcast."
          :invalid-feedback="formStore.errors['event_messages']"
          :state="formStore.invalid('event_messages')"
          @input="formStore.validate(recordLocal, 'event_messages')"
        />
      </b-card>
    </template>
  </AppPage>
</template>

<script setup>
import Vue, { ref } from "vue";
import AppPage from "@/components/app-view/AppPage.vue";
import AppSelect from "@/components/app-select/AppSelect.vue";
import AppFlatPickr from "@/components/app-flat-pickr/AppFlatPickr.vue";
import LineMessageModule from "@/pages/tenancy/components/LineMessageModule.vue";
import { useRouter, useRoute } from "vue-router/composables";
import { getNameByLocale } from "@/libs/locale";
import { useFormStore } from "@/stores/useFormStore";
import { useBroadcastStore } from "./useBroadcastStore";

// 取得路由參數
const router = useRouter();
const route = useRoute();

// Store 方法 (API)
const store = useBroadcastStore();
const formStore = useFormStore();

// 資料定義
const record = ref(null);

//
if (route.params.id === "add") {
  formStore.install((params, headers) => store.addData(params, headers));

  record.value = {
    name:
      "未命名推播 #" + Math.random().toString(36).substring(2).substring(0, 3),
    criteria: [store.optionCriterias[0]],
    event_messages: [],
    //
    time_type: "immdediate",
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
    const { data } = response.data;

    router.push({ name: route.meta.navActiveLink });
  });
};
</script>

<style></style>

<route lang="yaml">
meta:
  navActiveLink: tenancy-broadcast
</route>
