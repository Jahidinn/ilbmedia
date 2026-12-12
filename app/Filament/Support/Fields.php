<?php

namespace App\Filament\Support;

use App\Models\Package;
use App\Models\User;
use App\Services\Labels;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Illuminate\Support\Carbon;

class Fields
{
    public static function text(string $key, string $label, int $max = 190): TextInput
    {
        return TextInput::make($key)->label($label)->maxLength($max);
    }

    public static function integer(string $key, string $label, int $max = 10000000, int $min = 0): TextInput
    {
        return TextInput::make($key)->label($label)->integer()->minValue($min)->maxValue($max);
    }

    public static function dateTime(string $key, string $label): DateTimePicker
    {
        return DateTimePicker::make($key)->label($label)->seconds(false)->timezone(config('ilb.timezone'));
    }

    public static function image(string $key, string $label, string $directory = 'website', bool $private = false): FileUpload
    {
        return FileUpload::make($key)->label($label)->disk($private ? 'local' : 'public')->directory($directory)->visibility($private ? 'private' : 'public')->image()
            ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])->maxSize(config('ilb.max_file_kb'))->preventFilePathTampering();
    }

    public static function packages(string $key, string $label): Select
    {
        return Select::make($key)->label($label)->multiple()->searchable()->options(fn () => Package::where('type', 'paid')->orderBy('name')->pluck('name', 'id'));
    }

    public static function status(string $key, string $label): TextColumn
    {
        return TextColumn::make($key)->label($label)->formatStateUsing(fn ($state) => Labels::status($state))->badge();
    }

    public static function packageFilter(string $relation): SelectFilter
    {
        return SelectFilter::make('package')->label('Paket')->options(fn () => Package::orderBy('name')->pluck('name', 'id'))
            ->searchable()->query(fn ($query, $data) => $query->when($data['value'] ?? null,
                fn ($filtered, $id) => $filtered->whereHas($relation, fn ($packages) => $packages->whereKey($id))));
    }

    public static function dateFilter(string $field): Filter
    {
        return Filter::make('period')->label('Periode WIB')->schema([
            DatePicker::make('start')->label('Dari tanggal'),
            DatePicker::make('end')->label('Sampai tanggal'),
        ])->query(function ($query, $data) use ($field) {
            if ($data['start'] ?? null) {
                $query->where($field, '>=', Carbon::parse($data['start'], config('ilb.timezone'))->startOfDay()->utc());
            }
            if ($data['end'] ?? null) {
                $query->where($field, '<=', Carbon::parse($data['end'], config('ilb.timezone'))->endOfDay()->utc());
            }

            return $query;
        });
    }

    public static function people(): array
    {
        return User::where('active', true)->whereNotNull('role_id')->orderBy('name')->pluck('name', 'id')->all();
    }
}
