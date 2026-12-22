<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreVillaUnitRequest;
use App\Http\Requests\Admin\UpdateVillaUnitRequest;
use App\Models\VillaUnit;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Throwable;

class VillaUnitController extends Controller
{
    public function index(): View
    {
        return view('admin.villa-units.index', [
            'units' => VillaUnit::query()->orderBy('number')->get(),
        ]);
    }

    public function create(): View
    {
        return view('admin.villa-units.create');
    }

    public function store(StoreVillaUnitRequest $request): RedirectResponse
    {
        $details = $request->safe()->only(['name', 'description', 'facilities', 'capacity', 'nightly_rate']);
        $photoPath = $request->file('photo')?->store('villa-units', 'public');

        if ($photoPath === false) {
            throw ValidationException::withMessages([
                'photo' => 'Foto tidak dapat disimpan. Coba unggah kembali.',
            ]);
        }

        try {
            for ($attempt = 0; $attempt < 5; $attempt++) {
                $number = (int) VillaUnit::query()->max('number') + 1;

                if ($number > 65535) {
                    throw ValidationException::withMessages([
                        'name' => 'Nomor kamar sudah mencapai batas maksimum.',
                    ]);
                }

                try {
                    $unit = new VillaUnit($details + ['number' => $number]);

                    if ($photoPath !== null) {
                        $unit->photo_path = $photoPath;
                    }

                    $unit->save();

                    return redirect()->route('admin.villa-units.index')
                        ->with('status', 'Kamar baru berhasil ditambahkan.');
                } catch (UniqueConstraintViolationException $exception) {
                    if ($attempt === 4) {
                        throw $exception;
                    }
                }
            }
        } catch (Throwable $exception) {
            if ($photoPath !== null) {
                Storage::disk('public')->delete($photoPath);
            }

            throw $exception;
        }

        throw new \LogicException('Nomor kamar tidak dapat dibuat.');
    }

    public function edit(VillaUnit $villaUnit): View
    {
        return view('admin.villa-units.edit', ['unit' => $villaUnit]);
    }

    public function update(UpdateVillaUnitRequest $request, VillaUnit $villaUnit): RedirectResponse
    {
        $details = $request->safe()->only(['name', 'description', 'facilities', 'capacity', 'nightly_rate']);
        $photo = $request->file('photo');

        if ($photo === null) {
            $villaUnit->update($details);
        } else {
            $photoPath = $photo->store('villa-units', 'public');

            if ($photoPath === false) {
                throw ValidationException::withMessages([
                    'photo' => 'Foto tidak dapat disimpan. Coba unggah kembali.',
                ]);
            }

            try {
                $oldPhotoPath = DB::transaction(function () use ($villaUnit, $details, $photoPath): ?string {
                    $unit = VillaUnit::query()->lockForUpdate()->findOrFail($villaUnit->getKey());
                    $oldPhotoPath = $unit->photo_path;
                    $unit->fill($details)->forceFill(['photo_path' => $photoPath])->save();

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

        return redirect()->route('admin.villa-units.index')
            ->with('status', 'Data kamar berhasil disimpan.');
    }
}
