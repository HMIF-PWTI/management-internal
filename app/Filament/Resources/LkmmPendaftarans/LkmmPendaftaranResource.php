<?php

namespace App\Filament\Resources\LkmmPendaftarans;

use App\Filament\Resources\LkmmPendaftarans\Pages\ListLkmmPendaftarans;
use App\Filament\Resources\LkmmPendaftarans\Pages\ViewLkmmPendaftaran;
use App\Filament\Resources\LkmmPendaftarans\Tables\LkmmPendaftaransTable;
use App\Models\LkmmPendaftaran;
use App\Models\User;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class LkmmPendaftaranResource extends Resource
{
    protected static ?string $model = LkmmPendaftaran::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedAcademicCap;

    protected static ?string $navigationLabel = 'LKMM Pendaftaran';

    protected static ?string $pluralModelLabel = 'Pendaftar LKMM';

    protected static ?string $modelLabel = 'Pendaftar LKMM';

    protected static string|\UnitEnum|null $navigationGroup = 'LKMM';

    protected static ?int $navigationSort = 20;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([]);
    }

    public static function table(Table $table): Table
    {
        return LkmmPendaftaransTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListLkmmPendaftarans::route('/'),
            'view'  => ViewLkmmPendaftaran::route('/{record}'),
        ];
    }

    public static function canAccess(): bool
    {
        return static::isSuperAdmin();
    }

    public static function canViewAny(): bool
    {
        return static::isSuperAdmin();
    }

    public static function canView(Model $record): bool
    {
        return static::isSuperAdmin();
    }

    public static function canCreate(): bool
    {
        return static::isSuperAdmin();
    }

    public static function canEdit(Model $record): bool
    {
        return static::isSuperAdmin();
    }

    public static function canDelete(Model $record): bool
    {
        return static::isSuperAdmin();
    }

    public static function canDeleteAny(): bool
    {
        return static::isSuperAdmin();
    }

    private static function isSuperAdmin(): bool
    {
        /** @var User|null $user */
        $user = Auth::user();

        if (! $user) {
            return false;
        }

        $user->loadMissing('divisi');

        return strtolower(trim((string) $user->divisi?->singkatan)) === 'superadmin';
    }
}

