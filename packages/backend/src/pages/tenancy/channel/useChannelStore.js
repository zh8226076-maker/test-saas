import axios from '@axios'
import { defineStore } from 'pinia'

export const useChannelStore = defineStore('ChannelStore', {
  state: () => ({
    //
  }),
  actions: {
    // 列表
    fetchList(params, headers) {
      return new Promise((resolve, reject) => {
        axios
          .get('/api/backend/channels', { params, headers })
          .then(response => resolve(response))
          .catch(error => reject(error))
      })
    },
    // 單筆
    fetchOne(id, params, headers) {
      return new Promise((resolve, reject) => {
        axios
          .get(`/api/backend/channels/${id}`, { params, headers })
          .then(response => resolve(response))
          .catch(error => reject(error))
      })
    },
    // 新增
    addData(params, headers) {
      return new Promise((resolve, reject) => {
        axios
          .post('/api/backend/channels', params, { headers })
          .then(response => resolve(response))
          .catch(error => reject(error))
      })
    },
    // 更新
    updateData(id, params, headers) {
      return new Promise((resolve, reject) => {
        axios
          .put(`/api/backend/channels/${id}`, params, { headers })
          .then(response => resolve(response))
          .catch(error => reject(error))
      })
    },
    // 刪除
    removeData(id, params, headers) {
      return new Promise((resolve, reject) => {
        axios
          .delete(`/api/backend/channels/${id}`, { params, headers })
          .then(response => resolve(response))
          .catch(error => reject(error))
      })
    },
    //
    setAuthorizeData(params, headers) {
      return new Promise((resolve, reject) => {
        axios
          .post(`/api/backend/channels/authorize`, params, { headers })
          .then(response => resolve(response))
          .catch(error => reject(error))
      })
    },
    //
    changeStatusData(id, params, headers) {
      return new Promise((resolve, reject) => {
        axios
          .put(`/api/backend/channels/${id}/status`, params, { headers })
          .then(response => resolve(response))
          .catch(error => reject(error))
      })
    },
    // 同步會員資料
    syncMembersData(id, headers) {
      return new Promise((resolve, reject) => {
        axios
          .post(`/api/backend/channels/${id}/sync-members`, {}, { headers })
          .then(response => resolve(response))
          .catch(error => reject(error))
      })
    },
  },
})
