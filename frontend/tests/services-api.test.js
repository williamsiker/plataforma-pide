import test from 'node:test'
import assert from 'node:assert/strict'
import { createApiClient, createServiceCatalogAPI, createDashboardAPI } from '../src/services/api.js'
import { createPublisherServiceAPI } from '../src/services/publisherApi.js'

const createCalls = []
const requests = {
  get: [],
  post: [],
  put: [],
  delete: []
}
const requestInterceptors = []
const responseInterceptors = []

const mockClient = {
  interceptors: {
    request: {
      use(handler) {
        requestInterceptors.push(handler)
        return handler
      }
    },
    response: {
      use(successHandler, errorHandler) {
        responseInterceptors.push({ successHandler, errorHandler })
        return [successHandler, errorHandler]
      }
    }
  }
}

const axiosStub = {
  create(config) {
    createCalls.push(config)
    return mockClient
  }
}

const resetCalls = () => {
  requests.get.length = 0
  requests.post.length = 0
  requests.put.length = 0
  requests.delete.length = 0
}

const resetHandlers = () => {
  mockClient.get = async (...args) => {
    requests.get.push(args)
    return { data: {} }
  }
  mockClient.post = async (...args) => {
    requests.post.push(args)
    return { data: {} }
  }
  mockClient.put = async (...args) => {
    requests.put.push(args)
    return { data: {} }
  }
  mockClient.delete = async (...args) => {
    requests.delete.push(args)
    return { data: {} }
  }
}

resetHandlers()

const apiClient = createApiClient(axiosStub)
const serviceCatalogAPI = createServiceCatalogAPI(apiClient)
const dashboardAPI = createDashboardAPI(apiClient)
const publisherServiceAPI = createPublisherServiceAPI(apiClient)

const [apiClientConfig] = createCalls

await test('API client configuration for frontend services', async (t) => {
  await t.test('uses HTTP backend base URL outside production', () => {
    assert.ok(apiClientConfig)
    assert.equal(apiClientConfig.baseURL, 'http://localhost:8000/api')
    assert.deepEqual(apiClientConfig.headers, {
      'Content-Type': 'application/json',
      Accept: 'application/json'
    })
  })

  await t.test('registers authentication and error interceptors', async () => {
    assert.equal(requestInterceptors.length, 1)
    assert.equal(responseInterceptors.length, 1)

    const tokenKey = 'test-token'
    globalThis.localStorage = {
      store: { token: tokenKey },
      getItem(key) {
        return this.store[key]
      },
      removeItem(key) {
        delete this.store[key]
      }
    }

    const requestConfig = { headers: {} }
    const updatedConfig = requestInterceptors[0](requestConfig)
    assert.equal(updatedConfig.headers.Authorization, `Bearer ${tokenKey}`)

    const error = new Error('boom')
    error.response = { status: 401 }
    const rejected = responseInterceptors[0].errorHandler(error)
    assert.ok(rejected instanceof Promise)
    await rejected.catch((err) => {
      assert.equal(err, error)
    })
    assert.equal(localStorage.store.token, undefined)
  })
})

await test('Consumer catalog service helpers', async (t) => {
  await t.test('fetches catalog filters from backend', async () => {
    resetCalls()
    resetHandlers()

    const filtersPayload = { status: 'success', data: { categories: ['Analytics'] } }
    mockClient.get = async (...args) => {
      requests.get.push(args)
      return { data: filtersPayload }
    }

    const response = await serviceCatalogAPI.getAvailableFilters()
    assert.equal(requests.get.length, 1)
    assert.equal(requests.get[0][0], '/catalog/filters')
    assert.deepEqual(response.data, filtersPayload)
  })

  await t.test('applies filters when requesting catalog entries', async () => {
    resetCalls()
    resetHandlers()

    const params = {
      page: 2,
      per_page: 24,
      search: 'api',
      category: 'Analytics',
      status: 'active'
    }

    mockClient.get = async (...args) => {
      requests.get.push(args)
      return { data: { status: 'success', data: { services: [], pagination: {} } } }
    }

    await serviceCatalogAPI.getServiceCatalog(params)
    assert.equal(requests.get.length, 1)
    assert.equal(requests.get[0][0], '/catalog/services')
    assert.deepEqual(requests.get[0][1], { params })
  })

  await t.test('loads mock data to refresh catalog', async () => {
    resetCalls()
    resetHandlers()

    mockClient.post = async (...args) => {
      requests.post.push(args)
      return { data: { status: 'success' } }
    }

    await serviceCatalogAPI.loadMockServices()
    assert.equal(requests.post.length, 1)
    assert.equal(requests.post[0][0], '/catalog/load-mock-services')
  })
})

await test('Publisher workflow service helpers', async (t) => {
  await t.test('updates service configuration', async () => {
    resetCalls()
    resetHandlers()

    const payload = { name: 'Analytics API' }
    mockClient.put = async (...args) => {
      requests.put.push(args)
      return { data: { status: 'success' } }
    }

    await publisherServiceAPI.updateService(42, payload)
    assert.equal(requests.put.length, 1)
    assert.equal(requests.put[0][0], '/publisher/services/42')
    assert.equal(requests.put[0][1], payload)
  })

  await t.test('creates new service versions for rollout', async () => {
    resetCalls()
    resetHandlers()

    const versionData = { version: '2.0.0' }
    mockClient.post = async (...args) => {
      requests.post.push(args)
      return { data: { status: 'success' } }
    }

    await publisherServiceAPI.createServiceVersion(7, versionData)
    assert.equal(requests.post.length, 1)
    assert.equal(requests.post[0][0], '/publisher/services/7/versions')
    assert.equal(requests.post[0][1], versionData)
  })
})

await test('Admin dashboard helpers', async (t) => {
  resetCalls()
  resetHandlers()

  mockClient.get = async (...args) => {
    requests.get.push(args)
    return { data: { status: 'success', data: {} } }
  }

  await dashboardAPI.getKPIs()
  assert.equal(requests.get.length, 1)
  assert.equal(requests.get[0][0], '/dashboard/kpis')
})

export { apiClient }
