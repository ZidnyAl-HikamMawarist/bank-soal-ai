<?php

namespace App\Support;

use Illuminate\Contracts\View\View;

/**
 * Renderer halaman aplikasi: meneruskan payload controller sebagai variabel view Blade.
 */
final class Page
{
    public static function render(string $page, array $data = []): View
    {
        return view(self::viewName($page), $data);
    }

    /**
     * 'Banks/Index' -> 'banks.index' agar nama view selalu cocok dengan file
     * resources/views/banks/index.blade.php di Linux maupun Windows.
     */
    public static function viewName(string $page): string
    {
        return strtolower(str_replace(['/', '\\'], '.', $page));
    }
}
