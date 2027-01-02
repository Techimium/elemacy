# Elemacy admin app

React + TypeScript admin screens for the Elemacy plugin, built with Vite into `../assets/admin/`.
Code is grouped by area under `src/features/<area>/` (`pages/`, `components/`, `services/`,
`schemas/`); shared pieces live in `src/components/`, `src/lib/` and `src/schemas/`.

## Commands

Run these in this folder after `npm install`.

| Command | What it does |
| --- | --- |
| `npm run dev` | Vite dev server with hot reload (`http://localhost:5173`). WordPress loads it only when `wp-config.php` defines `ELEMACY_ENV` as `'dev'`; otherwise it loads the built bundle. Set `ELEMACY_VITE_DEV_SERVER` to use another address. |
| `npm run build` | Type-checks (`tsc -b`) and writes the production bundle to `../assets/admin/`. |
| `npm run lint` | ESLint for the admin app and the plugin's plain front-end scripts (`../src/**/assets/js`, `../assets/frontend/js`). |
| `npm run build:contract` | Builds `contract/dist/index.d.ts`, the types-only admin contract Elemacy Pro compiles against. Pro checks its pinned copy with `node src-react/scripts/verify-contract-pin.mjs --free ../elemacy`. The build orders type unions at random, so rerun it before treating a pin failure as real. |
| `npm run build:zip` | Builds the release archive (see `../docs/RELEASE.md`). |

## Conventions

- Validate every API response at the boundary with a Zod schema through `parseResponse` (`src/lib/api.ts`) or `parsePage` (`src/lib/pagination.ts`).
- Wrap every user-facing string in `__()` from `@wordpress/i18n` with the `'elemacy'` text domain.

See [`../CONTRIBUTING.md`](../CONTRIBUTING.md) for the full workflow and checks.
