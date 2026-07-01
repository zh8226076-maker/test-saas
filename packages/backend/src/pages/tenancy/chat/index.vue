<template>
  <!-- Need to add height inherit because Vue 2 don't support multiple root ele -->
  <b-overlay
    :show="connectorLoading || findMemberIdLoading"
    rounded="sm"
    style="height: inherit"
  >
    <template #overlay>
      <div class="text-center">
        <b-icon
          icon="alarm"
          font-scale="3"
          animation="cylon"
        />
        <p class="mt-1">
          {{ (findMemberIdLoading && '正在查找會員資料...') || (connectorLoading && '連線異常, 正在重新嘗試連線...') || '連線中...' }}
        </p>
      </div>
    </template>

    <div
      class="body-content-overlay"
      :class="{'show': shallShowUserProfileSidebar || shallShowActiveChatContactSidebar || mqShallShowLeftSidebar}"
      @click="mqShallShowLeftSidebar = shallShowActiveChatContactSidebar = shallShowUserProfileSidebar = false"
    />

    <!-- Main Area -->
    <section class="chat-app-window">

      <!-- Start Chat Logo -->
      <div
        v-if="!activeChat?.contact"
        class="start-chat-area"
      >
        <div class="mb-1 start-chat-icon">
          <feather-icon
            icon="MessageSquareIcon"
            size="56"
          />
        </div>
        <h4
          class="sidebar-toggle start-chat-text"
          @click="startConversation"
        >
          開始對話
        </h4>
      </div>

      <!-- Chat Content -->
      <div
        v-else
        class="active-chat"
      >
        <!-- Chat Navbar -->
        <div class="chat-navbar">
          <header class="chat-header">

            <!-- Avatar & Name -->
            <div class="d-flex align-items-center">

              <!-- Toggle Icon -->
              <div class="sidebar-toggle d-block d-lg-none mr-1">
                <feather-icon
                  icon="MenuIcon"
                  class="cursor-pointer"
                  size="21"
                  @click="mqShallShowLeftSidebar = true"
                />
              </div>

              <b-avatar
                size="36"
                :src="contactAvatar(activeChat)"
                class="mr-1 cursor-pointer badge-minimal"
                badge
                :badge-variant="resolveAvatarBadgeVariant(contactStatus(activeChat))"
              />
              <h6 class="mb-0">
                {{ contactName(activeChat) }}
              </h6>
            </div>

            <!-- Contact Actions -->
            <div class="d-flex align-items-center">
              <!--  -->
              <b-tabs
                v-model="tabIndex"
                nav-class="mb-0"
                content-class="mb-0"
                class="mb-0"
              >
                <b-tab title="主聊天室" />
                <b-tab title="即時客服聊天室" />
              </b-tabs>
            </div>
          </header>
        </div>

        <!-- User Chat Area -->
        <vue-perfect-scrollbar
          ref="refChatLogPS"
          id="chatAreaScroll"
          :settings="{ maxScrollbarLength: 150 }"
          class="user-chats scroll-area"
        >
          <infinite-loading
            forceUseInfiniteWrapper="#chatAreaScroll"
            direction="top"
            spinner="bubbles"
            :distance="10"
            :identifier="infiniteId"
            @infinite="infiniteHandler"
          >
            <div slot="no-more">沒有更多資料了</div>
            <div slot="no-results">沒有更多資料了</div>
            <div slot="error">發生錯誤，請重整重試一次</div>
          </infinite-loading>

          <chat-log
            :chat-data="activeChat"
            :profile-user-avatar="profileUserDataMinimal.avatar || ''"
            :profile-user-minimal-data="profileUserDataMinimal"
            @delete-chat="deleteChat"
          />
        </vue-perfect-scrollbar>

        <!-- Message Input -->
        <b-overlay
          :show="messageLoading"
          rounded="sm"
        >
          <b-form
            class="chat-app-form"
            @submit.prevent="sendMessage"
          >
            <b-input-group class="input-group-merge form-send-message mr-1">
              <b-form-input
                v-model="chatInputMessage"
                placeholder="輸入訊息"
              />
            </b-input-group>

            <b-button
              variant="outline-primary"
              class="btn-icon rounded-circle"
              type="submit"
            >
              <feather-icon
                icon="SendIcon"
                size="14"
                style="margin-right: 0.1rem"
              />
            </b-button>
          </b-form>
        </b-overlay>
      </div>
    </section>

    <!-- Active Chat Contact Details Sidebar -->
    <!-- 上方會員詳細資料 -->
    <chat-active-chat-content-details-sidedbar
      :shall-show-active-chat-contact-sidebar.sync="shallShowActiveChatContactSidebar"
      :contact="activeChat?.contact || {}"
    />

    <!-- Sidebar -->
    <!-- 左側聊天室會員 -->
    <portal to="content-renderer-sidebar-left">
      <chat-left-sidebar
        :loading="contactLoading"
        :chats-contacts="chatsContacts"
        :contacts="contacts"
        :active-chat-contact-id="contactId(activeChat)"
        :shall-show-user-profile-sidebar.sync="shallShowUserProfileSidebar"
        :profile-user-data="profileUserData"
        :profile-user-minimal-data="profileUserDataMinimal"
        :mq-shall-show-left-sidebar.sync="mqShallShowLeftSidebar"
        @open-chat="openChatOfContact"
        @refresh="fetchChatAndContacts"
      />
    </portal>
  </b-overlay>
