<?php

namespace App\Filament\Resources\Categories\Pages;

use App\Filament\Resources\Categories\CategoryResource;
use App\Models\Category;
use Filament\Resources\Pages\CreateRecord;

class CreateCategory extends CreateRecord
{
    protected static string $resource = CategoryResource::class;

    /** A slug a névből (utána nem változik); az új kategória a sor végére kerül. */
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        return [
            ...$data,
            'slug' => CategoryResource::ujSlug($data['name_hu']),
            'sort' => (int) Category::query()->max('sort') + 1,
        ];
    }

    protected function getCreatedNotificationTitle(): ?string
    {
        return 'Kategória felvéve — a sor végére került. Egy programgazda akkor küldhet bele, ha a Programgazdák lapján hozzárendeled.';
    }
}
