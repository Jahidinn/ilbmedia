<?php

namespace App\Filament\Resources;

use App\Models\Package;
use App\Services\Audit;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListPackages extends ListRecords
{
    protected static string $resource = PackageResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->mutateDataUsing(fn (array $data) => PackageResource::normalise($data))
                ->after(fn (Package $record) => Audit::record('package.created', context: ['id' => $record->id])),
        ];
    }
}
