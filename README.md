# SiRoz Source (Rebuild)

This folder is the new editable source project and does not overwrite the existing reference build.

## Development

Install dependencies:

```bash
npm install
```

Run dev server:

```bash
npm run dev -- --host 127.0.0.1 --port 5173
```

Build production bundle:

```bash
npm run build
```

## Cloud Sync Setup

1. Copy `.env.example` to `.env`.
2. Fill these values:
	- `VITE_API_BASE` (example: `https://your-domain.com/api/index.php`)
	- `VITE_API_KEY`
	- `VITE_PROJECT_KEY`
3. Restart dev server.

After this, header buttons `سحب` and `رفع` will use the real API endpoints.

## Migration Goal

The target is full parity with the old app:

- same tabs and workflows
- same data model and sync behavior
- same look and interaction style

See `MIGRATION_PLAN.md` for phased implementation tracking.
