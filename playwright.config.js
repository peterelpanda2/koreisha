import { defineConfig } from '@playwright/test';

export default defineConfig({
    testDir: './tests/runtime/specs',
    timeout: 60000,
    expect: { timeout: 10000 },
    fullyParallel: false,
    workers: 1,
    reporter: 'list',
    outputDir: './tests/runtime/results',
    use: {
        baseURL: process.env.KOREISHA_TEST_BASE_URL || 'http://127.0.0.1:8081',
        headless: true
    }
});
