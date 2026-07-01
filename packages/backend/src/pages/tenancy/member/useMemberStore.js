import axios from '@axios'
import { defineStore } from 'pinia'

export const useMemberStore = defineStore('MemberStore', {
  state: () => ({
    //
  }),
  actions: {
    // 列表
    fetchList(params, headers) {
      return new Promise((resolve, reject) => {
        axios
          .get('/api/backend/members', { params, headers })
          .then(response => resolve(response))
          .catch(error => reject(error))
      })
    },
    // 單筆
    fetchOne(id, params, headers) {
      return new Promise((resolve, reject) => {
        axios
          .get(`/api/backend/members/${id}`, { params, headers })
          .then(response => resolve(response))
          .catch(error => reject(error))
      })
    },
    // 新增
    addData(params, headers) {
      return new Promise((resolve, reject) => {
        axios
          .post('/api/backend/members', params, { headers })
          .then(response => resolve(response))
          .catch(error => reject(error))
      })
    },
    // 更新
    updateData(id, params, headers) {
      return new Promise((resolve, reject) => {
        axios
          .put(`/api/backend/members/${id}`, params, { headers })
          .then(response => resolve(response))
          .catch(error => reject(error))
      })
    },
    // 刪除
    removeData(id, params, headers) {
      return new Promise((resolve, reject) => {
        axios
          .delete(`/api/backend/members/${id}`, { params, headers })
          .then(response => resolve(response))
          .catch(error => reject(error))
      })
    },
    // 匯出
    exportData(params, headers) {
      return new Promise((resolve, reject) => {
        axios
          .post('/api/backend/members/export', params, { 
            headers,
            responseType: 'blob',
          })
          .then(response => resolve(response))
          .catch(error => reject(error))
      })
    },
    // 匯入資料
    importData(formData, headers) {
      return new Promise((resolve, reject) => {
        axios
          .post('/api/backend/members/import', formData, {
            headers: {
              ...headers,
              'Content-Type': 'multipart/form-data',
            },
          })
          .then(response => resolve(response))
          .catch(error => reject(error))
      })
    },
  },
})
