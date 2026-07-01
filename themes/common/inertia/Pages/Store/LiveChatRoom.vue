<template>
  <b-overlay
    :show="!isConnected || !isSubscribed || isError"
    rounded="sm"
    class="flex flex-col h-screen-safe"
  >
    <template #overlay>
      <div
        v-if="isError"
        class="text-center"
      >
        <b-icon
          icon="exclamation-triangle-fill"
          font-scale="3"
          variant="danger"
        />
        <p>連線錯誤，請嘗試重新連線。</p>
        <b-button
          variant="primary"
          size="sm"
          @click="reconnectEcho"
        >
          重新連線
        </b-button>
      </div>

      <div
        v-else
        class="text-center"
      >
        <b-icon
          icon="stopwatch"
          font-scale="3"
          animation="cylon"
        />
        <p id="cancel-label">
          連線中...
        </p>
      </div>
    </template>

    <div class="p-2 px-3 flex items-center justify-between border-solid border-b-2 bg-white">
      <div class="flex items-center text-sm">
        <b-icon
          icon="chevron-left"
          class="text-zinc-500 cursor-pointer mr-2"
          @click="useRouter.visit($route('store.livechat.index', $route().params?.tenant))"
        />
        <b-avatar
          :src="customer.picture_url"
          badge
          size="30"
          :badge-variant="onlineUsers.some(user => user.id === customer.id) ? 'success' : 'danger'"
          badge-offset="-0.5em"
          class="mr-1"
        />
        <span class="ml-1">與 <b>{{ customer?.display_name || customer?.name }}</b> 對話</span>
      </div>

      <b-icon
        icon="gear"
        class="text-zinc-500 cursor-pointer"
        @click="handleClick(customer)"
      />

      <b-sidebar
        v-model="isHandlerSidebar"
        right
        backdrop
        shadow
        body-class="px-3"
      >
        <MemberShow
          v-if="editCcustomer"
          :value="editCcustomer"
          :loading="loadingSidebar"
          @loading="val => loadingSidebar"
          @close="isHandlerSidebar = false"
        />
      </b-sidebar>
    </div>

    <b-tabs
      v-model="tabIndex"
      fill
      small
    >
      <b-tab @click="$emit('reset')">
        <template #title>
          <!-- <feather-icon icon="HomeIcon" /> -->
          <span>主聊天室</span>
          <b-badge
            v-if="customer.main_unread_count"
            pill
            variant="danger"
            class="ml-1"
          >
            {{ customer.main_unread_count }}
          </b-badge>
        </template>
      </b-tab>

      <b-tab @click="$emit('reset')">
        <template #title>
          <!-- <feather-icon icon="HomeIcon" /> -->
          <span>即時客服聊天室</span>
          <b-badge
            v-if="customer.live_unread_count"
            pill
            variant="danger"
            class="ml-1"
          >
            {{ customer.live_unread_count }}
          </b-badge>
        </template>
      </b-tab>
    </b-tabs>

    <AppChat
      ref="refChatMessage"
      :user="customer"
      :messages="stateChatMessages"
      :direction="message => message.sender_type?.includes('App\\Models\\BotMember') ? 'left' : 'right'"
      @infinite="chatOnPullingDown"
      @submit="sendMessage"
    />
  </b-overlay>
</template>

<script setup>
import Vue, { ref, computed, watch, nextTick, onMounted, onUnmounted, onBeforeUnmount } from 'vue'
import AppChat from '@inertia/components/app-chat/AppChat.vue'
import MemberShow from './Chat/MemberShow.vue'
import { router as useRouter } from '@inertiajs/vue2'
import { v4 as uuidv4 } from 'uuid'
import echo from '@inertia/echo'

//
const props = defineProps({
  pageTitle: String,
  customer: Object,
  tags: Array,
  value: Object,
  // Share Data
  auth: Object,
  tenant: Object,
})

// DOM Element (Ref)
const refChatMessage = ref(null)

// 是否連接到伺服器
const isConnected = ref(false)

// 是否訂閱頻道
const isSubscribed = ref(false)

// 是否發生錯誤
const isError = ref(false)

// 在線用戶
const onlineUsers = ref([])

// 聊天記錄
const stateChatMessages = ref(props.value.data)

// 下一頁游標
const stateCursor = ref(props.value.next_cursor)

// Tab 頁籤
const tabIndex = ref(new URL(location.href).searchParams.get('chatroom_id') ? 1 : 0)

//
const loadingSidebar = ref(false)

//
const isHandlerSidebar = ref(false)

//
const editCcustomer = ref(null)

// 編輯觸發點擊
const handleClick = data => {
  isHandlerSidebar.value = true

  editCcustomer.value = JSON.parse(JSON.stringify(data))
}

