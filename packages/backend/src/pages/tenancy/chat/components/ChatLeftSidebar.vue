<template>
  <div class="sidebar-left">
    <div class="sidebar">

      <!-- Logged In User Profile Sidebar -->
      <user-profile-sidebar
        :shall-show-user-profile-sidebar="shallShowUserProfileSidebar"
        :profile-user-data="profileUserData"
        @close-sidebar="$emit('update:shall-show-user-profile-sidebar', false)"
      />

      <!-- Sidebar Content -->
      <div
        class="sidebar-content card"
        :class="{'show': mqShallShowLeftSidebar}"
      >

        <!-- Sidebar close icon -->
        <span class="sidebar-close-icon">
          <feather-icon
            icon="XIcon"
            size="16"
            @click="$emit('update:mq-shall-show-left-sidebar', false)"
          />
        </span>

        <!-- Header -->
        <div class="chat-fixed-search">
          <div class="d-flex align-items-center w-100">
            <div class="sidebar-profile-toggle">
              <b-avatar
                size="42"
                class="cursor-pointer badge-minimal avatar-border-2"
                :src="profileUserMinimalData.picture_url"
                :variant="profileUserMinimalData.picture_url ? 'transparent' : 'secondary'"
                badge
                badge-variant="success"
                @click.native="$emit('show-user-profile')"
              />
            </div>
            <!-- Search -->
            <b-input-group class="input-group-merge ml-1 w-100 round">
              <b-input-group-prepend is-text>
                <feather-icon
                  icon="SearchIcon"
                  class="text-muted"
                />
              </b-input-group-prepend>
              <b-form-input
                v-model="searchQuery"
                placeholder="搜尋會員名稱..."
              />
            </b-input-group>
          </div>
        </div>

        <!-- ScrollArea: Chat & Contacts -->
        <vue-perfect-scrollbar
          :settings="perfectScrollbarSettings"
          class="chat-user-list-wrapper list-group scroll-area"
        >
          <!-- Chats Title -->
          <div class="d-flex align-items-center justify-content-between">
            <h4 class="chat-list-title">
              聊天室
            </h4>

            <feather-icon
              icon="RotateCwIcon"
              size="14"
              class="mt-2 mr-2 cursor-pointer"
              @click="$emit('refresh')"
            />
          </div>

          <!-- Chats -->
          <ul class="chat-users-list chat-list media-list">
            <b-overlay :show="loading">
              <chat-contact
                v-for="contact in filteredChatsContacts"
                :key="contact.id"
                :user="contact"
                tag="li"
                :class="{'active': activeChatContactId === contact.id}"
                is-chat-contact
                @click="$emit('open-chat', contact.id)"
              />
            </b-overlay>
          </ul>

          <!-- Contacts Title -->
          <!-- <h4 class="chat-list-title">
            Contacts
          </h4> -->

          <!-- Contacts -->
          <!-- <ul class="chat-users-list contact-list media-list">
            <chat-contact
              v-for="contact in filteredContacts"
              :key="contact.id"
              :user="contact"
              tag="li"
              @click="$emit('open-chat', contact.id)"
            />
          </ul> -->
        </vue-perfect-scrollbar>
      </div>

    </div>
  </div>
</template>

<script setup>
import { ref, computed } from 'vue'
import VuePerfectScrollbar from 'vue-perfect-scrollbar'
import ChatContact from './ChatContact.vue'
import UserProfileSidebar from './UserProfileSidebar.vue'

// ------------------------------------------------
const props = defineProps({
  loading: {
    type: Boolean,
    required: true,
  },
  chatsContacts: {
    type: Array,
    required: true,
  },
  // contacts: {
  //   type: Array,
  //   required: true,
  // },
  shallShowUserProfileSidebar: {
    type: Boolean,
    required: true,
  },
  profileUserData: {
    type: Object,
    required: true,
  },
  profileUserMinimalData: {
    type: Object,
    required: true,
  },
  activeChatContactId: {
    type: [Number, String],
    default: null,
  },
  mqShallShowLeftSidebar: {
    type: Boolean,
    required: true,
  },
})

const perfectScrollbarSettings = {
  maxScrollbarLength: 150,
}

// Search Query
const searchQuery = ref('')

const searchFilterFunction = contact => (contact.display_name || contact.name || '').toLowerCase().includes(searchQuery.value.toLowerCase())
const filteredChatsContacts = computed(() => props.chatsContacts.filter(searchFilterFunction))
</script>
