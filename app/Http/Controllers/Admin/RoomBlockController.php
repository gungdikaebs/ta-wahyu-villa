<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ReleaseRoomBlockRequest;
use App\Http\Requests\Admin\StoreRoomBlockRequest;
use App\Models\RoomBlock;
use App\Services\VillaAvailability;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RoomBlockController extends Controller
{
    public function __construct(private VillaAvailability $availability) {}

    public function store(StoreRoomBlockRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $ids = [$request->integer('room_id')];

        try {
            DB::transaction(function () use ($ids, $data, $request): void {
                $this->availability->lockRooms($ids);
                if ($data['starts_on'] < today(config('app.villa_timezone'))->toDateString()) {
                    throw ValidationException::withMessages(['starts_on' => 'Tanggal mulai sudah lewat. Pilih tanggal baru.']);
                }
                $this->availability->ensureAvailable($ids, $data['starts_on'], $data['ends_on']);
                RoomBlock::create($data + ['created_by' => $request->user()->id]);
            }, attempts: 3);
        } catch (ValidationException $exception) {
            if (isset($exception->errors()['starts_on'])) {
                throw $exception->errorBag('maintenance');
            }

            return back()->withErrors(['room_id' => 'Kamar sudah terisi atau diblokir pada periode tersebut. Pilih kamar atau tanggal lain.'], 'maintenance')
                ->withInput($data);
        }

        return $this->schedule($data['starts_on'], 'Blok perbaikan berhasil disimpan.');
    }

    public function destroy(ReleaseRoomBlockRequest $request, RoomBlock $block): RedirectResponse
    {
        $date = DB::transaction(function () use ($request, $block): string {
            $this->availability->lockRooms([$block->room_id]);
            $current = RoomBlock::query()->lockForUpdate()->findOrFail($block->id);
            $today = today(config('app.villa_timezone'))->toDateString();
            if ($current->released_at !== null || $current->ends_on->toDateString() <= $today) {
                throw ValidationException::withMessages(['confirm' => 'Blok sudah berakhir atau sudah dibuka.'])->errorBag('maintenance');
            }

            $date = max($today, $current->starts_on->toDateString());
            $current->ends_on = $date;
            $current->released_at = now();
            $current->released_by = $request->user()->id;
            $current->save();

            return $date;
        }, attempts: 3);

        return $this->schedule($date, 'Blok perbaikan dilepas. Kamar tersedia kembali mulai tanggal yang dibuka.');
    }

    private function schedule(string $date, string $message): RedirectResponse
    {
        return to_route('admin.schedule', ['month' => substr($date, 0, 7)])
            ->withFragment('perbaikan')->with('maintenance_status', $message);
    }
}
