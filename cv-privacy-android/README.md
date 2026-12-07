# HireMe Studio CV for Android

An installable Android app with a native Activity, Android document picker and
native PNG saving. The existing editor runs inside an offline Android WebView;
the screens are not rewritten as Jetpack Compose widgets.

Requires Android 10 or later and an updated Android System WebView. There is no
INTERNET permission, database, account or upload endpoint. The app stores images
only when you choose a destination in the Android save dialog. Source images
stay unchanged. Unsaved edits are cleared when the app is closed.

Launcher icon: the existing HireMe apple-touch favicon from the website.

## Install

Transfer `HireMe-Studio-CV.apk` to your phone and open it. Android may ask you to
allow this particular installer to install an app. This is a debug-signed APK
for direct installation/testing, not a Google Play release.

## Use

Choose Un CV or Avant / Après. Import JPG, PNG or WebP images using the Android
picker, cover personal information, and use preview. Download opens Android's
save dialog, where you select the folder. Combined images can be horizontal or
vertical. PDF/Word files must first be converted to images.

## Build

Open this folder in Android Studio with Android SDK 35 and JDK 17 or 20. Use
Gradle 8.11.1 and Android Gradle Plugin 8.9.1. Run `gradle assembleDebug`.
The generated APK is `app/build/outputs/apk/debug/app-debug.apk`.

The web editor files are bundled under `app/src/main/assets/`. If the standalone
studio is updated, copy its index.html, studio.css and studio.js into that folder
before rebuilding. Production distribution needs a private release signing key;
do not publish the debug build to Google Play.
