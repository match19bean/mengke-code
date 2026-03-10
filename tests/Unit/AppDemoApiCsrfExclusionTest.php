<?php

it('excludes app demo auth endpoints from csrf validation', function (): void {
    $bootstrap = file_get_contents(base_path('bootstrap/app.php'));

    expect($bootstrap)
        ->toContain("'api/v1/app/login'")
        ->toContain("'api/v1/app/logout'")
        ->toContain("'api/v1/epub-reader/*'");
});
