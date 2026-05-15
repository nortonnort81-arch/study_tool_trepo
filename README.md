# Study Tool

Study Tool is a PHP + MySQL study management system with a React Native Android mobile app workspace.

## Included Projects

- `api`, `auth`, `pages`, `includes`, `config`: PHP web app and JSON APIs
- `react-native-app`: Expo React Native client for Android

## Local Setup

1. Start Apache and MySQL in XAMPP.
2. Import `database/schema.sql` into MySQL if needed.
3. Open the web app at `http://localhost/study_tool`.

## React Native Mobile App

```bash
cd react-native-app
npm install
npm run android
```

Set API base URL in `react-native-app/src/api/config.ts`:

- Android emulator: `http://10.0.2.2/study_tool`
- Physical device: `http://<your-lan-ip>/study_tool`
