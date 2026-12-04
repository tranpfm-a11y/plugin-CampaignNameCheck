// Builds screenshots/_cover.png (880x480) from the report screenshot.
import { createRequire } from "module"; import { readFileSync } from "fs";
const require = createRequire(import.meta.url);
const { chromium } = require(process.env.PW || "playwright-core");
const img = readFileSync(new URL("../screenshots/Campaign_values_that_break_the_naming_scheme.png", import.meta.url)).toString("base64");
const b = await chromium.launch(process.env.CHROME ? { executablePath: process.env.CHROME } : {});
const p = await b.newPage({ viewport: { width: 880, height: 480 } });
await p.setContent(`<body style="margin:0;background:#f2f2f2;overflow:hidden"><img style="width:840px;margin:20px;border-radius:6px;box-shadow:0 1px 6px rgba(0,0,0,.15)" src="data:image/png;base64,${img}"></body>`);
await p.waitForTimeout(500);
await p.screenshot({ path: new URL("../screenshots/_cover.png", import.meta.url).pathname, timeout: 120000, animations: "disabled" });
await b.close();
