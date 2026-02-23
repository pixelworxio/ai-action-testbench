<?php

declare(strict_types=1);

namespace App\Filament\Resources\Posts\Schemas;

use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Schema;
use Pixelworxio\FilamentAiAction\Infolists\AgentResultEntry;

class PostInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextEntry::make('title'),
                TextEntry::make('author'),
                TextEntry::make('status')->badge(),
                TextEntry::make('body')->columnSpanFull(),
                AgentResultEntry::make('ai_summary')
                    ->label('AI Summary')
                    ->markdown()
                    ->visible(fn ($record) => filled($record->ai_summary))
                    ->columnSpanFull(),
            ]);
    }
}
