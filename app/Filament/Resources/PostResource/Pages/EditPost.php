<?php namespace App\Filament\Resources\PostResource\Pages;
use App\Filament\Resources\PostResource;
use Filament\Actions; use Filament\Resources\Pages\EditRecord;
class EditPost extends EditRecord { protected static string $resource = PostResource::class;
    protected function getHeaderActions(): array
    {
        return [
            // after publishing, refresh the form so the toggle and date show the new values
            PostResource::publishNowAction(Actions\Action::class)
                ->after(fn () => $this->refreshFormData(['is_published', 'published_at'])),
            Actions\DeleteAction::make(),
        ];
    }
    protected function getRedirectUrl(): string { return $this->getResource()::getUrl('index'); } }
