import axios from '@axios'
import { defineStore } from 'pinia'

export const useChatStore = defineStore('ChatStore', {
  state: () => ({
    memberUserId: null,
  }),
  getters: {
    getMemberUserId: state => state.memberUserId,
  },
  actions: {
    // 獲取聊天列表和聯繫人
    fetchChatsAndContacts(params, headers) {
      return new Promise((resolve, reject) => {
        axios
          .get(`/api/backend/chats`, { params, headers })
          .then(response => resolve(response))
          .catch(error => reject(error))
      })
    },
    // 獲取用戶信息
    getProfileUser(params, headers) {
      return new Promise((resolve, reject) => {
        axios
          .get(`/api/backend/chat/profile-user`, { params, headers })
          .then(response => resolve(response))
          .catch(error => reject(error))
      })
    },
    // 根據 channel_id 和 platform_user_id 查找會員 ID
    findMemberId(params, headers) {
      return new Promise((resolve, reject) => {
        axios
          .get(`/api/backend/chats/find-member-id`, { params, headers })
          .then(response => resolve(response))
          .catch(error => reject(error))
      })
    },
    // 獲取聊天記錄
    getChat(id, params, headers) {
      return new Promise((resolve, reject) => {
        axios
          .get(`/api/backend/chats/${id}`, { params, headers })
          .then(response => resolve(response))
          .catch(error => reject(error))
      })
    },
    // 發送消息
    sendMessage(params, headers) {
      return new Promise((resolve, reject) => {
        axios
          .post(`/api/backend/chats`, params, { headers })
          .then(response => resolve(response))
          .catch(error => reject(error))
      })
    },
    // 刪除
    removeData(id, params, headers) {
      return new Promise((resolve, reject) => {
        axios
          .delete(`/api/backend/chats/${id}`, { params, headers })
          .then(response => resolve(response))
          .catch(error => reject(error))
      })
    },
    //
    setChat(id) {
      this.memberUserId = id
    },
  },
})
