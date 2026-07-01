import axios from '@axios'
import { defineStore } from 'pinia'

export const useTagStore = defineStore('TagStore', {
  state: () => ({
    roles: [
      {
        value: 'App\\Models\\BotMember',
        text: '使用者標籤',
        description: '',
      },
    ],
  }),
  actions: {
    // 列表
    fetchList(params, headers) {
      return new Promise((resolve, reject) => {
        axios
          .get('/api/backend/tags', { params, headers })
          .then(response => resolve(response))
          .catch(error => reject(error))
      })
    },
    // 單筆
    fetchOne(id, params, headers) {
      return new Promise((resolve, reject) => {
        axios
          .get(`/api/backend/tags/${id}`, { params, headers })
          .then(response => resolve(response))
          .catch(error => reject(error))
      })
    },
    // 新增
    addData(params, headers) {
      return new Promise((resolve, reject) => {
        axios
          .post('/api/backend/tags', params, { headers })
          .then(response => resolve(response))
          .catch(error => reject(error))
      })
    },
    // 更新
    updateData(id, params, headers) {
      return new Promise((resolve, reject) => {
        axios
          .put(`/api/backend/tags/${id}`, params, { headers })
          .then(response => resolve(response))
          .catch(error => reject(error))
      })
    },
    // 刪除
    removeData(id, params, headers) {
      return new Promise((resolve, reject) => {
        axios
          .delete(`/api/backend/tags/${id}`, { params, headers })
          .then(response => resolve(response))
          .catch(error => reject(error))
      })
    },
  },
})
