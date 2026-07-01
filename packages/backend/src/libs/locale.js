/**
 * 從 <html lang="..."> 取得語系，與後端 app()->getLocale() 一致（如 zh-TW、en）。
 * 用於多語 name 物件（如 name.zh_TW）的 key。
 */
export function getLocaleKey() {
  if (typeof document === 'undefined' || !document.documentElement) return 'zh_TW'
  const lang = (document.documentElement.getAttribute('lang') || 'zh-TW').trim()
  return lang.replace(/-/g, '_')
}

/**
 * 依目前語系（或指定 key）取得多語 name 的顯示值。
 * @param {Record<string, string>|string|null|undefined} nameObj - API 的 name（如 { zh_TW: '中文', en: 'English' }）或字串
 * @param {string} [localeKey] - 若提供則用此 key（如 'zh_TW', 'en'），否則用 getLocaleKey()
 * @returns {string}
 */
export function getNameByLocale(nameObj, localeKey) {
  if (nameObj == null) return ''
  if (typeof nameObj === 'string') return nameObj
  const key = localeKey != null ? localeKey : getLocaleKey()
  return nameObj[key] || nameObj.zh_TW || nameObj.en || Object.values(nameObj)[0] || ''
}
