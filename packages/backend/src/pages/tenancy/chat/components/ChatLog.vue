<template>
  <div class="chats">
    <div
      v-for="(msgGrp, index) in formattedChatData.formattedChatLog"
      :key="`${msgGrp?.senderId}-${index}`"
      class="chat"
      :class="{ 'chat-left': isMemberService(msgGrp.senderType) }"
    >
      <div class="chat-avatar">
        <b-avatar
          v-if="msgGrp.senderType !== null"
          size="36"
          class="avatar-border-2 box-shadow-1"
          :variant="(isMemberService(msgGrp.senderType) ? msgGrp.avatar : profileUserAvatar) ? `transparent` : 'secondary'"
          :src="isMemberService(msgGrp.senderType) ? msgGrp.avatar : profileUserAvatar"
          :text="avatarText(isMemberService(msgGrp.senderType) ? (formattedChatData.contact?.display_name || formattedChatData.contact?.name) : profileUserMinimalData.name)"
        />
        <b-avatar
          v-else
          v-b-tooltip.hover.top="`系統回覆`"
          size="36"
          class="avatar-border-2 box-shadow-1"
          icon="SettingsIcon"
        >
          <feather-icon icon="SettingsIcon" />
        </b-avatar>
      </div>
      <div class="chat-body">
        <div
          v-for="(msgData, index) in msgGrp.messages"
          :key="index"
        >
          <p
            v-if="msgData.content_type === 'text'"
            :style="(msgData.error || msgData.status !== 'sent') && 'opacity: 0.3;'"
            class="chat-content"
          >
            {{ msgData.payload.text }}
          </p>
          <div
            v-else-if="msgData.content_type === 'image'"
            class="chat-content-base"
          >
            <b-link
              v-if="msgData.payload.url"
              :href="msgData.payload.url"
              target="_blank"
            >
              <b-img
                :src="msgData.payload.url"
                width="200"
              />
            </b-link>
            <b-icon
              v-else
              class="chat-content-base"
              icon="image"
              font-scale="2.5"
            />
          </div>
          <div
            v-else-if="msgData.content_type === 'video'"
            class="chat-content-base"
          >
            <video
              controls
              style="max-height: 200px;"
            >
              <source :src="msgData.payload.url">
            </video>
          </div>
          <div
            v-else-if="msgData.content_type === 'file'"
            class="chat-content d-flex align-items-center"
          >
            <feather-icon
              icon="PaperclipIcon"
              size="14"
            />
            <span class="mx-25">{{ msgData.payload.filename }}</span>
            <b-link
              :href="msgData.payload.url"
              target="_blank"
            >
              <feather-icon
                icon="DownloadIcon"
                size="14"
              />
            </b-link>
          </div>
          <div
            v-else
            class="chat-content-base"
          >
            <b-icon
              v-b-tooltip.hover.top="`未知的訊息-${msgData.content_type}`"
              icon="question-circle-fill"
              font-scale="2.5"
            />
          </div>
          <b-dropdown
            text="Primary"
            variant="transparent"
            no-caret
            class="chat-action-icon"
          >
            <template #button-content>
              <feather-icon icon="MoreVerticalIcon" />
            </template>

            <b-button
              variant="flat-danger"
              class="w-100 text-left"
              size="sm"
              @click="$emit('delete-chat', msgData)"
            >
              <feather-icon icon="Trash2Icon" />
              刪除
            </b-button>
          </b-dropdown>

          <div class="d-flex align-items-center justify-content-center chat-content-span">
            <feather-icon
              v-if="!msgData.status"
              v-b-tooltip.hover.top="'傳送中..'"
              icon="ArrowUpLeftIcon"
              size="14"
              class="cursor-pointer mr-25 text-secondary"
            />
            <feather-icon
              v-else-if="msgData.error"
              v-b-tooltip.hover.top="msgData.error"
              icon="XCircleIcon"
              size="14"
              class="cursor-pointer mr-25 text-danger"
            />
            <feather-icon
              v-else-if="msgData.status !== 'sent'"
              v-b-tooltip.hover.top="'未傳送成功'"
              icon="AlertTriangleIcon"
              size="14"
              class="cursor-pointer mr-25 text-warning"
            />
            <span>{{ moment(msgData.created_at).format('A HH:mm') }}</span>
            <AppPlatformIcon
              v-if="msgData.source_type === 'MAIN_WEBHOOK'"
              :value="channelPlatform"
              size="12"
              class="platform-icon ml-25"
            />
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { computed } from 'vue'
import AppPlatformIcon from '@/components/app-platform/AppPlatformIcon.vue'
// filter
import { avatarText } from '@core/utils/filter'
import moment from 'moment'

// ------------------------------------------------
const props = defineProps({
  chatData: {
    type: Object,
    required: true,
  },
  profileUserAvatar: {
    type: String,
    required: true,
  },
  profileUserMinimalData: {
    type: Object,
    required: true,
  },
})

const isMemberService = senderType => senderType?.includes('App\\Models\\BotMember')

const channelPlatform = computed(() => props.chatData.contact?.channel?.platform)

const formattedChatData = computed(() => {
  const contact = {
    id: props.chatData?.contact.id,
    avatar: props.chatData?.contact?.picture_url,
  }

  let chatLog = []
  if (props.chatData.chat) {
    chatLog = props.chatData.chat
  }

  const formattedChatLog = []
  let chatMessageSourceType = chatLog[0]?.source_type
  let chatMessageSenderType = chatLog[0]?.sender_type
  let chatMessageSenderId = chatLog[0]?.sender_id
  let msgGroup = {
    sourceType: chatMessageSourceType,
    senderType: chatMessageSenderType,
    senderId: chatMessageSenderId,
    avatar: chatLog[0]?.sender?.picture_url,
    messages: [],
  }

  chatLog.forEach((msg, index) => {
    if (chatMessageSenderId === msg.sender_id && chatMessageSenderType === msg.sender_type) {
      msgGroup.messages.push(msg)
    } else {
      chatMessageSourceType = msg.source_type
      chatMessageSenderType = msg.sender_type
      chatMessageSenderId = msg.sender_id
      formattedChatLog.push(msgGroup)
      msgGroup = {
        sourceType: chatMessageSourceType,
        senderType: msg.sender_type,
        senderId: msg.sender_id,
        avatar: msg.sender?.picture_url,
        messages: [msg],
      }
    }
    if (index === chatLog.length - 1) formattedChatLog.push(msgGroup)
  })

  return {
    formattedChatLog,
    contact,
    profileUserAvatar: props.profileUserAvatar,
  }
})
</script>

<style lang="scss" scoped>
.chat-body {
  .chat-action-icon {
    float: right;
  }
  .chat-content-base {
    float: right;
    clear: both;
    margin: 0 1rem 10px 0;
  }
  .chat-content-span {
    float: right;
    margin: -10px 1rem 10px 0;
    clear: both;
    background: none;
  }
  .chat-content-translate {
    float: right;
    margin: 0 1rem 2px 0;
    clear: both;
    background: none;
    font-size: 0.5rem !important;
  }
  .platform-icon {
    float: left;
    margin-top: -1px;
  }
}

.chat-left {
  .chat-body {
    .chat-action-icon {
      float: left;
    }
    .chat-content-base {
      float: left;
      margin: 0 0 10px 1rem;
    }
    .chat-content-span {
      float: left;
      margin: -10px 0 10px 1rem;
      background: none;
    }
    .chat-content-translate {
      float: left;
      margin: 0 0 2px 1rem;
      background: none;
      font-size: 0.5rem !important;
    }
  }
  .platform-icon {
    float: right;
  }
}
</style>
