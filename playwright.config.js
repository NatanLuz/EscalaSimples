import { defineConfig } from '@playwright/test';

const baseURL = 'http://127.0.0.1:8137';

export default defineConfig({
  testDir: './tests/Browser',
  forbidOnly: Boolean(process.env.CI),
  use: {
    baseURL,
    browserName: 'chromium',
    launchOptions: {
      executablePath: process.env.PLAYWRIGHT_CHROMIUM_EXECUTABLE,
    },
  },
  webServer: {
    command: 'bash tests/Browser/serve.sh',
    url: `${baseURL}/login`,
    reuseExistingServer: false,
  },
});
