import axios from '@axios'
import { defineStore } from 'pinia'

export const useTeamUserStore = defineStore('TeamUserStore', {
  state: () => ({
    roles: [
      {
        value: 'admin',
        text: '管理員',
        description: '系統管理員，擁有所有權限。',
      },
      {
        value: 'user',
        text: '專員',
        description: '一般專員可以執行日常任務，並訪問基本功能。',
      },
    ],
  }),
  actions: {
    // 列表
    fetchList(params, headers) {
      return new Promise((resolve, reject) => {
        axios
          .get('/api/backend/team-users', { params, headers })
          .then(response => resolve(response))
          .catch(error => reject(error))
      })
    },
    // 單筆
    fetchOne(id, params, headers) {
      return new Promise((resolve, reject) => {
        axios
          .get(`/api/backend/team-users/${id}`, { params, headers })
          .then(response => resolve(response))
          .catch(error => reject(error))
      })
    },
    // 新增
    addData(params, headers) {
      return new Promise((resolve, reject) => {
        axios
          .post('/api/backend/team-users', params, { headers })
          .then(response => resolve(response))
          .catch(error => reject(error))
      })
    },
    // 更新
    updateData(id, params, headers) {
      return new Promise((resolve, reject) => {
        axios
          .put(`/api/backend/team-users/${id}`, params, { headers })
          .then(response => resolve(response))
          .catch(error => reject(error))
      })
    },
    // 刪除
    removeData(id, params, headers) {
      return new Promise((resolve, reject) => {
        axios
          .delete(`/api/backend/team-users/${id}`, { params, headers })
          .then(response => resolve(response))
          .catch(error => reject(error))
      })
    },
    //
    unlinkMemberData(id, params, headers) {
      return new Promise((resolve, reject) => {
        axios
          .put(`/api/backend/team-users/${id}/unlink`, params, { headers })
          .then(response => resolve(response))
          .catch(error => reject(error))
      })
    },
  },
})
