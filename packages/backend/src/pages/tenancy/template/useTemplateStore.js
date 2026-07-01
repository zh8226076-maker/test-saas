import axios from '@axios'
import { defineStore } from 'pinia'

export const useTemplateStore = defineStore('TemplateStore', {
  state: () => ({
    //
  }),
  actions: {
    // 列表
    fetchList(params, headers) {
      return new Promise((resolve, reject) => {
        axios
          .get('/api/backend/templates', { params, headers })
          .then(response => resolve(response))
          .catch(error => reject(error))
      })
    },
    // 單筆
    fetchOne(id, params, headers) {
      return new Promise((resolve, reject) => {
        axios
          .get(`/api/backend/templates/${id}`, { params, headers })
          .then(response => resolve(response))
          .catch(error => reject(error))
      })
    },
    // 新增
    addData(params, headers) {
      return new Promise((resolve, reject) => {
        axios
          .post('/api/backend/templates', params, { headers })
          .then(response => resolve(response))
          .catch(error => reject(error))
      })
    },
    // 更新
    updateData(id, params, headers) {
      return new Promise((resolve, reject) => {
        axios
          .put(`/api/backend/templates/${id}`, params, { headers })
          .then(response => resolve(response))
          .catch(error => reject(error))
      })
    },
    // 刪除
    removeData(id, params, headers) {
      return new Promise((resolve, reject) => {
        axios
          .delete(`/api/backend/templates/${id}`, { params, headers })
          .then(response => resolve(response))
          .catch(error => reject(error))
      })
    },
  },
})
