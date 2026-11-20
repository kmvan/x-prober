import { defineConfig } from "oxlint";

export default defineConfig({
  options: {
    typeAware: true,
    // typeCheck: true,  // 本地关掉,留给 CI
  },
  categories: {
    correctness: "error",
    suspicious: "warn",
    perf: "warn",
    // pedantic: "off",   // 太严格,容易误报
    // style: "off",      // 风格交给 oxfmt
  },
  jsPlugins: ["eslint-plugin-intlayer"],
  plugins: ["eslint", "typescript", "react", "jsx-a11y", "import", "unicorn", "oxc"],
  rules: {
    // 必要覆盖
    "no-console": ["warn", { allow: ["warn", "error"] }],
    "react/error-boundaries": "error",
    "react/exhaustive-deps": "error",
    "react/preserve-manual-memoization": "warn",
    "react/react-in-jsx-scope": "off",
    "react/refs": "error",
    "react/rules-of-hooks": "error",
    "react/set-state-in-effect": "error",
    "react/set-state-in-render": "error",
    "typescript/no-explicit-any": "warn",
    // "sort-keys": "error",
    // intlayer
    "intlayer/no-raw-text": "warn",
    "intlayer/static-dictionary-key": "error",
    "intlayer/no-dynamic-field-access": "error",
  },
  ignorePatterns: ["**/.intlayer/**"],
  env: {
    browser: true,
    node: true,
    // esnext: true,
  },
});
