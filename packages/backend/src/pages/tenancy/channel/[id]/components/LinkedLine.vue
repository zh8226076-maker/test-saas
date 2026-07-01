<template>
  <div>
    <h2 class="mb-2">
      <span class="font-weight-bolder">綁定 LINE 官方帳號</span>
    </h2>

    <b-card>
      <h3>連接您的 LINE 官方帳號</h3>

      <span>前往</span>
      <b-link
        target="_blank"
        href="https://developers.line.me/console/"
      >
        LINE Developers
      </b-link>
      <span>網站，登入後開啟 Providers 頁面，選擇欲啟用的 LINE 官方帳號的 Channel，點選 Messaging API 頁籤，查看 Available APIs 項目，您會看到包含「REPLY_MESSAGE」及「PUSH_MESSAGE」兩個說明，表示已開啟 Messaging API。</span>

      <hr>

      <!-- Column: Channel ID -->
      <h4>1. 貼上 Channel ID<span class="text-danger ml-25">*</span></h4>

      <div class="row">
        <b-form-group
          label="將「Channel ID」的字串複製到這裡貼上。"
          label-for="channel_id"
          :invalid-feedback="formStore.errors['channel_id']"
          :state="formStore.invalid('channel_id')"
          class="col-sm-6 col-12 order-1"
        >
          <b-form-input
            id="channel_id"
            v-model="value.channel_id"
            :state="formStore.invalid('channel_id')"
            :disabled="route.params.id !== 'add'"
            placeholder="在這裡貼上您的 Channel ID"
            @change="formStore.validate(value, 'channel_id')"
          />
        </b-form-group>

        <AppCoolLightBox
          :value="line1"
          class="col-sm-6 col-12 order-sm-2 order-0 mb-1 mb-sm-0"
        />
      </div>

      <hr>

      <!-- Column: Channel Secret -->
      <h4>2. 貼上 Channel Secret<span class="text-danger ml-25">*</span></h4>

      <div class="row">
        <b-form-group
          label="將「Channel secret」的字串複製到這裡貼上。"
          label-for="channel_secret"
          :invalid-feedback="formStore.errors['channel_secret']"
          :state="formStore.invalid('channel_secret')"
          class="col-sm-6 col-12 order-1"
        >
          <b-form-input
            id="channel_secret"
            v-model="value.channel_secret"
            :state="formStore.invalid('channel_secret')"
            :disabled="route.params.id !== 'add'"
            placeholder="在這裡貼上您的 Channel Secret"
            @change="formStore.validate(value, 'channel_secret')"
          />
        </b-form-group>

        <AppCoolLightBox
          :value="line2"
          class="col-sm-6 col-12 order-sm-2 order-0 mb-1 mb-sm-0"
        />
      </div>

      <hr>

      <!-- Column: Channel Access Token -->
      <h4>3. 貼上 Channel Access Token</h4>

      <div class="row">
        <b-form-group
          label="最後，點選 Messaging API 頁籤，查看 Channel access token，按下「Channel access token」欄位旁邊的「Issue」按鈕後，會出現「Issue a new channel access token」的視窗，選擇「0 hours」再按下「Issue」，將出現的字串複製到這裡貼上。"
          label-for="channel_access_token"
          :invalid-feedback="formStore.errors['channel_access_token']"
          :state="formStore.invalid('channel_access_token')"
          class="col-sm-6 col-12 order-1"
        >
          <b-form-textarea
            id="channel_access_token"
            v-model="value.channel_access_token"
            :state="formStore.invalid('channel_access_token')"
            placeholder="在這裡貼上您的 Channel Access Token"
            rows="5"
            @change="formStore.validate(value, 'channel_access_token')"
          />
        </b-form-group>

        <AppCoolLightBox
          :value="line3"
          class="col-sm-6 col-12 order-sm-2 order-0 mb-1 mb-sm-0"
        />
      </div>

      <hr>

      <!-- Column: Webhook -->
      <h4>4. 啟用聊天機器人及 Webhook</h4>

      <div class="row">
        <b-form-group
          label-for="access_token"
          :invalid-feedback="formStore.errors['access_token']"
          :state="formStore.invalid('access_token')"
          class="col-6"
        >
          <template #label>
            <span>回到您的</span>
            <b-link></b-link>
            <b-link
              target="_blank"
              href="https://manager.line.biz/"
            >
              LINE 官方帳號後台
            </b-link>
            <span>，點選右上角的「設定」齒輪圖示，再點選「回應設定」項目，確認此頁面中的「回應模式」選擇「聊天機器人」，以及「Webhook」欄位為啟用狀態。</span>
          </template>

        </b-form-group>

        <AppCoolLightBox
          :value="line4"
          class="col-6"
        />
      </div>
    </b-card>

    <b-card>
      <h3>LINE Login Channel 設定</h3>

      <span>您必須前往 LINE Developers 後台建立一個 LINE Login Channel，連接後才能使用相關功能。</span>

      <hr>

      <!-- Column: Channel ID -->
      <!-- <h4>建立「LINE Login Channel」</h4>

        <div class="row">
          <b-form-group
            label="建立「LINE Login Channel」"
            label-for="id"
            :invalid-feedback="formStore.errors['id']"
            :state="formStore.invalid('id')"
            class="col-6"
          >
            <div class="step-description-block">
              <li class="step-description">前往登入 <a
                  target="_blank"
                  rel="noopener noreferrer"
                  href="https://developers.line.biz/console/"
                >LINE Developers</a></li>
              <li class="step-description">選擇您欲使用的 Provider（ 請選擇當初串接 Super 8 的 Provider，若您沒有此Provider，請登入當初串接的 LINE 帳號。）</li><br>
              <p class="MuiTypography-root step-description MuiTypography-body1">接下來，前往 <a
                  target="_blank"
                  rel="noopener noreferrer"
                  href="https://developers.line.biz/console/"
                >LINE Developers </a>網站，登入後開啟 Providers 頁面，選擇欲啟用的 LINE 官方帳號的 Channel，在「Channels」頁籤下，點擊「Create a new channel」<br><br> 在彈出視窗中選擇「LINE Login」，並將必填資訊完整填寫（ 建議Channel name可以跟您的 LINE 官方帳號一致，較好辨識 ），App types 請勾選「Web app」<br><br> Channel 建立完成後進入編輯相關設定頁面「Basic settings」頁籤</p>
            </div>
          </b-form-group>

          <AppCoolLightBox
            value="https://console.no8.io/static/media/lineLoginSettingStep1.2a851ce026c30698f1e7.png"
            class="col-6"
          />
        </div>

        <hr> -->

      <!-- Column: Channel ID -->
      <h4>1. 貼上 Channel ID</h4>

      <div class="row">
        <b-form-group
          label="在「Basic settings」頁籤將「Channel ID」的字串複製到這裡貼上"
          label-for="client_id"
          :invalid-feedback="formStore.errors['client_id']"
          :state="formStore.invalid('client_id')"
          class="col-6"
        >
          <b-form-input
            id="client_id"
            v-model="value.client_id"
            :state="formStore.invalid('client_id')"
            placeholder="在這裡貼上您的 Channel ID"
            @change="formStore.validate(value, 'client_id')"
          />
        </b-form-group>

        <AppCoolLightBox
          :value="login1"
          class="col-6"
        />
      </div>

      <hr>

      <!-- Column: Channel Secret -->
      <h4>2. 貼上 Channel Secret</h4>

      <div class="row">
        <b-form-group
          label="將「Channel secret」的字串複製到這裡貼上。"
          label-for="client_secret"
          :invalid-feedback="formStore.errors['client_secret']"
          :state="formStore.invalid('client_secret')"
          class="col-6"
        >
          <b-form-input
            id="client_secret"
            v-model="value.client_secret"
            :state="formStore.invalid('client_secret')"
            placeholder="在這裡貼上您的 Channel Secret"
            rows="5"
            @change="formStore.validate(value, 'client_secret')"
          />
        </b-form-group>

        <AppCoolLightBox
          :value="login2"
          class="col-6"
        />
      </div>

      <hr>

      <!-- Column: LINE Login Channel -->
      <h4>3. LINE Login Channel 連結品牌官方帳號</h4>

      <div class="row">
        <b-form-group
          label="下滑到最下面將「Linked OA」選擇您的 LINE 官方帳號"
          label-for="access_token"
          :invalid-feedback="formStore.errors['access_token']"
          :state="formStore.invalid('access_token')"
          class="col-6"
        >

        </b-form-group>

        <AppCoolLightBox
          :value="login3"
          class="col-6"
        />
      </div>

      <hr>

      <!-- Column: Callback URL -->
      <h4>「LINE Login」頁籤填入 Callback URL</h4>

      <div class="row">
        <b-form-group
          label="複製以下 Callback URL 並在「LINE Login」頁籤裡貼上後並按下「Update」(請注意若是共用channel填入時要換行如圖所示)"
          label-for="access_token"
          :invalid-feedback="formStore.errors['access_token']"
          :state="formStore.invalid('access_token')"
          class="col-6"
        >
          <p class="m-0">獵客渠道：{{ `${baseUri}/oauth2/callback` }}</p>
          <!-- <p class="m-0">獵客渠道：https://s.no8.io/link/line/callback</p> -->
          <!-- <p class="m-0">群發訊息：https://assets.no8.io/console/shareTargetLiff/index.html</p>
          <p class="m-0">輪盤抽獎遊戲：https://game-module.no8.io/game/roulette-liff</p>
          <p class="m-0">刮刮卡遊戲：https://game-module.no8.io/game/scratch-liff</p>
          <p class="m-0">拉霸遊戲：https://game-module.no8.io/game/slot-liff</p>
          <p class="m-0">優惠券管理：https://game-module.no8.io/game/coupon-liff</p>
          <p class="m-0">增粉行銷：https://growth-tool-api.no8.io/line/callback</p>
          <p class="m-0">SHOPLINE：https://supermarket.no8.io/shopline/liff</p>
          <p class="m-0">Shopify：https://supermarket.no8.io/shopify/liff</p>
          <p class="m-0">發票模組：https://game-module.no8.io/eInvoice/liff</p>
          <p class="m-0">CYBERBIZ：https://supermarket.no8.io/cyberbiz/liff</p> -->
        </b-form-group>

        <AppCoolLightBox
          :value="login4"
          class="col-6"
        />
      </div>
    </b-card>
  </div>
</template>

<script setup>
import Vue, { computed, ref } from 'vue'
import AppSelect from '@/components/app-select/AppSelect.vue'
import AppCoolLightBox from '@/components/app-cool-light-box/AppCoolLightBox.vue'
import { useRouter, useRoute } from 'vue-router/composables'
import { useFormStore } from '@/stores/useFormStore'
import line1 from '@/assets/images/media/line-api-1.png'
import line2 from '@/assets/images/media/line-api-2.png'
import line3 from '@/assets/images/media/line-api-3.png'
import line4 from '@/assets/images/media/line-api-4.png'
import login1 from '@/assets/images/media/line-login-1.png'
import login2 from '@/assets/images/media/line-login-4.png'
import login3 from '@/assets/images/media/line-login-2.png'
import login4 from '@/assets/images/media/line-login-4.png'

// ------------------------------------------------
const props = defineProps({
  value: {
    type: Object,
    default: () => ({}),
  },
})

// 取得路由參數
const router = useRouter()
const route = useRoute()

// Store 方法 (API)
const formStore = useFormStore()

const baseUri = computed(() => window.location.origin)
</script>

<style>
</style>
