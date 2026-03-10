<?php

namespace App\Filament\Resources\Celebrities\Pages;

use Filament\Actions\EditAction;
use Filament\Actions\Action;
use Filament\Support\Enums\Size;
use App\Filament\Resources\Celebrities\CelebritiesResource;
use App\Models\Celebrities;
use Filament\Resources\Pages\ViewRecord;
use Parallax\FilamentComments\Actions\CommentsAction;

/**
 * @property Celebrities $record
 */
class ViewCelebrities extends ViewRecord
{
    private int $count = 0;

    protected static string $resource = CelebritiesResource::class;

    protected function getHeaderActions(): array
    {
        $reactantFacade = $this->record->viaLoveReactant();
        $reactionTotal = $reactantFacade->getReactionTotal();
        $this->count = $reactionTotal->getCount();

        return [
            EditAction::make(),
            CommentsAction::make(),
            Action::make('like')
                ->label('')
                ->iconButton()
                ->action(function (Celebrities $celebrities) {
                    $user = auth()->user();

                    if (! $user) {
                        return;
                    }

                    $reacterFacade = $user->viaLoveReacter();
                    if ($reacterFacade->hasReactedTo($celebrities)) {
                        $reacterFacade->unreactTo($celebrities, 'Like');
                        $this->count--;
                    } else {
                        $reacterFacade->reactTo($celebrities, 'Like');
                        $this->count++;
                    }
                    $celebrities->refresh();
                })->tooltip(function (Celebrities $celebrities) {
                    $user = auth()->user();

                    if (! $user) {
                        return 'Like';
                    }

                    $reactantFacade = $celebrities->viaLoveReactant();

                    return $reactantFacade->isReactedBy($user, 'Like') ? 'Unlike' : 'Like';
                })
                ->icon(function (Celebrities $celebrities) {
                    $user = auth()->user();

                    if (! $user) {
                        return 'ri-heart-line';
                    }

                    $reactantFacade = $celebrities->viaLoveReactant();

                    return $reactantFacade->isReactedBy($user, 'Like') ? 'ri-heart-fill' : 'ri-heart-line';
                })->color('danger')->size(Size::Large)
                ->extraAttributes([
                    'wire:loading.attr'  => 'disabled',
                    'wire:loading.class' => 'cursor-not-allowed opacity-50',
                ]),
            // ->badge(fn() => $this->count)->badgeColor('danger'),
            Action::make('count')->label(function (Celebrities $celebrities) {
                $count = $this->count ?? 0;

                return $count.' Likes';
            })->link()->color('danger')->disabled(),
        ];
    }
}
