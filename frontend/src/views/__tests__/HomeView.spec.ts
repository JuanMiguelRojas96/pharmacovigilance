import { describe, it, expect, vi, beforeEach } from 'vitest'
import { flushPromises, mount } from '@vue/test-utils'
import axios from 'axios'
import HomeView from '../HomeView.vue'

vi.mock('axios')

describe('HomeView', () => {
  beforeEach(() => {
    vi.resetAllMocks()
  })

  it('should show the API as up when the health check succeeds', async () => {
    vi.mocked(axios.get).mockResolvedValue({ data: { status: 'ok' } })

    const wrapper = mount(HomeView)
    await flushPromises()

    expect(axios.get).toHaveBeenCalledWith('/api/v1/health')
    expect(wrapper.get('[data-testid="api-status"]').text()).toBe('up')
  })

  it('should show the API as down when the health check fails', async () => {
    vi.mocked(axios.get).mockRejectedValue(new Error('Network Error'))

    const wrapper = mount(HomeView)
    await flushPromises()

    expect(wrapper.get('[data-testid="api-status"]').text()).toBe('down')
  })
})
