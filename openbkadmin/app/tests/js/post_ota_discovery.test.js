const test = require("node:test");
const assert = require("node:assert/strict");
const fs = require("node:fs");
const path = require("node:path");
const vm = require("node:vm");

// Exercise the real OTA browser controller with stubbed network, DOM, clock
// and imported platform helpers. No Home Assistant, hardware or npm install needed.
const source = fs.readFileSync(path.join(__dirname, "../../resources/js/device_update.js"), "utf8")
  .replace(/^import\s+[\s\S]*?;\s*/gm, "");

async function simulate({ platform = "LN882H", initial = "1.18.261", versions = ["1.18.332"], discovery = "success" } = {}) {
  const target = "1.18.332";
  const otaUrl = "http://192.168.1.100:9542/data/firmwares/test.bin";
  const calls = [], messages = [], sleeps = [];
  const response = (body, ok = true) => ({ ok, status: ok ? 200 : 502, json: async () => body });
  let index = 0;
  const status = version => ({ StatusFWR: { Hardware: platform, Version: version } });
  function element() {
    return {
      classList: { add() {} }, setAttribute() {},
      append(value) { messages.push(String(value)); }, appendChild() {},
      value: JSON.stringify({ [platform]: { targetVersion: target, otaUrl } }),
    };
  }
  const context = vm.createContext({
    document: { getElementById: element, createElement: element, createTextNode: val => val, addEventListener() {} },
    config: { base_url: "/", force_upgrade: false, update_newer_only: false },
    $: { i18n: (key, ...args) => [key, ...args].join(" ") },
    setTimeout: (cb, ms) => { sleeps.push(ms); cb(); },
    URLSearchParams, Date,
    networkOtaMessages: {
      ln_start: "native LN OTA", ln_received: "received %s", ln_reboot_unconfirmed: "reboot not confirmed",
      discovery_start: "discovery requested", discovery_scheduled: "discovery scheduled",
      discovery_unconfirmed: "discovery unconfirmed",
    },
    detectDevicePlatform: () => platform,
    resolveUpdateTarget: targets => targets[platform],
    determineUpgradePlan: selected => ({ type: "direct", steps: [selected] }),
    versionsEqual: (a, b) => a === b,
    versionUpgrade: () => true,
    shouldTreatStatusAsSuccessful: ({ targetVersion, currentVersion }) => targetVersion === currentVersion,
    getFailureDetails: () => ({ key: "update failed", values: [] }),
    fetch: async (url, options) => {
      if (url.includes("actions?postOtaDiscovery")) {
        calls.push("discovery");
        assert.equal(options.method, "POST");
        assert.equal(options.body.get("id"), "19");
        if (discovery === "network-error") throw new Error("offline");
        if (discovery === "invalid-json") return { ok: true, json: async () => { throw new Error("parse"); } };
        if (discovery === "rejected") return response({ scheduled: false }, false);
        if (discovery === "unconfirmed") return response({ scheduled: false });
        return response({ scheduled: true });
      }
      if (url.includes("actions?nativeOta")) {
        calls.push("ota");
        return response({ success: true, written: 419484, size: 419484, rebootRequested: true });
      }
      if (url.includes("ota_http")) {
        calls.push("ota");
        return response({ Command: "OK" });
      }
      if (url.includes("Status%200")) {
        const version = index++ === 0 ? initial : versions[Math.min(index - 2, versions.length - 1)];
        calls.push("status:" + version);
        return response(status(version));
      }
      throw new Error("Unexpected request: " + url);
    },
  });
  vm.runInContext(source, context);
  const result = await vm.runInContext("updateDevice({id: 19, name: 'Test'})", context);
  return { result, calls, messages, sleeps };
}

for (const platform of ["LN882H", "BL602", "BK7231N"]) {
  test("discovery follows verified OTA on " + platform, async () => {
    const { result, calls, messages, sleeps } = await simulate({ platform });
    assert.equal(result, true);
    assert.deepEqual(calls, ["status:1.18.261", "ota", "status:1.18.332", "discovery"]);
    assert.deepEqual(sleeps, [30000]);
    assert.ok(messages.some(m => m.endsWith("discovery scheduled")));
  });
}
for (const discovery of ["rejected", "network-error", "invalid-json", "unconfirmed"]) {
  test("successful OTA stays successful when discovery is " + discovery, async () => {
    const { result, calls, messages } = await simulate({ discovery });
    assert.equal(result, true);
    assert.equal(calls.filter(c => c === "discovery").length, 1);
    assert.ok(messages.some(m => m.endsWith("discovery unconfirmed")));
    assert.ok(!messages.some(m => m.endsWith("discovery scheduled")));
  });
}
test("no discovery if OTA fails its five version checks", async () => {
  const { result, calls, sleeps } = await simulate({ versions: ["1.18.261"] });
  assert.equal(result, false);
  assert.equal(calls.filter(c => c.startsWith("status:")).length, 6);
  assert.equal(calls.includes("discovery"), false);
  assert.deepEqual(sleeps, [30000, 30000, 30000, 30000, 30000]);
});
test("no discovery for skipped device already on target version", async () => {
  const { result, calls } = await simulate({ initial: "1.18.332" });
  assert.equal(result, true);
  assert.deepEqual(calls, ["status:1.18.332"]);
});
test("discovery waits until a later poll confirms OTA", async () => {
  const { result, calls } = await simulate({ versions: ["1.18.261", "1.18.332"] });
  assert.equal(result, true);
  assert.deepEqual(calls, ["status:1.18.261", "ota", "status:1.18.261", "status:1.18.332", "discovery"]);
});
