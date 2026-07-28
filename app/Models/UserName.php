<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

class UserName extends Model
{
    use HasFactory;

    protected $table = 'user_names';

    protected $fillable = [
        'first_name',
        'last_name',
        'email',
        'phone',
        'password',
        'hobbies',
        'image',
    ];

    protected $hidden = [
        'password',
    ];

    /**
     * Automatically hash the password whenever it's set,
     * so controllers never need to call Hash::make() themselves.
     */
    protected function setPasswordAttribute($value): void
    {
        if (!empty($value)) {
            $this->attributes['password'] = Hash::make($value);
        }
    }

    /**
     * Expose hobbies as an array to the frontend (hobbies_list),
     * while keeping the DB column a simple comma-separated string.
     */
    public function getHobbiesListAttribute(): array
    {
        return $this->hobbies
            ? array_filter(array_map('trim', explode(',', $this->hobbies)))
            : [];
    }

    /**
     * Full public URL to the stored image, falling back to a default
     * image if none is set or the file no longer exists on disk.
     */
    public function getImageUrlAttribute(): string
    {
        if ($this->image && Storage::disk('public')->exists($this->image)) {
            return asset('storage/' . $this->image);
        }

        return asset('storage/users/default.png');
    }

    /**
     * Include the computed attributes automatically when the model
     * is converted to JSON (e.g. in API responses).
     */
    protected $appends = [
        'hobbies_list',
        'image_url',
    ];
}
