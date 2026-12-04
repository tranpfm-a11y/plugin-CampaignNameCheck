// Clicks through the Matomo web installer of the local test instance (127.0.0.1 only).
// Usage: node dev/install-matomo.mjs   (reads dev/.env; PW = path to playwright-core)
import { createRequire } from "module";
import { readFileSync } from "fs";
const require = createRequire(import.meta.url);
const { chromium } = require(process.env.PW || "playwright-core");

const env = Object.fromEntries(readFileSync(new URL(".env", import.meta.url), "utf8")
  .split("\n").filter(l => l.includes("=") && !l.startsWith("#")).map(l => [l.slice(0, l.indexOf("=")), l.slice(l.indexOf("=") + 1)]));
const BASE = process.env.BASE || "http://127.0.0.1:8086/";

const values = {
  host: "db", username: "matomo", password: env.DB_PASSWORD, dbname: "matomo", tables_prefix: "matomo_",
  login: env.MATOMO_TEST_USER, password_bis: env.MATOMO_TEST_PASSWORD, email: "test@example.test",
  siteName: "Demo Shop", url: "https://shop.example.test", timezone: "Europe/Berlin",
};

const browser = await chromium.launch(process.env.CHROME ? { executablePath: process.env.CHROME } : {});
const page = await browser.newPage();
await page.goto(BASE);
for (let step = 0; step < 15; step++) {
  const heading = (await page.locator("h2").first().innerText().catch(() => "")).trim();
  console.log("step:", heading, page.url());
  if (/module=CoreHome|module=Login/.test(page.url()) || /^Sign in/i.test(heading)) break;
  const superUser = await page.locator('input[name="password_bis"]').count();
  for (const [name, value] of Object.entries(values)) {
    let v = value;
    if (name === "password" && superUser) v = env.MATOMO_TEST_PASSWORD;
    const input = page.locator(`input[name="${name}"]:visible`);
    if (await input.count()) await input.first().fill(v);
  }
  const sel = page.locator('select[name="timezone"]');
  if (await sel.count()) await sel.selectOption("Europe/Berlin").catch(() => {});
  const submit = page.locator('form input[type="submit"], form button[type="submit"]');
  const next = page.locator('a.btn[href*="action="]');
  if (await submit.count()) {
    await Promise.all([page.waitForNavigation({ waitUntil: "networkidle" }), submit.first().click({ force: true })]);
  } else if (await next.count()) {
    await page.goto(new URL(await next.first().getAttribute("href"), page.url()).href, { waitUntil: "networkidle" });
  } else {
    console.log((await page.innerText("body")).slice(0, 1500));
    break;
  }
  await page.waitForTimeout(500);
  const err = await page.locator(".alert-danger, .error").allInnerTexts();
  if (err.length) console.log("errors:", err.join(" | ").slice(0, 500));
}
await browser.close();
