import '@testing-library/jest-dom/vitest'
import { cleanup } from '@testing-library/react'
import { afterEach } from 'vitest'
import { api } from '../shared/api/client'

const defaultAdapter = api.defaults.adapter

afterEach(() => {
  cleanup()
  localStorage.clear()
  api.defaults.adapter = defaultAdapter
})
