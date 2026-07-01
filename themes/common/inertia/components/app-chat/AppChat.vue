<template>
  <div class="flex flex-col flex-1 justify-between min-h-0 h-screen">
    <!-- Chat Log -->
    <div
      ref="refAreaScroll"
      class="overflow-y-auto overflow-x-hidden"
    >
      <infinite-loading
        ref="infiniteLoadingCom"
        direction="top"
        spinner="bubbles"
        :distance="10"
        @infinite="emit('infinite', $event)"
      >
        <template #no-more>
          <span class="cursor-default">無更多資料</span>
        </template>

        <template #no-results>
          <span class="cursor-default">無更多資料</span>
        </template>

        <template #no-error>
          <span class="cursor-default">發生錯誤，請重整重試一次</span>
        </template>
      </infinite-loading>

      <div
        v-for="(msg, index) in formattedChatData"
        :key="`msg-${index}`"
      >
        <AppDate
          v-if="msg.type === 'title'"
          :value="msg.created_at"
        />

        <AppTitle
          v-else-if="msg.type === 'follow' || msg.type === 'unfollow'"
          :value="msg.type === 'follow' && '用戶已追隨此對話' || msg.type === 'unfollow' && '用戶已封鎖此對話'"
        />

        <AppMessage
          v-else
          :loading="!Boolean(msg.updated_at)"
          :message-type="msg.type"
          :source-type="msg.source_type"
          :sender="msg?.sender"
          :time="msg.created_at"
          :value="msg?.payload"
          :direction="direction(msg)"
          class="px-2.5"
        />
      </div>
    </div>

    <!-- User Input -->
    <div class="mt-1 relative bg-[#fff] before:flex before:bg-[#000a3a0d] before:h-[2px]">
      <div class="flex items-stretch w-full p-2.5 mt-auto">
        <div
          class="self-center mr-2"
          @click="refFileInput.click()"
        >
          <b-icon
            icon="image"
            class="h-[16px] w-[16px] cursor-pointer text-zinc-700"
          />
          <input
            ref="refFileInput"
            type="file"
            accept="image/*"
            class="hidden"
            @change="handleFileChange"
          />
        </div>

        <TextareaAutosize
          v-model="chatInputMessage"
          placeholder="輸入訊息......"
          :minHeight="20"
          :maxHeight="130"
          rows="1"
          class="py-2 px-2.5 outline-none w-full bg-[#edeef1] rounded-2xl text-xs"
          @keydown="handleKeyDown"
          @compositionstart="isComposing = true"
          @compositionend="isComposing = false"
        />

        <div
          class="flex items-center justify-center self-end h-[30px] w-[30px]"
          @click="onSubmit"
        >
          <svg
            transform="rotate(45)"
            xmlns="http://www.w3.org/2000/svg"
            width="18px"
            height="18px"
            viewBox="0 0 24 24"
            fill="none"
            stroke="currentColor"
            stroke-width="2"
            stroke-linecap="round"
            stroke-linejoin="round"
            class="cursor-pointer text-zinc-700"
          >
            <line
              x1="22"
              y1="2"
              x2="11"
              y2="13"
            ></line>
            <polygon points="22 2 15 22 11 13 2 9 22 2"></polygon>
          </svg>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, computed, watch } from 'vue'
import AppDate from './message/AppDate.vue'
import AppTitle from './message/AppTitle.vue'
import AppMessage from './message/AppMessage.vue'
import TextareaAutosize from '@inertia/components/TextareaAutosize.vue'
import InfiniteLoading from 'vue-infinite-loading'
import imageCompression from 'browser-image-compression'
import moment from 'moment'

// ------------------------------------------------
const props = defineProps({
  loading: Boolean,
  title: String,
  user: Object,
  messages: {
    type: Array,
    required: true,
  },
  direction: Function,
})

// ------------------------------------------------
const emit = defineEmits({
  infinite: null,
  submit: null,
  loading: null,
})

// DOM Element (Ref)
const refAreaScroll = ref(null)
const refFileInput = ref(null)

// 資料定義
const isComposing = ref(false)
const chatInputMessage = ref('')

// 格式化聊天記錄
const formattedChatData = computed(() => {
  const messages = props.messages
    .sort((a, b) => moment(a.created_at).valueOf() - moment(b.created_at).valueOf())
    .sort((a, b) => a.id - b.id)

  const transformedMessages = []

  let lastDate = null

  messages.forEach((cur) => {
    const curDate = moment(cur.created_at).format('YYYY-MM-DD')

    // 如果日期變化，插入標題
    if (curDate !== lastDate) {
      transformedMessages.push({ type: 'title', created_at: curDate })
      lastDate = curDate
    }

    // 插入當前訊息
    transformedMessages.push({ type: cur.content_type, ...cur })
  })

  return transformedMessages
})

const handleKeyDown = e => {
  // 只處理 Enter 鍵、且不在中文輸入法狀態下
  if (e.key !== 'Enter' || isComposing.value) return

  if (e.altKey) {
    // 按下 Alt + Enter 時插入換行符號
    message.value += '\n'
    e.preventDefault()
  } else {
    // 按下 Enter 時提交訊息
    e.preventDefault()
    onSubmit()
  }
}

const handleFileChange = e => {
  emit('loading', true)

  const files = Array.from(e.target.files)

  files.forEach(file => {
    if (file && file.type.startsWith('image/')) {
      imageCompression(file, { maxSizeMB: 1, maxWidthOrHeight: 1024 })
        .then(compressedFile => {
          const reader = new FileReader()
          reader.readAsDataURL(compressedFile)
          reader.onload = e => emit('submit', { type: 'image', file: compressedFile, base64: e.target.result })
        })
        .finally(() => emit('loading', false))
    }
  })

  refFileInput.value.value = null
}

const onSubmit = () => {
  if (!chatInputMessage.value) return

  emit('submit', { type: 'text', text: chatInputMessage.value })

  chatInputMessage.value = ''
}

// Scroll to Bottom ChatLog
const scrollToBottomInChatLog = () => {
  const scrollEl = refAreaScroll.value?.$el || refAreaScroll.value
  scrollEl.scrollTop = scrollEl.scrollHeight
}

// 讓外部可以取得屬性, 預設不會暴露
defineExpose({
  scrollToBottomInChatLog,
})
</script>
