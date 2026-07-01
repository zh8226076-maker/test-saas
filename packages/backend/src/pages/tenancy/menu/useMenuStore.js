import axios from '@axios'
import { defineStore } from 'pinia'

export const useMenuStore = defineStore('MenuStore', {
  state: () => ({
    //
  }),
  actions: {
    // 列表
    fetchList(params, headers) {
      return new Promise((resolve, reject) => {
        axios
          .get('/api/backend/menus', { params, headers })
          .then(response => resolve(response))
          .catch(error => reject(error))
      })
    },
    // 單筆
    fetchOne(id, params, headers) {
      return new Promise((resolve, reject) => {
        axios
          .get(`/api/backend/menus/${id}`, { params, headers })
          .then(response => resolve(response))
          .catch(error => reject(error))
      })
    },
    // 新增
    addData(params, headers) {
      return new Promise((resolve, reject) => {
        axios
          .post('/api/backend/menus', params, { headers })
          .then(response => resolve(response))
          .catch(error => reject(error))
      })
    },
    // 更新
    updateData(id, params, headers) {
      return new Promise((resolve, reject) => {
        axios
          .put(`/api/backend/menus/${id}`, params, { headers })
          .then(response => resolve(response))
          .catch(error => reject(error))
      })
    },
    // 刪除
    removeData(id, params, headers) {
      return new Promise((resolve, reject) => {
        axios
          .delete(`/api/backend/menus/${id}`, { params, headers })
          .then(response => resolve(response))
          .catch(error => reject(error))
      })
    },
    // 暫停
    pauseData(id, params, headers) {
      return new Promise((resolve, reject) => {
        axios
          .post(`/api/backend/menus/${id}/pause`, params, { headers })
          .then(response => resolve(response))
          .catch(error => reject(error))
      })
    },
    //
    optionData(params, headers) {
      return new Promise((resolve, reject) => {
        axios
          .post(`/api/backend/menus/options`, params, { headers })
          .then(response => resolve(response))
          .catch(error => reject(error))
      })
    },
    //
    assignData(id, params, headers) {
      return new Promise((resolve, reject) => {
        axios
          .post(`/api/backend/menus/${id}/assign`, params, { headers })
          .then(response => resolve(response))
          .catch(error => reject(error))
      })
    },
    //
    unassignData(id, params, headers) {
      return new Promise((resolve, reject) => {
        axios
          .post(`/api/backend/menus/${id}/unassign`, params, { headers })
          .then(response => resolve(response))
          .catch(error => reject(error))
      })
    },
  },
})
