// Headless fetch helper used by App\Modules\Crawler\Fetchers\BrowserFetcher.
// Requires Node.js and playwright-core with a Chromium build available
// (CHROMIUM_PATH can point at a system Chromium).
import { chromium } from "playwright-core";

let input = "";

for await (const chunk of process.stdin) {
  input += chunk;
}

const request = JSON.parse(input);
const startedAt = Date.now();
let browser;

try {
  browser = await chromium.launch({
    executablePath: process.env.CHROMIUM_PATH || undefined,
    args: ["--no-sandbox", "--disable-dev-shm-usage"],
  });

  const context = await browser.newContext({
    userAgent: request.user_agent,
    proxy: request.proxy ? { server: request.proxy } : undefined,
    extraHTTPHeaders: request.headers ?? {},
  });

  const page = await context.newPage();
  const response = await page.goto(request.url, {
    waitUntil: "domcontentloaded",
    timeout: request.timeout_ms,
  });

  const body = await page.content();

  process.stdout.write(
    JSON.stringify({
      status: response ? response.status() : 0,
      body,
      url: page.url(),
      duration_ms: Date.now() - startedAt,
    }),
  );
} catch (error) {
  process.stderr.write(String(error?.stack ?? error));
  process.exitCode = 1;
} finally {
  if (browser) {
    await browser.close();
  }
}
