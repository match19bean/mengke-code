<?php

return [

    'column_toggle' => [

        'heading' => '顯示欄位',

    ],

    'fields' => [

        'search' => [
            'label'       => '搜尋',
            'placeholder' => '搜尋',
            'indicator'   => '搜尋',
        ],

    ],

    'actions' => [

        'filter' => [
            'label' => '篩選',
        ],

        'open_bulk_actions' => [
            'label' => '批次處理',
        ],

        'toggle_columns' => [
            'label' => '顯示／隱藏直列',
        ],

        'enable_reordering' => [
            'label' => '排序資料',
        ],

        'disable_reordering' => [
            'label' => '完成排序',
        ],

    ],

    'empty' => [
        'heading'     => '未找到資料',
        'description' => '點選 新增 建立新的 :model.',
    ],

    'filters' => [

        'heading' => '篩選',

        'indicator' => '套用篩選',

        'actions' => [

            'apply' => [
                'label' => '套用篩選',
            ],

            'remove' => [
                'label' => '移除篩選',
            ],

            'remove_all' => [
                'label'   => '移除所有篩選',
                'tooltip' => '移除所有篩選',
            ],

            'reset' => [
                'label' => '重設篩選',
            ],

        ],

        'multi_select' => [
            'placeholder' => '全部',
        ],

        'select' => [
            'placeholder' => '全部',
        ],

        'trashed' => [

            'label' => '已刪除的資料',

            'only_trashed' => '僅顯示已刪除的資料',

            'with_trashed' => '包含已刪除的資料',

            'without_trashed' => '不含已刪除的資料',

        ],

    ],

    'selection_indicator' => [

        'selected_count' => '已選擇 :count 個項目',

        'actions' => [

            'select_all' => [
                'label' => '選擇全部 :count 項',
            ],

            'deselect_all' => [
                'label' => '取消選擇全部',
            ],

        ],

    ],

    'reorder_indicator' => '可拖拉項目調整排序',

    'sorting' => [

        'fields' => [

            'column' => [
                'label' => '排序欄位',
            ],

            'direction' => [

                'label' => '排序方向',

                'options' => [
                    'asc'  => '順序',
                    'desc' => '倒序',
                ],

            ],

        ],

    ],

];
