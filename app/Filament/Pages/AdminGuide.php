<?php

namespace App\Filament\Pages;

use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;

class AdminGuide extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedQuestionMarkCircle;

    protected static ?string $slug = 'panduan-admin';

    protected static ?string $title = 'Panduan Admin';

    protected static string|\UnitEnum|null $navigationGroup = 'Bantuan';

    protected string $view = 'filament.admin-guide';
}
