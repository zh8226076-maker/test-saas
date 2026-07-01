<template>
  <div>
    <b-row>
      <b-col
        v-for="(platform, index) in availablePlatforms"
        :key="`platform-${index}`"
        v-show="$can(platform.acl)"
        sm="6"
        lg="4"
        xl="3"
      >
        <b-card class="text-center" body-class="px-0">
          <AppPlatformIcon :value="platform.value" size="40" class="mb-1" />

          <div class="truncate">
            <h2 class="mb-25 font-weight-bolder">
              {{ platform.label }}
            </h2>

            <b-button
              v-ripple.400="'rgba(113, 102, 240, 0.15)'"
              variant="flat-primary"
              :disabled="platform.lock"
              class="text-create"
              @click1="
                platform.callback
                  ? platform.callback()
                  : $router.push({
                      name: `${$route.name}-id`,
                      params: { id: 'add' },
                      query: { platform: platform.value },
                    })
              "
              @click="onAction(platform.value)"
            >
              連結 {{ platform.label }} >
              <feather-icon
                v-if="platform.lock"
                icon="LockIcon"
                class="text-secondary"
              />
            </b-button>
          </div>
        </b-card>
      </b-col>
    </b-row>
  </div>
</template>

<script setup>
import Vue, { nextTick, onMounted, ref } from "vue";
import { useRouter, useRoute } from "vue-router/composables";
import AppPlatformIcon from "@/components/app-platform/AppPlatformIcon.vue";
import { useChannelStore } from "../useChannelStore";
import facebook from "@/libs/facebook.js";

const emit = defineEmits({
  loading: null,
  finish: null,
});

// 取得路由參數
const router = useRouter();
const route = useRoute();

// Store 方法 (API)
const store = useChannelStore();

// DOM Element (Ref)
const refFacebookModal = ref(null);
const refInstagramModal = ref(null);

// Column
const availablePlatforms = [
  {
    label: "Line 官方帳號",
    value: "LINE",
    acl: "channels.line",
    lock: false,
  },
];

const onAction = (value) => {
  switch (value) {
    case "LINE":
      router.push({
        name: `${route.name}-id`,
        params: { id: "add" },
        query: { platform: value },
      });
      break;
    default:
      break;
  }
};

onMounted(() => {
  emit("loading", true);
});
</script>

<style></style>
