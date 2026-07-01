<template>
  <div class="min-h-full pb-15 flex flex-col">
    <div class="pt-[4.5rem] px-8 pb-8 flex-1 flex flex-col">
      <div
        class="mx-auto mb-6 w-[6.75rem] h-[6.75rem] border-4 border-solid border-white rounded-full relative overflow-hidden flex justify-center items-center"
      >
        <div style="padding-top: 100%"></div>
        <div class="w-full h-full absolute flex justify-center items-center">
          <b-avatar
            :src="tenant.picture_url || ''"
            icon="geo-alt-fill"
            size="100"
            class="w-full h-full object-cover object-center"
          />
        </div>
      </div>
      <!-- <h2 class="text-3xl text-gray-700 text-center font-semibold">{{ appName }}</h2> -->
      <div class="mt-4 text-sm text-gray-500 text-center">
        <p class="mt-1 first:mt-0">Powered by {{ appName }}</p>
      </div>

      <p class="mt-auto text-xs text-gray-400 text-center flex flex-col">
        <span class="">Powered by {{ appName }}</span>
        <span class="select-none">{{ version }}</span>
      </p>
    </div>
  </div>
</template>

<script>
class UrlParams {
  constructor(search) {
    this.qs = (search || location.search).substr(1);
    this.params = {};
    this.parseQuerstring();
  }
  parseQuerstring() {
    this.qs.split(/[\&\/?]+/).reduce((a, b) => {
      let [key, val] = b.split("=");
      a[key] = val;
      return a;
    }, this.params);
  }
  get(key) {
    return this.params[key];
  }
}

let urlParams = new URLSearchParams(window.location.search);

const liffState = urlParams.get("liff.state");

if (liffState) urlParams = new UrlParams(liffState);
</script>

<script setup>
import { onMounted } from "vue";
import { router as useRouter } from "@inertiajs/vue2";
import liff from "@line/liff";

//
const props = defineProps({
  // Share Data
  tenant: Object,
  appName: {
    type: String,
    default: () => import.meta.env.VITE_APP_NAME,
  },
  version: String,
});

onMounted(() => {
  if (!urlParams.get("liffId")) return;

  // 初始化 LIFF
  liff
    .init({ liffId: urlParams.get("liffId") })
    .then(() => {
      // 如果尚未登入，則導向登入頁面
      if (!liff.isLoggedIn()) {
        liff.login({ redirectUri: window.location.href });

        return;
      }

      // 向伺服器取得使用者資訊
      useRouter.post(route("liff.oauth.token", route().params), {
        id_token: liff.getIDToken(),
        access_token: liff.getAccessToken(),
        redirect_uri: urlParams.get("redirect_uri"),
      });
    })
    .catch((err) => {
      console.error("LIFF 初始化失敗", err);
    });
});
</script>

<style></style>
