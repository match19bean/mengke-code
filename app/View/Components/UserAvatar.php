<?php

namespace App\View\Components;

use Closure;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;
use Illuminate\Database\Eloquent\Model;

class UserAvatar extends Component
{
    public readonly string $avatarUrl;

    /**
     * Create a new component instance.
     */
    public function __construct(
        public Model $user,
        public string $width = 'w-32',
        public string $height = 'h-32',
    ) {
        if (! method_exists($user, 'getFirstMediaUrl')) {
            $this->avatarUrl = '/assets/img/celebrities/blank.png';

            return;
        }

        $avatarUrl = $user->getFirstMediaUrl('avatars');

        // 在後端處理 avatar 的 URL 判斷邏輯
        $this->avatarUrl = ! empty($avatarUrl)
            ? $avatarUrl
            : '/assets/img/celebrities/blank.png';
    }

    /**
     * Get the view / contents that represent the component.
     */
    public function render(): View|Closure|string
    {
        /** @var view-string $view */
        $view = 'components.user-avatar';

        return view($view);
    }
}
