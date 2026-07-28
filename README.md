# User CRUD with Image Upload, Crop, Rotate & Resize

## Files in this package

```
database/migrations/2026_07_28_000001_create_user_names_table.php
app/Models/UserName.php
app/Http/Controllers/UserController.php
resources/views/User/userpage.blade.php
routes/web.php   (routes to merge into your existing routes/web.php)
```

## Setup steps

### 1. Copy files into your Laravel project
Copy each file into the matching path in your project (same folder structure).
For `routes/web.php`, just copy the route lines into your existing file —
don't overwrite it if you already have other routes.

### 2. Install Intervention Image (v3)
```bash
composer require intervention/image
```

Intervention Image v3 needs either the **GD** or **Imagick** PHP extension.
Check which one you have:
```bash
php -m | grep -i gd
php -m | grep -i imagick
```
If neither is installed, enable one in `php.ini` (GD is bundled with most PHP
installs and is usually the easier option).

Intervention auto-detects the available driver, so no extra config file is
required. If you want to force a driver explicitly, you can create your own
image service and pass `new Driver()` from either
`Intervention\Image\Drivers\Gd\Driver` or
`Intervention\Image\Drivers\Imagick\Driver` — but the default setup in the
controller works out of the box for most environments.

### 3. Run the migration
```bash
php artisan migrate
```

### 4. Create the storage symlink
```bash
php artisan storage:link
```
This creates `public/storage` → `storage/app/public`, which is what makes
`asset('storage/users/xxxx.jpg')` URLs work.

### 5. Add a default profile image
Place a real image file here:
```
storage/app/public/users/default.png
```
This is shown for any user who hasn't uploaded a picture, and is what the
controller/model fall back to if a stored image path no longer exists on disk.

### 6. Visit the page
```
http://your-app.test/user-page
```

## How the image pipeline works

1. User picks a file → `Cropper.js` loads it into an interactive crop/rotate UI.
2. User rotates and/or drags the crop box, then clicks **Confirm Crop**.
3. Cropper bakes the crop + rotation into a canvas, which is converted to a
   `Blob` (`croppedBlob`) — this is what actually gets uploaded, instead of
   the original raw file.
4. On submit, the blob (or the raw file, if the user skipped cropping) is sent
   as part of a single `FormData` request, along with all the other form
   fields (`first_name`, `hobbies[]`, etc.) — one request, one button.
5. On the backend, `UserController::processAndStoreImage()`:
   - Optionally rotates again if a `rotate` field was sent (covers raw
     uploads with no client-side edit).
   - Optionally applies manual crop coordinates if `crop_x/y/width/height`
     were sent instead of a pre-cropped blob.
   - Forces a consistent `400x400` square output with `$image->cover()`.
   - Encodes as JPEG at 85% quality to keep file size small.
   - Saves it to the `public` disk (`storage/app/public/users/...`).
6. Only the **relative path** (e.g. `users/1699999999_abcd1234.jpg`) is saved
   in the `image` column — never a full URL — so the app can move between
   domains/environments without breaking image links.
7. The `UserName` model appends a computed `image_url` (`asset('storage/...')`)
   and `hobbies_list` (array form of the comma-separated `hobbies` column) to
   every JSON response, so the frontend never has to reconstruct these itself.

## Notes

- Passwords are hashed automatically via a `setPasswordAttribute` mutator on
  the model — controllers just assign `$request->password` directly.
- On update, leaving the password field blank keeps the existing password
  (the request simply omits the `password` key from `$data`).
- Old images are deleted from the `public` disk whenever a user uploads a
  replacement, or when the user is deleted — except the shared
  `users/default.png`, which is never removed.
- Because file uploads use `multipart/form-data`, updates are sent as `POST`
  with a spoofed `_method=PUT` field, since PHP can't reliably parse
  multipart bodies on native `PUT` requests.