</template>

<script setup>
import Vue, { ref, onUnmounted, nextTick, computed, onMounted, watch } from 'vue'
// components
import ChatActiveChatContentDetailsSidedbar from './components/ChatActiveChatContentDetailsSidedbar.vue'
import ChatLeftSidebar from './components/ChatLeftSidebar.vue'
import ChatLog from './components/ChatLog.vue'
import VuePerfectScrollbar from 'vue-perfect-scrollbar'
import InfiniteLoading from 'vue-infinite-loading'
// use script
import useChat from './components/useChat.js'
import { useRouter, useRoute } from 'vue-router/composables'
import { useChatStore } from './useChatStore'
import { useAuthStore } from '@/stores/useAuthStore'
import { v4 as uuidv4 } from 'uuid'
import { $themeBreakpoints } from '@themeConfig'
import { useResponsiveAppLeftSidebarVisibility } from '@core/comp-functions/ui/app'
import store from '@/store'
import echo from '@echo'

// ------------------------------------------------
const props = defineProps({
  contactAvatar: {
    type: Function,
    default: data => data?.contact?.picture_url,
  },
  contactId: {
    type: Function,
    default: data => data?.contact?.id,
  },
  contactName: {
    type: Function,
    default: data => data?.contact?.display_name || data?.contact?.name,
  },
  contactStatus: {
    type: Function,
    default: data => data?.contact?.status,
  },
})

// 取得路由參數
const router = useRouter()
const route = useRoute()

// Store 方法 (API)
const chatStore = useChatStore()
const authStore = useAuthStore()

// 資料定義
const connectorLoading = ref(true)
const findMemberIdLoading = ref(false)

// Infinite Loading
const stateCursor = ref(null)

// Tab Index
const tabIndex = ref(0)
watch(tabIndex, (newVal, oldVal) => {
  openChatOfContact(chatStore.getMemberUserId)

  // Scroll to bottom
  nextTick(() => { scrollToBottomInChatLog() })
})

// Scroll to Bottom ChatLog
const refChatLogPS = ref(null)
const scrollToBottomInChatLog = () => {
  const scrollEl = refChatLogPS.value?.$el || refChatLogPS.value

  if (scrollEl) scrollEl.scrollTop = scrollEl?.scrollHeight
}

// ------------------------------------------------
// Chats & Contacts
// ------------------------------------------------
const contactLoading = ref(false)
const chatsContacts = ref([])
const contacts = ref([])

