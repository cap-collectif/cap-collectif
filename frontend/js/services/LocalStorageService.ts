import config from '~/config'

class LocalStorageService {
  defaultCacheTime: number

  constructor() {
    this.defaultCacheTime = 3600000
  }

  isValid(key: string, cacheTime: any) {
    const storage = this.getStorage()
    if (!storage) {
      return false
    }

    const cache = JSON.parse(storage.getItem(key))

    if (!cache) {
      return false
    }

    const time = cacheTime || this.defaultCacheTime
    return new Date().getTime() - cache.timestamp < time
  }

  get(key: string) {
    const storage = this.getStorage()
    if (!storage) {
      return null
    }

    const parsedJson = JSON.parse(storage.getItem(key))
    return parsedJson ? parsedJson.data : null
  }

  set(key: string, data: any) {
    const storage = this.getStorage()
    if (!storage) {
      return
    }

    const cache = {
      data,
      timestamp: new Date().getTime(),
    }
    storage.setItem(key, JSON.stringify(cache))
  }

  remove(key: string) {
    const storage = this.getStorage()
    if (!storage) {
      return
    }

    storage.removeItem(key)
  }

  private getStorage(): Storage | null {
    if (config.isIframe || typeof localStorage === 'undefined') {
      return null
    }

    return localStorage
  }
}

export default new LocalStorageService()
