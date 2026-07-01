import axios from '@axios'
import { defineStore } from 'pinia'

export const useConnectionSettingStore = defineStore('ConnectionSettingStore', {
  state: () => ({
    //
  }),
  actions: {
    // 列表
    fetchList(params, headers) {
      return new Promise((resolve, reject) => {
        axios
          .get('/api/backend/connection-settings', { params, headers })
          .then(response => resolve(response))
          .catch(error => reject(error))
      })
    },
    // 更新
    updateData(params, headers) {
      return new Promise((resolve, reject) => {
        axios
          .post('/api/backend/connection-settings', params, { headers })
          .then(response => resolve(response))
          .catch(error => reject(error))
      })
    },
  },
})
