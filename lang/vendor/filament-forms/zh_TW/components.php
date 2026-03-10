<?php

return [

    'builder' => [

        'actions' => [

            'add' => [
                'label' => '增加 :label',
            ],

            'delete' => [
                'label' => '刪除',
            ],

            'move_down' => [
                'label' => '上移',
            ],

            'move_up' => [
                'label' => '下移',
            ],

            'collapse' => [
                'label' => '收起',
            ],

            'expand' => [
                'label' => '展開項目',
            ],

            'collapse_all' => [
                'label' => '收起全部',
            ],

            'expand_all' => [
                'label' => '展開全部',
            ],

        ],

    ],

    'key_value' => [

        'actions' => [

            'add' => [
                'label' => '新增橫列',
            ],

            'delete' => [
                'label' => '刪除橫列',
            ],

        ],

        'fields' => [

            'key' => [
                'label' => '索引鍵',
            ],

            'value' => [
                'label' => '值',
            ],

        ],

    ],

    'markdown_editor' => [

        'toolbar_buttons' => [
            'attach_files' => '附加檔案',
            'bold'         => '粗體',
            'bullet_list'  => '無序清單',
            'code_block'   => '程式碼區塊',
            'edit'         => '編輯',
            'italic'       => '斜體',
            'link'         => '連結',
            'ordered_list' => '有序清單',
            'preview'      => '預覽',
            'strike'       => '刪除線',
        ],

    ],

    'repeater' => [

        'actions' => [

            'add' => [
                'label' => '增加 :label',
            ],

            'delete' => [
                'label' => '刪除',
            ],

            'move_down' => [
                'label' => '下移',
            ],

            'move_up' => [
                'label' => '上移',
            ],

            'collapse' => [
                'label' => '收起',
            ],

            'expand' => [
                'label' => '展開',
            ],

            'collapse_all' => [
                'label' => '收起全部',
            ],

            'expand_all' => [
                'label' => '展開全部',
            ],

        ],

    ],

    'rich_editor' => [

        'dialogs' => [

            'link' => [

                'actions' => [
                    'link'   => '連結',
                    'unlink' => '取消連結',
                ],

                'label' => 'URL',

                'placeholder' => '輸入 URL',

            ],

        ],

        'toolbar_buttons' => [
            'attach_files' => '附加檔案',
            'blockquote'   => '引用區塊',
            'bold'         => '粗體',
            'bullet_list'  => '有序清單',
            'code_block'   => '程式碼區塊',
            'h1'           => '大標題',
            'h2'           => '小標題',
            'h3'           => '附標題',
            'italic'       => '斜體',
            'link'         => '連結',
            'ordered_list' => '有序清單',
            'redo'         => '取消復原',
            'strike'       => '刪除線',
            'undo'         => '復原',
        ],

    ],

    'select' => [

        'actions' => [

            'create_option' => [

                'modal' => [

                    'heading' => '建立',

                    'actions' => [

                        'create' => [
                            'label' => '建立',
                        ],

                    ],

                ],

            ],

        ],

        'boolean' => [
            'true'  => '是',
            'false' => '否',
        ],

        'loading_message' => '載入中...',

        'no_search_results_message' => '未有符合該選項的搜尋結果。',

        'placeholder' => '選擇選項',

        'searching_message' => '搜尋中...',

        'search_prompt' => '輸入以搜尋...',

        'max_items_message' => '限定選取 :count 項',

    ],

    'tags_input' => [
        'placeholder' => '新增標籤',
    ],

    'wizard' => [

        'actions' => [

            'previous_step' => [
                'label' => '返回',
            ],

            'next_step' => [
                'label' => '繼續',
            ],

        ],

    ],

    'file_upload' => [

        'editor' => [

            'actions' => [

                'cancel' => [
                    'label' => '取消',
                ],

                'drag_crop' => [
                    'label' => '裁切',
                ],

                'drag_move' => [
                    'label' => '移動',
                ],

                'flip_horizontal' => [
                    'label' => '水平翻轉圖片',
                ],

                'flip_vertical' => [
                    'label' => '垂直翻轉圖片',
                ],

                'move_down' => [
                    'label' => '下移圖片',
                ],

                'move_left' => [
                    'label' => '左移圖片',
                ],

                'move_right' => [
                    'label' => '右移圖片',
                ],

                'move_up' => [
                    'label' => '上移圖片',
                ],

                'reset' => [
                    'label' => '重設',
                ],

                'rotate_left' => [
                    'label' => '向左旋轉圖片',
                ],

                'rotate_right' => [
                    'label' => '向右旋轉圖片',
                ],

                'set_aspect_ratio' => [
                    'label' => '設定長寬比為 :ratio',
                ],

                'save' => [
                    'label' => '儲存',
                ],

                'zoom_100' => [
                    'label' => '將圖片縮放至 100%',
                ],

                'zoom_in' => [
                    'label' => '放大',
                ],

                'zoom_out' => [
                    'label' => '縮小',
                ],

            ],

            'fields' => [

                'height' => [
                    'label' => '高度',
                    'unit'  => 'px',
                ],

                'rotation' => [
                    'label' => '旋轉',
                    'unit'  => '度',
                ],

                'width' => [
                    'label' => '寬度',
                    'unit'  => 'px',
                ],

                'x_position' => [
                    'label' => '水平位置',
                    'unit'  => 'px',
                ],

                'y_position' => [
                    'label' => '垂直位置',
                    'unit'  => 'px',
                ],

            ],

            'aspect_ratios' => [

                'label' => '長寬比',

                'no_fixed' => [
                    'label' => '自由比例',
                ],

            ],

            'svg' => [

                'messages' => [
                    'confirmation' => "不建議編輯 SVG 檔案，因為在縮放時可能導致畫質下降。\n你確定要繼續嗎？",
                    'disabled'     => '已停用 SVG 檔案編輯，因為在縮放時可能導致畫質下降。',
                ],

            ],

        ],

    ]


];
