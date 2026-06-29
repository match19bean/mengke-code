<?php

namespace App\Docs;

use OpenApi\Attributes as OA;

#[OA\SecurityScheme(
    securityScheme: 'Authorization',
    type: 'apiKey',
    name: 'Authorization',
    in: 'header'
)]
class security {}