const fetchChatAndContacts = () => {
  contactLoading.value = true

  chatStore
    .fetchChatsAndContacts()
    .then(response => {
      const { data } = response.data
      chatsContacts.value = data.chatsContacts
      contacts.value = data.contacts
      // eslint-disable-next-line no-use-before-define
      profileUserDataMinimal.value = data.profileUser
    })
    .finally(() => contactLoading.value = false)
}

fetchChatAndContacts()

// ------------------------------------------------
// Infinite Loading
// ------------------------------------------------
const perPage = ref(10)
const infiniteId = ref(+new Date())
const infiniteHandler = $state => {
  if (!stateCursor.value) {
    $state.complete()

    return
  }

  // 撈取無限卷軸 API
  chatStore
    .getChat(chatStore.getMemberUserId, {
      per_page: perPage.value,
      cursor: stateCursor.value,
      chatroom_id: tabIndex.value === 1 ? chatStore.getMemberUserId : null,
    })
    .then(response => {
      if (activeChat.value) {
        const { chat, next_cursor } = response.data.data

        stateCursor.value = next_cursor

        if (chat.length > 0) {
          activeChat.value.chat = chat.concat(activeChat.value.chat)
          $state.loaded()
        } else {
          $state.complete()
        }
      }
    })
    .catch(error => {
      $state.complete()
    })
}

// ------------------------------------------------
// Single Chat
// ------------------------------------------------
const activeChat = ref(null)
const chatInputMessage = ref('')
const openChatOfContact = userId => {
  if (!userId) return

  // Change URL
  if (route.query?.id !== userId) {
    const newUrl = `${window.location.pathname}?id=${userId}`;

    window.history.replaceState(null, '', newUrl);
  }

  // Reset send message input value
  chatInputMessage.value = ''

  infiniteId.value += 1

  chatStore.setChat(userId)

  if (activeChat.value?.chat) activeChat.value.chat = []

  chatStore
    .getChat(userId, {
      per_page: perPage.value,
      chatroom_id: tabIndex.value === 1 ? chatStore.getMemberUserId : null,
    })
    .then(response => {
      activeChat.value = response.data.data

      stateCursor.value = response.data.data.next_cursor

      // Set unseenMsgs to 0
      const contact = chatsContacts.value.find(c => c.id === userId)

      if (contact) contact.unseenMsgs = 0

      // Scroll to bottom
      nextTick(() => { scrollToBottomInChatLog() })
    })

  // if SM device =>  Close Chat & Contacts left sidebar
  // eslint-disable-next-line no-use-before-define
  mqShallShowLeftSidebar.value = false
}

const messageLoading = ref(false)
const sendMessage = () => {
  if (!chatInputMessage.value) return
  const message = chatInputMessage.value
  const payload = {
    mid: uuidv4(),
    member: chatStore.getMemberUserId,
    // eslint-disable-next-line no-use-before-define
    message,
    //
    sender: authStore.user,
    content_type: 'text',
    payload: {
      text: message,
    },
    chatroom_id: tabIndex.value === 1 ? chatStore.getMemberUserId : null,
  }

  chatInputMessage.value = ''

  activeChat.value?.chat.push(payload)

  // Scroll to bottom
  nextTick(() => { scrollToBottomInChatLog() })

  chatStore
    .sendMessage(payload)
    .then(response => {
      //
    })
}

const deleteChat = row => {
  Vue.swal.fire({
    title: '<div class="font-weight-bolder">您確定要刪除此消息嗎？</div>',
    html: '<span class="text-muted">此消息將從我們的平台中永久刪除。如果您的消息已經通過電子郵件或第三方集成（例如 Messenger 或 Instagram）傳遞，則可能無法將其刪除。</span>',
    showCancelButton: true,
    confirmButtonText: '刪除消息',
    cancelButtonText: '取消',
    reverseButtons: true,
    customClass: {
      confirmButton: 'btn btn-danger',
      cancelButton: 'btn btn-flat-secondary',
    }
  }).then(result => {
    if (result.isConfirmed) {
      chatStore
        .removeData(row.id)
        .then(response => {
          const index = activeChat.value?.chat.findIndex(msg => msg.id === row.id)

          activeChat.value?.chat.splice(index, 1)
        })
    }
  })
}

