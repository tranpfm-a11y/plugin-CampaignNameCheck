// Takes marketplace screenshots from the local test instance (demo data only).
// Usage: node dev/screenshots.mjs <outdir> [prefix]   (reads dev/.env; PW = path to playwright-core)
import { createRequire } from "module";
import { readFileSync, mkdirSync } from "fs";
const require = createRequire(import.meta.url);
const { chromium } = require(process.env.PW || "playwright-core");

const env = Object.fromEntries(readFileSync(new URL(".env", import.meta.url), "utf8")
  .split("\n").filter(l => l.includes("=") && !l.startsWith("#")).map(l => [l.slice(0, l.indexOf("=")), l.slice(l.indexOf("=") + 1)]));
const BASE = process.env.BASE || "http://127.0.0.1:8086/";
const out = process.argv[2] || "screenshots";
const prefix = process.argv[3] || "";
const lang = process.env.LANG_UI || "en";
mkdirSync(out, { recursive: true });

const browser = await chromium.launch(process.env.CHROME ? { executablePath: process.env.CHROME } : {});
const page = await browser.newPage({ viewport: { width: 1440, height: 1000 }, deviceScaleFactor: 1 });
page.on("pageerror", e => console.log("pageerror:", e.message));

await page.request.post(BASE + "index.php", {
  form: {
    module: "API", method: "LanguagesManager.setLanguageForUser", login: env.MATOMO_TEST_USER,
    languageCode: lang, format: "json", token_auth: env.MATOMO_TEST_TOKEN,
  },
});
await page.goto(BASE + "index.php?module=Login");
await page.locator("input[name=form_login]").first().fill(env.MATOMO_TEST_USER);
await page.locator("input[name=form_password]").first().fill(env.MATOMO_TEST_PASSWORD);
await Promise.all([page.waitForURL(/CoreHome|idSite/, { timeout: 60000 }), page.locator("input[name=form_password]").first().press("Enter")]);

// report
const report = BASE + "index.php?module=CoreHome&action=index&idSite=1&period=day&date=today"
  + "#?idSite=1&period=day&date=today&category=Referrers_Referrers&subcategory=CampaignNameCheck_SubcategoryName";
await page.goto(report, { waitUntil: "networkidle" });
await page.waitForSelector(".dataTable tbody tr", { timeout: 60000 });
await page.waitForTimeout(1500);
await page.screenshot({ path: `${out}/${prefix}Page.png`, fullPage: true, timeout: 120000, animations: "disabled" });
const card = await page.locator(".dataTable").first().evaluate(el => {
  const c = el.closest(".card, .widget, .theWidgetContent, .reporting-page > div") || el;
  const r = c.getBoundingClientRect();
  return { x: r.x, y: r.y + window.scrollY, width: r.width, height: r.height };
});
await page.screenshot({ path: `${out}/${prefix}Report.png`, fullPage: true, timeout: 120000, animations: "disabled",
  clip: { x: Math.max(0, card.x - 8), y: Math.max(0, card.y - 8), width: card.width + 16, height: card.height + 16 } });
console.log("rows:", await page.locator(".dataTable tbody tr").count());
console.log((await page.locator(".dataTableFooterMessage, .datatableFooterMessage").allInnerTexts()).join(" | "));

// settings (Websites > Manage > edit website 1)
await page.goto(BASE + "index.php?module=SitesManager&action=index&idSite=1&period=day&date=today", { waitUntil: "networkidle" });
await page.waitForSelector(".site .edit, button.edit, .icon-edit", { timeout: 60000 });
await page.locator(".site .icon-edit, .site button.edit").first().click({ force: true });
const first = page.getByText(/^(Lowercase only|Nur Kleinbuchstaben)$/).first();
await first.waitFor({ timeout: 30000 });
await page.waitForTimeout(1000);
const area = await first.evaluate(el => {
  // the settings block of this plugin: walk up until the block also contains the last setting
  let c = el;
  while (c.parentElement && !/Detect spelling variants|Schreibvarianten erkennen/.test(c.innerText)) c = c.parentElement;
  const r = c.getBoundingClientRect();
  const top = el.getBoundingClientRect().y + window.scrollY - 40;
  return { x: r.x, y: top, width: r.width, height: r.y + window.scrollY + r.height - top };
});
await page.screenshot({ path: `${out}/${prefix}Settings.png`, fullPage: true, timeout: 120000, animations: "disabled",
  clip: { x: Math.max(0, area.x - 16), y: Math.max(0, area.y), width: Math.min(1440, area.width + 32), height: area.height + 16 } });

await browser.close();
