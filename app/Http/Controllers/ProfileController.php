<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdatePasswordRequest;
use App\Http\Requests\UpdateProfileRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Throwable;

class ProfileController extends Controller
{
    public function edit(Request $request): View
    {
        return view('profile.edit', [
            'user' => $request->user(),
        ]);
    }

    public function update(UpdateProfileRequest $request): RedirectResponse
    {
        $user = $request->user();
        $details = $request->safe()->only(['name', 'email', 'phone']);
        $photo = $request->file('photo');

        if ($photo === null) {
            DB::transaction(function () use ($user, $details): void {
                $locked = User::query()->lockForUpdate()->findOrFail($user->getKey());
                $locked->fill($details);

                if ($locked->isDirty('email')) {
                    $locked->email_verified_at = null;
                }

                $locked->save();
            });
        } else {
            $photoPath = $photo->store('avatars', 'public');

            if ($photoPath === false) {
                throw ValidationException::withMessages([
                    'photo' => __('Foto tidak dapat disimpan. Coba unggah kembali.'),
                ]);
            }

            try {
                $oldPhotoPath = DB::transaction(function () use ($user, $details, $photoPath): ?string {
                    $locked = User::query()->lockForUpdate()->findOrFail($user->getKey());
                    $oldPhotoPath = $locked->photo_path;
                    $locked->fill($details);

                    if ($locked->isDirty('email')) {
                        $locked->email_verified_at = null;
                    }

                    $locked->forceFill(['photo_path' => $photoPath])->save();

                    return $oldPhotoPath;
                });
            } catch (Throwable $exception) {
                Storage::disk('public')->delete($photoPath);

                throw $exception;
            }

            if ($oldPhotoPath !== null) {
                Storage::disk('public')->delete($oldPhotoPath);
            }
        }

        return redirect()->route('profile.edit')
            ->with('status', __('Profil berhasil diperbarui.'));
    }

    public function updatePassword(UpdatePasswordRequest $request): RedirectResponse
    {
        $request->user()->update([
            'password' => $request->validated('password'),
        ]);

        return redirect()->route('profile.edit')
            ->with('password_status', __('Kata sandi berhasil diperbarui.'));
    }

    public function destroyPhoto(Request $request): RedirectResponse
    {
        $user = $request->user();

        $oldPhotoPath = DB::transaction(function () use ($user): ?string {
            $locked = User::query()->lockForUpdate()->findOrFail($user->getKey());
            $oldPhotoPath = $locked->photo_path;

            if ($oldPhotoPath !== null) {
                $locked->forceFill(['photo_path' => null])->save();
            }

            return $oldPhotoPath;
        });

        if ($oldPhotoPath !== null) {
            Storage::disk('public')->delete($oldPhotoPath);
        }

        return redirect()->route('profile.edit')
            ->with('status', __('Foto profil berhasil dihapus.'));
    }
}
