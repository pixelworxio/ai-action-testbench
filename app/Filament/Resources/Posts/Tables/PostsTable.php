<?php

declare(strict_types=1);

namespace App\Filament\Resources\Posts\Tables;

use App\Ai\Agents\SummarizePostAgent;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Pixelworxio\FilamentAiAction\AiAction;

class PostsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('title')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('author')
                    ->sortable(),
                TextColumn::make('status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'published' => 'success',
                        default => 'gray',
                    }),
                IconColumn::make('ai_summary')
                    ->boolean()
                    ->trueIcon('heroicon-o-sparkles')
                    ->trueColor('warning')
                    ->falseIcon('heroicon-o-minus')
                    ->falseColor('gray'),
            ])
            ->filters([])
            ->recordActions([
                AiAction::make('summarize')
                    ->label('Summarize')
                    ->icon('heroicon-o-sparkles')
                    ->agent(SummarizePostAgent::class)
                    ->stream()
                    ->withUserInstruction('Focus on anything specific? (optional)')
                    ->persistResultTo('ai_summary'),
                ViewAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
