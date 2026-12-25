<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\DestinationRequest;
use App\Models\Destination;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Throwable;

class DestinationController extends Controller
{
    public function index(): View
    {
        return view('admin.destinations.index', [
            'destinations' => Destination::query()->orderBy('position')->orderBy('id')->get(),
        ]);
    }

    public function create(): View
    {
        return view('admin.destinations.form', ['destination' => new Destination]);
    }

    public function edit(Destination $destination): View
    {
        return view('admin.destinations.form', compact('destination'));
    }

    public function store(DestinationRequest $request): RedirectResponse
    {
        return $this->save($request, new Destination);
    }

    public function update(DestinationRequest $request, Destination $destination): RedirectResponse
    {
        return $this->save($request, $destination);
    }

    private function save(DestinationRequest $request, Destination $destination): RedirectResponse
    {
        $path = $request->file('photo')?->store('destinations', 'public');

        if ($path === false) {
            throw ValidationException::withMessages(['photo' => 'Foto gagal disimpan. Silakan coba lagi.']);
        }

        try {
            $previous = DB::transaction(function () use ($destination, $request, $path): ?string {
                $record = $destination->exists
                    ? Destination::query()->lockForUpdate()->findOrFail($destination->id)
                    : $destination;
                $old = $record->photo_path;
                $record->fill($request->details());
                $record->photo_path = $path ?? $old;
                $record->save();

                return $old;
            });
        } catch (Throwable $exception) {
            if ($path !== null) {
                Storage::disk('public')->delete($path);
            }

            throw $exception;
        }

        if ($path !== null && $previous !== null && str_starts_with($previous, 'destinations/')) {
            Storage::disk('public')->delete($previous);
        }

        return to_route('admin.destinations.index')->with('status', 'Destinasi berhasil disimpan.');
    }
}
