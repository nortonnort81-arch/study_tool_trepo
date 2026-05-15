# Study Tool Mobile (React Native)

This folder contains the React Native Android app version of the Study Tool web app.

## Stack

- Expo (SDK 54)
- React Native + TypeScript
- React Navigation
- Existing PHP + MySQL backend from the parent `study_tool` project

## Prerequisites

1. Start Apache and MySQL in XAMPP.
2. Ensure backend is reachable at `http://localhost/study_tool`.
3. For Android emulator, API host is set to `http://10.0.2.2/study_tool` in `src/api/config.ts`.
   - For a real phone, replace `10.0.2.2` with your PC LAN IP (for example `192.168.1.10`).

## Run

```bash
cd react-native-app
npm install
npm run android
```

## Implemented Mobile Modules

- Login / Register / Logout
- Dashboard stats + recent history
- Semesters (list/create/delete)
- Subjects (list/create/delete)
- Topics (list all by default, filter by subject, create/delete)
- Flashcards (list/create/delete + basic study mode)
- Roulette (random topic picker + history save)
- Study History (list/clear)

## Backend Additions

The mobile app uses two new JSON endpoints:

- `api/auth.php` for csrf, login/register/logout, and current user
- `api/dashboard.php` for dashboard stats and recent history

No existing web pages were removed. The web app continues to work.
