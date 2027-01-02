import path from "path"
import fs from "node:fs"
import { defineConfig, type Plugin } from 'vite'
import react from '@vitejs/plugin-react'
import tailwindcss from '@tailwindcss/vite'

function readWpConfigDevServer() {
  const wpConfigPath = path.resolve(__dirname, '../../../..', 'wp-config.php')

  if (!fs.existsSync(wpConfigPath)) {
    return undefined
  }

  const wpConfig = fs.readFileSync(wpConfigPath, 'utf8')
  const match = wpConfig.match(/define\(\s*['"]ELEMACY_VITE_DEV_SERVER['"]\s*,\s*['"]([^'"]+)['"]\s*\)/)

  return match?.[1]
}

// Translation calls must reach the shipped bundle as `wp.i18n.__(...)`: the
// WordPress.org language-pack extractor and `wp i18n make-pot` read the built
// admin.js, and a minifier renames an imported `__` to a short local name they
// cannot recognise. So in the app's own sources, `__(` and `_n(` become calls
// on WordPress's runtime (the same instance the alias below re-exports) and
// their imports are dropped. Type checking (`tsc -b`) still sees the imports.
function wpI18nCalls() {
  const calls = ['__', '_n']
  return {
    name: 'elemacy-wp-i18n-calls',
    enforce: 'pre' as const,
    transform(code: string, id: string) {
      if (!id.startsWith(path.resolve(__dirname, 'src')) || !/\.(t|j)sx?$/.test(id) || !/from\s*['"]@wordpress\/i18n['"]/.test(code)) {
        return null
      }
      let out = code.replace(/import\s*\{([^}]*)\}\s*from\s*(['"])@wordpress\/i18n\2;?/g, (_match, names: string) => {
        const kept = names.split(',').map(name => name.trim()).filter(name => name && !calls.includes(name))
        return kept.length ? `import { ${kept.join(', ')} } from '@wordpress/i18n';` : ''
      })
      out = out.replace(/(?<![\w$.])(__|_n)\(/g, 'wp.i18n.$1(')
      return { code: out, map: null }
    },
  }
}

// React comes from WordPress, not from this bundle. WordPress registers the
// `react`, `react-dom` and `react-jsx-runtime` script handles (6.6+), which
// set window.React, window.ReactDOM and window.ReactJSXRuntime, and
// AdminScripts.php lists them as dependencies of `elemacy-admin-app`. A bundled
// copy would be a second React on the page, and Plugin Check (React_Usage_Check)
// rejects an inlined react-dom. Each React import becomes a tiny module whose
// default export is the WordPress global; `syntheticNamedExports` resolves
// every named import (`useState`, `createRoot`, `jsx`, ...) as a property of
// that global at run time, so the app follows whatever React version
// WordPress ships. Pro reaches the same instance through ElemacyShared.React.
// The dev server keeps its own pre-bundled React (build only).
const WP_REACT_GLOBALS: Record<string, string> = {
  'react': 'React',
  'react-dom': 'ReactDOM',
  'react-dom/client': 'ReactDOM',
  'react/jsx-runtime': 'ReactJSXRuntime',
}
const WP_GLOBAL_PREFIX = '\0elemacy-wp-global:'

function wpReactGlobals(): Plugin {
  return {
    name: 'elemacy-wp-react-globals',
    apply: 'build',
    enforce: 'pre',
    resolveId(id) {
      return id in WP_REACT_GLOBALS ? WP_GLOBAL_PREFIX + WP_REACT_GLOBALS[id] : null
    },
    load(id) {
      if (!id.startsWith(WP_GLOBAL_PREFIX)) {
        return null
      }
      return { code: `export default window.${id.slice(WP_GLOBAL_PREFIX.length)};`, syntheticNamedExports: true }
    },
    generateBundle(_options, bundle) {
      const bundled = Object.values(bundle).flatMap(output => output.type === 'chunk' ? Object.keys(output.modules) : [])
        .filter(id => /node_modules\/(react|react-dom|scheduler)\//.test(id))
      if (bundled.length) {
        this.error(`React must come from WordPress, but the admin bundle inlines:\n  ${bundled.join('\n  ')}`)
      }
    },
  }
}

const DEV_SERVER_URL = process.env.ELEMACY_VITE_DEV_SERVER ?? readWpConfigDevServer() ?? 'http://localhost:5173'
const DEV_SERVER = new URL(DEV_SERVER_URL)

// https://vite.dev/config/
export default defineConfig({
  base: './',
  server: {
    origin: DEV_SERVER_URL,
    host: DEV_SERVER.hostname,
    port: Number(DEV_SERVER.port) || 5173,
    strictPort: true,
    cors: true,
    hmr: {
      host: DEV_SERVER.hostname
    }
  },
  plugins: [wpReactGlobals(), wpI18nCalls(), react(), tailwindcss()],
  // No static public/ assets belong in the WP build output (kills vite.svg).
  publicDir: false,
  resolve: {
    dedupe: ["react", "react-dom"],
    alias: {
      "@": path.resolve(__dirname, "./src"),
      // Use WordPress's enqueued wp-i18n (window.wp.i18n) instead of bundling a
      // second copy, so wp_set_script_translations actually feeds the app.
      "@wordpress/i18n": path.resolve(__dirname, "./src/lib/wp-i18n.ts"),
    },
  },
  build: {
    outDir: '../assets/admin',
    // Keep hand-authored admin assets (admin-global.*, sidebar-sync.js,
    // dependency-notice.css) that live alongside the build output.
    emptyOutDir: false,
    rollupOptions: {
      // Entry is the module itself, not index.html, so the build emits only
      // js/admin.js + css/admin.css (no dead index.html in dist).
      input: {
        admin: path.resolve(__dirname, 'src/main.tsx'),
      },
      output: {
        entryFileNames: 'js/[name].js',
        chunkFileNames: 'js/[name].js',
        assetFileNames: 'css/[name].[ext]',
      }
    }
  }
})
