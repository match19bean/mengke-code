<?php

return [
    'event' => [
        'type_role_map' => [
            1  => 'single_discount',
            2  => 'stackable_discount',
            3  => 'gift',
            4  => 'cart_rebate',
            5  => 'cart_rebate',
            6  => 'group_rebate',
            7  => 'exclusive_discount',
            8  => 'exclusive_price',
            20 => 'exclusive_discount',
            21 => 'exclusive_price',
        ],
        'priorities' => [
            'pricing' => [
                'exclusive_price',
                'exclusive_discount',
                'single_discount',
                'stackable_discount',
            ],
            'type_order' => [
                1  => 1,
                2  => 2,
                3  => 3,
                4  => 4,
                5  => 5,
                6  => 6,
                7  => 7,
                8  => 8,
                20 => 20,
                21 => 21,
            ],
        ],
    ],
    'coupon' => [
        'scope_map' => [
            'all'               => 'all',
            'book'              => 'course',
            'ebook'             => 'ebook_only',
            'specific_products' => 'specific_products_only',
        ],
        'code' => [
            'prefixes' => [
                'member'                   => 'MC',
                'promotion'                => '',
                'schedule_register'        => 'RC',
                'schedule_birthday'        => 'BC',
                'schedule_first_purchased' => 'FPC',
                'schedule_line_binding'    => 'LC',
                'schedule_line_keyword'    => 'LC',
                'default'                  => '',
            ],
            'templates' => [
                'schedule_birthday'        => '{prefix}{yy}{user_coord_or:AA}{user_id}{count_alpha}{count}',
                'schedule_first_purchased' => '{prefix}{random:13}{user_coord_or:AA}',
                'default'                  => '{prefix}{random:13}{user_coord_or:AA}',
            ],
            'tokens' => [
                '{prefix}',
                '{yy}',
                '{user_id}',
                '{user_coord}',
                '{count}',
                '{count_alpha}',
                '{random:N}',
                '{user_coord_or:AA}',
            ],
        ],
    ],
    'cart' => [
        'roles' => [
            'discount_types'     => [1, 2, 7, 8, 20, 21],
            'fixed_price_types'  => [8, 21],
            'group_rebate_types' => [6],
            'gift_types'         => [3],
            'rebate_types'       => [4, 5],
        ],
        'gift_resolver' => null,
    ],
];
