<template>
  <component
    :is="tag"
    v-on="$listeners"
  >
    <b-avatar
      size="42"
      :src="user.picture_url"
      :badge="isChatContact"
      class="badge-minimal"
      :badge-variant="resolveAvatarBadgeVariant(user.status)"
      :variant="user.picture_url ? 'transparent' : 'secondary'"
    />
    <div
      style="width: 176px;"
      class="chat-info flex-grow-1"
    >
      <h5 class="mb-0">
        {{ user.display_name || user.name }}
      </h5>
      <p
        v-if="user.last_message"
        class="card-text text-truncate"
      >
        傳送了一則訊息
      </p>
    </div>
    <div
      v-if="isChatContact"
      class="chat-meta d-flex flex-column align-items-end"
    >
      <div
        style="max-width: 100px;"
        class="d-flex align-items-center justify-content-end text-nowrap"
      >
        <AppPlatformIcon
          v-if="user.channel"
          :value="user.channel?.platform"
          size="16"
          variant="transparent"
          class="badge-minimal mr-50"
        />
        <small class="text-truncate">{{ user.channel?.name || 'N/A' }}</small>
      </div>
      <!-- <small v-if="user.last_message" class="float-right mb-25 chat-time">{{ formatDateToMonthShort(user.last_message.time, { hour: 'numeric', minute: 'numeric' }) }}</small> -->
      <small
        v-if="user.last_message"
        class="float-right mb-25 chat-time"
      >
        {{ moment(user.last_message.created_at).fromNow() }}
      </small>
    </div>
  </component>
</template>

<script setup>
import { formatDateToMonthShort } from '@core/utils/filter'
import AppPlatformIcon from '@/components/app-platform/AppPlatformIcon.vue'
import useChat from './useChat'
import moment from 'moment'

// ------------------------------------------------
const props = defineProps({
  tag: {
    type: String,
    default: 'div',
  },
  user: {
    type: Object,
    required: true,
  },
  isChatContact: {
    type: Boolean,
    dedfault: false,
  },
})

const { resolveAvatarBadgeVariant } = useChat()

const formatDateShort = valueTime => {
  if (valueTime) {
    const diffTime = Math.abs(new Date().getTime() - new Date(valueTime).getTime())
    try {
      const date = new Date(valueTime)
      const y = date.getFullYear()
      const monthVal = (date.getMonth() + 1).toString()
      const m = monthVal.padStart(2, '0')
      const dateVal = date.getDate().toString()
      const d = dateVal.padStart(2, '0')
      const hoursVal = date.getHours().toString()
      const h = hoursVal.padStart(2, '0')
      const minuteVal = date.getMinutes().toString()
      const minute = minuteVal.padStart(2, '0')
      const secondVal = date.getSeconds().toString()
      const second = secondVal.padStart(2, '0')

      if (diffTime > 7 * 24 * 3600 * 1000) {
        return `${y}/${m}/${d}`
      }

      if (diffTime < 7 * 24 * 3600 * 1000 && diffTime > 24 * 3600 * 1000) {
        // 一周內
        return `${m}/${d}`
      }

      if (diffTime < 24 * 3600 * 1000 && diffTime > 3600 * 1000) {
        // 一天之內
        return `${h}:${minute}`
      }

      if (diffTime < 3600 * 1000 && diffTime > 0) {
        // 一小時之內
        const dayNum = Math.floor(diffTime / (60 * 1000))
        return `${dayNum}分鐘前`
      }
    } catch {
      return diffTime
    }
  }
  return null
}
</script>

<style>
</style>
