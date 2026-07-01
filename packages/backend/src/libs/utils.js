import Vue from 'vue'
import moment from 'moment-timezone'

//
Vue.prototype.$d = (value, ...args) => {
  let key = ''
  let locale = '' // i18n.locale
  let options = null

  if (args.length === 1 && typeof args[0] === 'string') {
    key = args[0]
  }

  else if (args.length === 1 && args[0] !== null && typeof args[0] === 'object') {
    key = args[0]?.key
    locale = args[0]?.locale
    options = Object.keys(args[0]).reduce((acc, key) => Object.assign({}, acc, { [key]: args[0][key] }), null)
  }

  else if (args.length === 2) {
    key = args[0]
    locale = args[1]
  }

  switch (locale) {
    case 'zh_TW':
      return moment(value).format(options?.format || 'YYYY-MM-DD HH:mm:ss')
    default:
      return moment(value).format(options?.format || 'YYYY-MM-DD HH:mm:ss')
  }
}

//
Vue.prototype.$n = (number, ...args) => {
  let key = ''
  let locale = '' // i18n.locale
  let options = null

  if (args.length === 1 && typeof args[0] === 'string') {
    key = args[0]
  }

  else if (args.length === 1 && args[0] !== null && typeof args[0] === 'object') {
    key = args[0]?.key
    locale = args[0]?.locale
    options = Object.keys(args[0]).reduce((acc, key) => Object.assign({}, acc, { [key]: args[0][key] }), null)
  }

  else if (args.length === 2) {
    key = args[0]
    locale = args[1]
  }

  switch (locale) {
    case 'zh_TW':
      return new Intl.NumberFormat('zh-TW', { style: 'currency', currency: 'TWD', currencyDisplay: 'symbol', minimumFractionDigits: 0 }).format(number);
    default:
      return new Intl.NumberFormat('en').format(number);
  }
}
