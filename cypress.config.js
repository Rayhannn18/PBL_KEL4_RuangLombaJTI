import { defineConfig } from "cypress";
import { execFileSync } from "node:child_process";
import fs from "node:fs";
import path from "node:path";

function resolvePhpBinary() {
  if (process.env.PHP_BINARY && fs.existsSync(process.env.PHP_BINARY)) {
    return process.env.PHP_BINARY;
  }
  try {
    const userProfile = process.env.USERPROFILE || "";
    const herdPhp84 = path.join(userProfile, ".config", "herd", "bin", "php84", "php.exe");
    if (fs.existsSync(herdPhp84)) {
      return herdPhp84;
    }
  } catch {
    // Fallback to php on PATH when Herd directory is inaccessible
  }
  return "php";
}

function getIsolatedEnv(projectRoot) {
  const dbPath = path.join(projectRoot, "database", "cypress_e2e.sqlite");
  return {
    ...process.env,
    DB_CONNECTION: "sqlite",
    DB_DATABASE: dbPath,
    DB_URL: "",
    APP_ENV: "local",
    CACHE_STORE: "file",
    SESSION_DRIVER: "file",
    GEMINI_API_KEY: "",
  };
}

export default defineConfig({
  e2e: {
    baseUrl: process.env.CYPRESS_BASE_URL || "http://127.0.0.1:8005",
    viewportWidth: 1280,
    viewportHeight: 720,
    defaultCommandTimeout: 10000,
    requestTimeout: 15000,
    pageLoadTimeout: 30000,
    video: false,
    screenshotOnRunFailure: true,
    setupNodeEvents(on, config) {
      const projectRoot = config.projectRoot;

      on("task", {
        resetDb() {
          const php = resolvePhpBinary();
          const dbPath = path.join(projectRoot, "database", "cypress_e2e.sqlite");
          if (!fs.existsSync(dbPath)) {
            fs.writeFileSync(dbPath, "");
          }
          execFileSync(php, ["artisan", "migrate:fresh", "--seed", "--force"], {
            cwd: projectRoot,
            env: getIsolatedEnv(projectRoot),
            stdio: "pipe",
          });
          execFileSync(php, ["artisan", "cache:clear"], {
            cwd: projectRoot,
            env: getIsolatedEnv(projectRoot),
            stdio: "pipe",
          });
          return null;
        },

        clearRateLimit() {
          const php = resolvePhpBinary();
          execFileSync(php, ["artisan", "cache:clear"], {
            cwd: projectRoot,
            env: getIsolatedEnv(projectRoot),
            stdio: "pipe",
          });
          return null;
        },
      });

      on("after:run", (results) => {
        const jsonOut = process.env.CYPRESS_JSON_OUT;
        if (jsonOut && results) {
          fs.mkdirSync(path.dirname(jsonOut), { recursive: true });
          fs.writeFileSync(jsonOut, JSON.stringify(results, null, 2), "utf8");
        }
      });

      return config;
    },
  },
});