// 重新載入
const reload = () => {
  useRouter.reload({
    replace: true,
    data: {
      chatroom_id: tabIndex.value === 1 ? props.customer.id : null,
    },
    onSuccess: (page) => {
      const { value } = page.props

      stateCursor.value = value.next_cursor

      stateChatMessages.value = value.data

      nextTick(() => refChatMessage.value.scrollToBottomInChatLog())
    },
  })
}

// 監聽 Tab 頁籤變化
watch(tabIndex, () => {
  stateChatMessages.value = []

  reload()
})

// 下拉加載
const chatOnPullingDown = $state => {
  if (!stateCursor.value) {
    $state.complete()

    return
  }

  // 加載更多聊天記錄
  window.axios
    .get(`${props.value.path}?cursor=${stateCursor.value}&chatroom_id=${tabIndex.value === 1 ? 'live' : 'null'}`)
    .then(response => {
      const { data, next_cursor } = response.data.data

      if (data.length) {
        stateCursor.value = next_cursor

        stateChatMessages.value.push(...data)

        $state.loaded()
      } else {
        $state.complete()
      }
    })
    .catch(error => {
      $state.complete()
    })
}

// 發送訊息
const sendMessage = message => {
  const data = {
    // 請求參數
    mid: uuidv4(),
    chatroom_id: tabIndex.value === 0 ? null : props.customer?.id,
    content_type: null,
    created_at: new Date().toISOString(),
    payload: null,
    // 提前先設定好 sender 與 direction
    sender: props.auth.team_user,
    // _method: 'post',
  }

  if (message.type === 'text') {
    data.content_type = 'text'
    data.payload = { type: 'text', text: message.text }
  } else if (message.type === 'image') {
    data.content_type = 'image'
    data.payload = { type: 'image', file: message.file, url: message.base64 }
  }

  // Add to chat messages
  stateChatMessages.value.push(data)

  // Scroll to bottom
  nextTick(() => refChatMessage.value.scrollToBottomInChatLog())

  // 發送訊息
  window.axios
    .postForm(props.value.path, data)
    .then(response => {
      // 發送訊息成功
    })
    .catch(error => {
      // 發送訊息失敗
      Vue.swal.fire({
        title: '發送訊息錯誤',
        icon: 'error',
      })
    })
}

// 訂閱頻道
const subscribeToChannel = () => {
  // 進入新的 channel
  window.Echo
    .join(`my-channel-${props.customer?.id}`)
    .here((users) => {
      onlineUsers.value = users
    })
    .joining((user) => {
      onlineUsers.value.push(user)
    })
    .leaving((user) => {
      onlineUsers.value = onlineUsers.value.filter(u => u.id !== user.id)
    })
    // .private(`my-channel-${props.customer?.id}`)
    .listen('.my-event', data => {
      if (data.message?.source_type !== (tabIndex.value === 1 ? 'LIVE_CHATROOM' : 'MAIN_WEBHOOK')) return

      const index = stateChatMessages.value.findIndex(msg => msg.mid === data.message?.mid)

      if (index === -1) stateChatMessages.value.push(data.message)

      else stateChatMessages.value.splice(index, 1, data.message)

      // Scroll to bottom
      nextTick(() => refChatMessage.value.scrollToBottomInChatLog())
    })
    .subscribed(() => {
      isSubscribed.value = true

      // Scroll to bottom
      nextTick(() => refChatMessage.value.scrollToBottomInChatLog())
    })
    .error(error => {
      isSubscribed.value = false

      isError.value = true

      console.error(error)

      // Vue.swal.fire({
      //   title: 'WebSocket 連線錯誤',
      //   icon: 'error',
      // })
    })
}

// 斷開 Echo 連接
const disconnectEcho = () => {
  // 离开所有频道
  window.Echo.leave(`my-channel-${props.customer?.id}`)

  // 断开 Pusher 连接
  if (window.Echo.connector && window.Echo.connector.pusher) {
    window.Echo.connector.pusher.disconnect()
  }
}

// 重新連接 Echo
const reconnectEcho = () => {
  isError.value = false

  disconnectEcho()

  // 重新初始化 Echo 并重新订阅频道
  echo.init(props.tenant).then(() => {
    window.Echo.connector.pusher.connection.bind('state_change', states => {
      isConnected.value = states.current === 'connected'
    })

    subscribeToChannel()
  })
}

// 組建掛載時初始化連接
onMounted(() => {
  echo.init(props.tenant).then(() => {
    window.Echo.connector.pusher.connection.bind('state_change', states => {
      isConnected.value = states.current === 'connected'
    })

    subscribeToChannel()
  })
})

// 組建卸載時斷開連接
onBeforeUnmount(() => {
  disconnectEcho()
})
</script>
