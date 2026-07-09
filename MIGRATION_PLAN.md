# Migration Plan (Reference -> New Source)

This source app is isolated and does not overwrite the current production/reference copy.

## Phase 1 - Foundation (Done)
- New React + Vite source project created.
- Arabic RTL base layout created.
- Basic flows implemented:
  - Project select
  - Login
  - Dashboard shell
- Header connection badge (online/offline) implemented.

## Phase 2 - Core Data Modules
- Build shared domain models for:
  - clients
  - invoices
  - sessions
  - services
  - users
- Build API service layer aligned with current PHP API.
- Add local persistence adapters and sync queue.

## Phase 3 - Feature Screens
- Clients management
- Invoices workflow
- Sessions workflow
- Services and coupons
- Reports
- Settings

## Phase 4 - Compatibility & Validation
- Validate key-by-key localStorage compatibility where needed.
- Match visual design to reference screens.
- Run side-by-side behavior tests against reference app.

## Phase 5 - Build & Deploy Pipeline
- Build web dist from this source.
- Sync output to desktop webroot.
- Repack EXE automatically.
