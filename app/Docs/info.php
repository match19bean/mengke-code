<?php

namespace App\Docs;

use OpenApi\Attributes as OA;

#[OA\Info(
    version: '1.0.0',
    description: 'Content Integration API Documentation',
    title: 'Content Integration API'
)]
#[OA\Server(url: '/')]
class info {}
