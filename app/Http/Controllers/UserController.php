<?php

namespace App\Http\Controllers;

use App\Models\UserName;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Intervention\Image\Laravel\Facades\Image;

class UserController extends Controller
{
    /**
     * Show the page (form + table). Blade view lives at
     * resources/views/User/userpage.blade.php
     */
    public function create()
    {
        return view('User.userpage');
    }

    /**
     * Shared validation rules for store() and update().
     * $id is null on create, and the user's own id on update
     * (so the unique email rule ignores that user's current row).
     */
    private function validateUser(Request $request, $id = null)
    {
        return Validator::make($request->all(), [
            'first_name' => 'required|string|max:50',
            'last_name'  => 'required|string|max:50',
            'email'      => 'required|email|unique:user_names,email,' . $id,
            'phone'      => 'required|numeric|digits:11',

            // password is required on create, optional on update
            // (leave blank in the form to keep the current password)
            'password'   => $id ? 'nullable|min:8' : 'required|min:8',

            'hobbies'    => 'required|array|min:1',

            // image is optional (keeps old/default image if not sent)
            'image'      => 'nullable|image|mimes:jpg,jpeg,png,gif,webp|max:5120',

            // optional manual crop/rotate metadata, only used if sent
            'rotate'       => 'nullable|integer',
            'crop_x'       => 'nullable|numeric',
            'crop_y'       => 'nullable|numeric',
            'crop_width'   => 'nullable|numeric|min:1',
            'crop_height'  => 'nullable|numeric|min:1',
        ], [
            'first_name.required' => 'First name is required',
            'last_name.required'  => 'Last name is required',

            'email.required' => 'Email is required',
            'email.email'    => 'Enter a valid email',
            'email.unique'   => 'Email already exists',

            'phone.required' => 'Phone number is required',
            'phone.digits'   => 'Phone number must be 11 digits',

            'password.required' => 'Password is required',
            'password.min'      => 'Password must be at least 8 characters',

            'hobbies.required' => 'Select at least one hobby',

            'image.image' => 'File must be an image',
            'image.mimes' => 'Image must be jpg, jpeg, png, gif or webp',
            'image.max'   => 'Image must not exceed 5MB',
        ]);
    }

    /**
     * Process the uploaded image (rotate, crop, resize) and store it
     * on the 'public' disk (storage/app/public/users/...), returning
     * the relative path to save in the DB.
     */
    private function processAndStoreImage(Request $request): string
    {
        $file = $request->file('image');

        $image = Image::read($file);

        // Rotate first, if an angle was sent. The frontend (Cropper.js)
        // usually bakes rotation into the image client-side already,
        // but this covers raw uploads or a separate rotate control too.
        if ($request->filled('rotate') && (int) $request->rotate !== 0) {
            $image->rotate((int) $request->rotate);
        }

        // Optional manual crop coordinates (only used if the frontend
        // sends raw crop numbers instead of a pre-cropped canvas).
        if ($request->filled('crop_width') && $request->filled('crop_height')) {
            $image->crop(
                (int) $request->crop_width,
                (int) $request->crop_height,
                (int) $request->input('crop_x', 0),
                (int) $request->input('crop_y', 0)
            );
        }

        // Standardize the final size for a profile picture (square, cover-fit)
        $image->cover(400, 400);

        // Encode to JPEG to keep file size small and consistent
        $encoded = $image->toJpeg(85);

        $filename = 'users/' . time() . '_' . uniqid() . '.jpg';

        Storage::disk('public')->put($filename, (string) $encoded);

        return $filename;
    }

    /**
     * Delete an image from the public disk unless it's the shared default.
     */
    private function deleteImageIfNotDefault(?string $path): void
    {
        if ($path && $path !== 'users/default.png' && Storage::disk('public')->exists($path)) {
            Storage::disk('public')->delete($path);
        }
    }

    // GET /users - list all users for the table
    public function index()
    {
        $users = UserName::latest()->get();

        return response()->json([
            'status' => true,
            'data'   => $users,
        ]);
    }

    // GET /users/{id} - single user, used to populate the form for editing
    public function show($id)
    {
        $user = UserName::find($id);

        if (!$user) {
            return response()->json([
                'status'  => false,
                'message' => 'User not found',
            ], 404);
        }

        return response()->json([
            'status' => true,
            'data'   => $user,
        ]);
    }

    // POST /users - create (image optional, in the same request)
    public function store(Request $request)
    {
        $validator = $this->validateUser($request);

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'errors' => $validator->errors(),
            ], 422);
        }

        $imagePath = 'users/default.png';

        if ($request->hasFile('image')) {
            $imagePath = $this->processAndStoreImage($request);
        }

        $user = UserName::create([
            'first_name' => $request->first_name,
            'last_name'  => $request->last_name,
            'email'      => $request->email,
            'phone'      => $request->phone,
            'password'   => $request->password, // hashed automatically by the model mutator
            'hobbies'    => implode(',', $request->hobbies),
            'image'      => $imagePath,
        ]);

        return response()->json([
            'status'  => true,
            'message' => 'User saved successfully',
            'data'    => $user,
        ]);
    }

    // PUT /users/{id} - update (image optional, in the same request)
    public function update(Request $request, $id)
    {
        $user = UserName::find($id);

        if (!$user) {
            return response()->json([
                'status'  => false,
                'message' => 'User not found',
            ], 404);
        }

        $validator = $this->validateUser($request, $id);

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'errors' => $validator->errors(),
            ], 422);
        }

        $data = [
            'first_name' => $request->first_name,
            'last_name'  => $request->last_name,
            'email'      => $request->email,
            'phone'      => $request->phone,
            'hobbies'    => implode(',', $request->hobbies),
        ];

        // only touch the password if the user actually typed one
        if ($request->filled('password')) {
            $data['password'] = $request->password;
        }

        // only replace the image if a new one was uploaded
        if ($request->hasFile('image')) {
            $this->deleteImageIfNotDefault($user->image);
            $data['image'] = $this->processAndStoreImage($request);
        }

        $user->update($data);

        return response()->json([
            'status'  => true,
            'message' => 'User updated successfully',
            'data'    => $user,
        ]);
    }

    // DELETE /users/{id} - delete
    public function destroy($id)
    {
        $user = UserName::find($id);

        if (!$user) {
            return response()->json([
                'status'  => false,
                'message' => 'User not found',
            ], 404);
        }

        $this->deleteImageIfNotDefault($user->image);

        $user->delete();

        return response()->json([
            'status'  => true,
            'message' => 'User deleted successfully',
        ]);
    }
}
