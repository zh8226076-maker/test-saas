<template>
  <div>
    <div class="sticky top-0 z-10">
      <b-nav
        align="center"
        class="bg-white"
      >
        <b-nav-item
          @click="refModal.show()"
          class="flex items-center justify-center"
        >
          <span v-if="filterDescriptions.team_user_id">{{ filterDescriptions.team_user_id }}</span>
          <span v-else-if="filterDescriptions.channel_id">{{ filterDescriptions.channel_id }}</span>
          <span v-else><b>全部</b></span>
          <b-icon
            icon="caret-down-fill"
            font-scale="1"
            scale="0.75"
          />
        </b-nav-item>
      </b-nav>

      <div class="p-3 space-y-2 bg-gray-100 z-10">
        <input
          v-model="filters.search_query"
          type="text"
          placeholder="搜尋"
          class="block w-full px-4 py-2 text-base border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500"
        />

        <select
          v-model="filters.team_user_id"
          class="block w-full pl-3 pr-10 py-2 text-base border-gray-300 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 rounded-md"
        >
          <option
            disabled
            value=""
          >
            選擇團隊成員
          </option>
          <option
            v-for="(teamUser, index) in teamUsers"
            :key="`teamUser-${index}`"
            :value="teamUser.id"
          >
            {{ teamUser.name }}
          </option>
        </select>

        <div
          v-if="Object.values(filterDescriptions).filter(Boolean).length > 0"
          class="p-2 text-sm text-blue-700 bg-blue-100 border-l-4 border-blue-500 rounded relative"
        >
          已應用篩選條件：{{ Object.values(filterDescriptions).filter(Boolean).join(', ') }}
          <button
            @click="clearAllFilters"
            class="absolute right-2 top-2 text-blue-700 hover:text-blue-900"
          >
            <svg
              xmlns="http://www.w3.org/2000/svg"
              class="h-4 w-4"
              fill="none"
              viewBox="0 0 24 24"
              stroke="currentColor"
              stroke-width="2"
            >
              <path
                stroke-linecap="round"
                stroke-linejoin="round"
                d="M6 18L18 6M6 6l12 12"
              />
            </svg>
          </button>
        </div>
      </div>
    </div>

    <ul>
      <li
        v-if="!filteredMembers.length"
        class="flex justify-center items-center p-4"
      >
        <p class="text-center text-gray-500">
          搜尋無結果
        </p>
      </li>

      <li
        v-else
        v-for="(user, index) in filteredMembers"
        :key="index"
        style="padding: .786rem 1.286rem;"
        class="flex items-center hover:bg-white/40 hover:shadow-md cursor-pointer transition duration-700"
        @click="useRouter.visit(`${value.path}/${user.id}?chatroom_id=${user.id}`)"
      >
        <b-avatar
          size="55"
          :src="user.picture_url"
          :badge="true"
          :badge-variant="'transparent'"
          :badge-offset="`-0.5em`"
          :variant="user.picture_url ? 'transparent' : 'secondary'"
          class="badge-minimal"
        >
          <template #badge>
            <b-avatar
              v-if="user.attribution_user"
              size="22"
              :src="user.attribution_user?.picture_url"
              :text="user.attribution_user?.name?.charAt(0)"
              variant="secondary"
            />
          </template>
        </b-avatar>

        <div
          style="padding: 0 .75rem;"
          class="flex-grow flex flex-col min-w-0"
        >
          <h5 class="text-truncate mb-0 text-base text-slate-600">
            {{ user.display_name || user.name }}
          </h5>
          <p
            v-if="user.last_message"
            class="text-truncate mb-0 text-xs text-gray-400"
          >
            傳送了一則訊息
          </p>
          <p
            v-if="user.channel"
            class="text-truncate mb-0 text-xs text-gray-400/50"
          >
            <AppPlatformIcon
              :value="user.channel?.platform"
              size="12"
              variant="transparent"
              class="mr-1"
            />
            <small class="text-truncate">{{ user.channel?.name || 'N/A' }}</small>
          </p>
        </div>
        <div
          v-if="user.last_message"
          class="d-flex flex-column align-items-end text-nowrap self-start"
        >
          <small class="float-right text-gray-400/50">
            {{ moment(user.last_message.created_at).fromNow() }}
          </small>
          <b-badge
            v-if="user.unread_messages_count"
            pill
            variant="danger"
            class="float-right mt-1"
          >
            {{ user.unread_messages_count }}
          </b-badge>
        </div>
      </li>

      <infinite-loading
        ref="refInfiniteLoading"
        :distance="10"
        @infinite="loadMore"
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
    </ul>

    <b-modal
      ref="refModal"
      centered
      hide-footer
      hide-header
    >
      <ul>
        <b-dropdown-item-button @click="clearAllFilters">
          <b>全部</b>
          <b-icon
            v-if="!Object.values({ channel_id:filters?.channel_id, team_user_id:filters?.team_user_id }).filter(Boolean).length"
            icon="check"
            aria-hidden="true"
            class="text-green-500 float-right"
          />
        </b-dropdown-item-button>

        <b-dropdown-divider></b-dropdown-divider>

        <template v-if="channels.length > 1">
          <b-dropdown-header>平台</b-dropdown-header>

          <b-dropdown-item-button
            v-for="(channel, index) in channels"
            :key="`channel-${index}`"
            class="flex justify-center items-center py-0.5 w-100"
            @click="setFilter('channel_id', channel.id)"
          >
            <span>{{ channel.name }}</span>
            <AppPlatformIcon
              :value="channel.platform"
              size="16"
              variant="transparent"
              class="ml-1"
            />
            <b-icon
              v-if="filters?.channel_id === channel.id"
              icon="check"
              aria-hidden="true"
              class="text-green-500 float-right"
            />
          </b-dropdown-item-button>
        </template>

        <b-dropdown-divider></b-dropdown-divider>

        <template v-if="teamUsers.length > 1">
          <b-dropdown-header>指派專員</b-dropdown-header>

          <b-dropdown-item-button
            v-for="(teamUser, index) in teamUsers"
            :key="`teamUser-${index}`"
            class="flex justify-center items-center py-0.5"
            @click="setFilter('team_user_id', teamUser.id)"
          >
            <span>{{ teamUser.name }}</span>
            <b-icon
              v-if="filters?.team_user_id === teamUser.id"
              icon="check"
              aria-hidden="true"
              class="text-green-500 float-right"
            />
          </b-dropdown-item-button>
        </template>
      </ul>
    </b-modal>
  </div>