// User Profile Sidebar
// ? Will contain all details of profile user (e.g. settings, about etc.)
const profileUserData = ref({})
// ? Will contain id, name and avatar & status
const profileUserDataMinimal = ref({})

const shallShowUserProfileSidebar = ref(false)
const showUserProfileSidebar = () => {
  chatStore
    .getProfileUser()
    .then(response => {
      profileUserData.value = response.data.data
      shallShowUserProfileSidebar.value = true
    })
}

// Active Chat Contact Details
const shallShowActiveChatContactSidebar = ref(false)

// UI + SM Devices
// Left Sidebar Responsiveness
const { mqShallShowLeftSidebar } = useResponsiveAppLeftSidebarVisibility()
const startConversation = () => {
  if (store.state.app.windowWidth < $themeBreakpoints.lg) {
    mqShallShowLeftSidebar.value = true
  }
}

// Filters
const { resolveAvatarBadgeVariant } = useChat()

onMounted(() => {
  if (echo.connector.pusher.connection.state === 'disconnected') {
    echo.connect()
  } else if (echo.connector.pusher.connection.state === 'connected') {
    connectorLoading.value = false
  }

  // 聊天室連線
  echo.connector.pusher.connection.bind('connected', function () {
    connectorLoading.value = false
  })

  // echo.connector.pusher.connection.bind('disconnected', function () {
  //   console.error('連線中斷')
  // })

  // echo.connector.pusher.connection.bind('connecting', function () {
  //   console.error('正在連線')
  // })

  // echo.connector.pusher.connection.bind('connection_failed', function () {
  //   console.error('連線失敗')
  // })

  if (route.query?.id) openChatOfContact(route.query.id)

  if (route.query?.channel_id && route.query?.platform_user_id) {
    findMemberIdLoading.value = true

    chatStore
      .findMemberId({
        channel_id: route.query.channel_id,
        platform_user_id: route.query.platform_user_id,
      })
      .then(response => {
        const { data } = response.data

        openChatOfContact(data.member_id)
      })
      .catch(error => {
        console.error('查找會員 ID 失敗:', error)
      })
      .finally(() => {
        findMemberIdLoading.value = false
      })
  }
})

watch(() => chatStore.memberUserId, (newVal, oldVal) => {
  // 若有舊的 channel 就離開
  if (oldVal !== null) echo.leave(`my-channel-${oldVal}`)

  // 進入新的 channel
  echo
    // .private(`my-channel-${newVal}`)
    .join(`my-channel-${newVal}`)
    .listen('.my-event', data => {
      const index = activeChat.value?.chat.findIndex(msg => msg.mid === data.message?.mid)

      if (index === -1) activeChat.value?.chat.push(data.message)

      else if (data?.deleted) activeChat.value?.chat.splice(index, 1)

      else activeChat.value?.chat.splice(index, 1, data.message)

      // Scroll to bottom
      nextTick(() => { scrollToBottomInChatLog() })
    })
    .subscribed(() => {
      connectorLoading.value = false

      // Scroll to bottom
      nextTick(() => { scrollToBottomInChatLog() })
    })
    .error(error => {
      connectorLoading.value = true

      Vue.swal.fire({
        title: 'WebSocket 連線錯誤',
        icon: 'error',
      })
    })
})

onUnmounted(() => {
  // 斷開連線
  echo.disconnect()
})
</script>

<style lang="scss">
@import "@core/scss/base/pages/app-chat.scss";
@import "@core/scss/base/pages/app-chat-list.scss";

// 打字框的高度 (因為多了 推播選項 高度會有異動)
// .chat-app-window.backend {
//   .user-chats {
//     position: relative;
//     // height: calc(100% - 65px - 65px - 20px);
//     height: calc(100% - 65px - 65px);
//   }
// }
</style>

<route lang="yaml">
meta:
  contentRenderer: sidebar-left
  contentClass: chat-application
</route>
