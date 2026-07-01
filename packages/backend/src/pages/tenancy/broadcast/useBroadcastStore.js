import axios from '@axios'
import { defineStore } from 'pinia'

export const useBroadcastStore = defineStore('BroadcastStore', {
  state: () => ({
    //
    optionCriterias: [
      { key: 'tag', label: '標籤' },
      { key: 'userMetas', label: '用戶資料' },
      // { key: 'ec_account_linked', label: 'EC帳號連結' },
      // { key: 'account_linked', label: '帳號連結' },
    ],
  }),
  actions: {
    // 列表
    fetchList(params, headers) {
      return new Promise((resolve, reject) => {
        axios
          .get('/api/backend/broadcast', { params, headers })
          .then(response => resolve(response))
          .catch(error => reject(error))
      })
    },
    // 單筆
    fetchOne(id, params, headers) {
      return new Promise((resolve, reject) => {
        axios
          .get(`/api/backend/broadcast/${id}`, { params, headers })
          .then(response => resolve(response))
          .catch(error => reject(error))
      })
    },
    // 新增
    addData(params, headers) {
      return new Promise((resolve, reject) => {
        axios
          .post('/api/backend/broadcast', params, { headers })
          .then(response => resolve(response))
          .catch(error => reject(error))
      })
    },
    // 更新
    updateData(id, params, headers) {
      return new Promise((resolve, reject) => {
        axios
          .put(`/api/backend/broadcast/${id}`, params, { headers })
          .then(response => resolve(response))
          .catch(error => reject(error))
      })
    },
    // 刪除
    removeData(id, params, headers) {
      return new Promise((resolve, reject) => {
        axios
          .delete(`/api/backend/broadcast/${id}`, { params, headers })
          .then(response => resolve(response))
          .catch(error => reject(error))
      })
    },
    // 批量匯入
    importBroadcasts(formData, headers) {
      return new Promise((resolve, reject) => {
        axios
          .post('/api/backend/broadcast/import', formData, {
            headers: {
              ...headers,
              'Content-Type': 'multipart/form-data',
            },
          })
          .then(response => resolve(response))
          .catch(error => reject(error))
      })
    },
    // 取得對照表
    getReferenceTable(params, headers) {
      return new Promise((resolve, reject) => {
        axios
          .post('/api/backend/broadcast/reference-table', params, { headers })
          .then(response => resolve(response))
          .catch(error => reject(error))
      })
    },
  },
})
