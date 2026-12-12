<?php

namespace App\Filament\Resources\ActivityLogs;

use App\Filament\Resources\ActivityLogs\Pages\ManageActivityLogs;
use App\Support\RoleAccess;
use BackedEnum;
use Filament\Actions\ViewAction;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Spatie\Activitylog\Models\Activity;
use UnitEnum;

class ActivityLogResource extends Resource
{
    protected static ?string $model = Activity::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentList;

    protected static ?int $navigationSort = 2;

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return __('System');
    }

    public static function getNavigationLabel(): string
    {
        return __('Activity Log');
    }

    public static function getModelLabel(): string
    {
        return __('Activity');
    }

    public static function getPluralModelLabel(): string
    {
        return __('Activity Log');
    }

    public static function canViewAny(): bool
    {
        return RoleAccess::allows(RoleAccess::ADMIN_ONLY);
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            Section::make(__('Activity Details'))
                ->columns(3)
                ->columnSpanFull()
                ->schema([
                    TextEntry::make('created_at')->label(__('Time'))->dateTime(),
                    TextEntry::make('causer.name')->label(__('User'))->default(__('System')),
                    TextEntry::make('event')->label(__('Event'))->badge(),
                    TextEntry::make('subject_type')
                        ->label(__('Module'))
                        ->formatStateUsing(fn (?string $state): string => $state ? class_basename($state) : '-'),
                    TextEntry::make('subject_id')->label(__('Record ID'))->default('-'),
                    TextEntry::make('description')->label(__('Description')),
                    TextEntry::make('properties')
                        ->label(__('Changes'))
                        ->state(fn (Activity $record): string => json_encode($record->properties?->toArray() ?? [], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) ?: '{}')
                        ->columnSpanFull(),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('created_at')->label(__('Time'))->dateTime('d M Y H:i')->sortable(),
                TextColumn::make('causer.name')->label(__('User'))->placeholder(__('System'))->searchable(),
                TextColumn::make('event')
                    ->label(__('Event'))
                    ->badge()
                    ->color(fn (?string $state): string => match ($state) {
                        'created' => 'success',
                        'updated' => 'warning',
                        'deleted' => 'danger',
                        default => 'gray',
                    }),
                TextColumn::make('subject_type')
                    ->label(__('Module'))
                    ->formatStateUsing(fn (?string $state): string => $state ? class_basename($state) : '-')
                    ->badge()
                    ->color('info'),
                TextColumn::make('subject_id')->label(__('ID'))->alignCenter(),
                TextColumn::make('description')->label(__('Description'))->searchable()->limit(40),
            ])
            ->filters([
                SelectFilter::make('event')->label(__('Event'))->options([
                    'created' => __('Created'),
                    'updated' => __('Updated'),
                    'deleted' => __('Deleted'),
                ]),
            ])
            ->defaultSort('id', 'desc')
            ->recordActions([ViewAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageActivityLogs::route('/')];
    }
}