</template>

<script setup>
import { ref, reactive, computed, watch } from 'vue'
import { router as useRouter } from '@inertiajs/vue2'
import WithStoreFooter from '@inertia/Layout/WithStoreFooter.vue'
import AppPlatformIcon from '@inertia/components/app-platform/AppPlatformIcon.vue'
import InfiniteLoading from 'vue-infinite-loading'
import moment from 'moment'

//
const props = defineProps({
  attributes: null,
  teamUsers: Array,
  channels: Array,
  value: Object,
})

// state (Members)
const stateMembers = ref(props.value.data)
const stateCursor = ref(props.value.next_cursor)

// DOM Element (Ref)
const refInfiniteLoading = ref(null)
const refModal = ref(null)

// 篩選條件
const filters = reactive({
  search_query: '',
  team_user_id: props.attributes?.team_user_id || '',
  channel_id: props.attributes?.channel_id || '',
})

// 篩選條件描述
const filterDescriptions = computed(() => Object.fromEntries(Object.entries(filters || {}).map(([key, value]) => {
  if (key === 'team_user_id') return [key, props.teamUsers.find(f => f.id === value)?.name]
  else if (key === 'channel_id') return [key, props.channels.find(f => f.id === value)?.name]
  return [key, value]
})))

const setFilter = (key, value) => {
  if (key === 'team_user_id') {
    filters.channel_id = ''
  } else if (key === 'channel_id') {
    filters.team_user_id = ''
  }
  filters[key] = value

  console.log(filters);

  visit()
}

const visit = () => {
  refModal.value.hide()

  useRouter.reload({
    replace: true,
    only: ['value'],
    data: filters,
    onSuccess: page => {
      const { value } = page.props

      stateMembers.value = value.data

      stateCursor.value = value.next_cursor

      refInfiniteLoading.value.stateChanger.reset()
    },
  })
}

// 清除所有篩選條件
const clearAllFilters = () => {
  filters.search_query = ''
  filters.team_user_id = ''
  filters.channel_id = ''

  visit({})
}

// 篩選後的成員
const filteredMembers = computed(() => stateMembers.value.filter(member => (member.display_name || member.name || '').toLowerCase().includes(filters?.search_query?.toLowerCase() || '')))

// 載入更多
const loadMore = $state => {
  if (!stateCursor.value) {
    $state.complete()

    return
  }

  axios
    .get(`${props.value.path}?cursor=${stateCursor.value}`)
    .then(response => {
      const { data, next_cursor } = response.data.data

      if (data.length) {
        stateCursor.value = next_cursor

        stateMembers.value.push(...data)

        $state.loaded()
      } else {
        $state.complete()
      }
    })
    .catch(() => {
      $state.complete()
    })
}

defineOptions({ layout: WithStoreFooter })
</script>

<style>
</style>
