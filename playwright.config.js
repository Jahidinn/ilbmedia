import { defineConfig, devices } from '@playwright/test'

const chrome = process.env.ILB_CHROME_PATH
const launchOptions = chrome ? { executablePath: chrome, args: ['--no-sandbox', '--disable-dev-shm-usage'] } : {}

export default defineConfig({
    testDir: './tests/Browser',
    fullyParallel: false,
    workers: 1,
    timeout: 55000,
    globalTimeout: 540000,
    expect: { timeout: 12000 },
    retries: 0,
    reporter: [['list']],
    use: {
        baseURL: process.env.ILB_TEST_URL || 'http://127.0.0.1:8010',
        trace: 'retain-on-failure',
        actionTimeout: 10000,
        navigationTimeout: 18000,
    },
    projects: [
        { name: 'desktop', use: { ...devices['Desktop Chrome'], launchOptions } },
        { name: 'android-emulated', use: { ...devices['Pixel 7'], launchOptions } },
        { name: 'ios-webkit-emulated', use: { ...devices['iPhone 13'] } },
    ],
})
