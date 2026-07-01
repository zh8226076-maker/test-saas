/**
 * 同域子路徑部署時（例如 /linebot/backend），從 VITE_APP_URL 取出掛載前綴（/linebot）。
 * 本地若直接用 /backend，則回傳空字串。
 */
export function publicPathPrefixFromViteAppUrl() {
  const u = import.meta.env.VITE_APP_URL
  try {
    if (!u) throw new Error('missing VITE_APP_URL')
    let p = new URL(u).pathname || ''
    if (!p || p === '/') return ''
    if (p.endsWith('/')) p = p.slice(0, -1)
    return p
  } catch {
    // fallback：用執行期 pathname 推算前綴
    if (typeof window === 'undefined') return ''
    const segment = (import.meta.env.VITE_BACKEND_PREFIX || 'backend').replace(/^\/+|\/+$/g, '')
    const path = window.location?.pathname || ''
    const marker = `/${segment}/`
    const idx = path.indexOf(marker)
    if (idx <= 0) return ''
    const prefix = path.slice(0, idx)
    return prefix.endsWith('/') ? prefix.slice(0, -1) : prefix
  }
}

/**
 * Vue Router history base（例如 /backend 或 /linebot/backend）
 */
export function backendHistoryBase() {
  const prefix = publicPathPrefixFromViteAppUrl()
  const segment = import.meta.env.VITE_BACKEND_PREFIX || 'backend'
  if (!prefix) return `/${segment}`
  return `${prefix}/${segment}`.replace(/\/+/g, '/')
}
