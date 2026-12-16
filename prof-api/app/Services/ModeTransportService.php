<?php

namespace App\Services;

use App\Models\ModeTransport;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class ModeTransportService
{
    public function listModeTransports()
    {
        return ModeTransport::with('priceLists')
            ->orderBy('id')
            ->get();
    }

    public function findModeTransport(int $id): ModeTransport
    {
        return ModeTransport::with('priceLists')->findOrFail($id);
    }

    public function createModeTransport(array $data): ModeTransport
    {
        return DB::transaction(function () use ($data) {
            $mode = ModeTransport::create([
                'name' => $data['name'],
                'characteristics' => $data['characteristics'],
            ]);

            $mode->priceLists()->create($data['price_list']);

            return $mode->load('priceLists');
        });
    }

    public function updateModeTransport(int $id, array $data): ModeTransport
    {
        $mode = ModeTransport::findOrFail($id);

        if ($mode->vehicles()->exists()) {
            throw new RuntimeException('Нельзя обновить вид техники, у которого есть привязанные машины');
        }

        DB::transaction(function () use ($mode, $data) {
            if (isset($data['name'])) {
                $mode->name = $data['name'];
            }

            if (isset($data['characteristics'])) {
                $mode->characteristics = $data['characteristics'];
            }

            $mode->save();

            if (isset($data['price_list'])) {
                $mode->priceLists()->updateOrCreate(
                    ['mode_transport_id' => $mode->id],
                    $data['price_list']
                );
            }
        });

        return $mode->load('priceLists');
    }

    public function deleteModeTransport(int $id): void
    {
        $mode = ModeTransport::findOrFail($id);

        if ($mode->vehicles()->exists()) {
            throw new RuntimeException('Нельзя удалить вид техники, у которого есть привязанные машины');
        }

        $mode->delete();
    }
}
