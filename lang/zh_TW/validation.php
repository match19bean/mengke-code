<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Validation Language Lines
    |--------------------------------------------------------------------------
    |
    | The following language lines contain the default error messages used by
    | the validator class. Some of these rules have multiple versions such
    | as the size rules. Feel free to tweak each of these messages here.
    |
    */

    'accepted'         => ':attribute必須被接受',
    'accepted_if'      => 'The :attribute must be accepted when :other is :value.',
    'active_url'       => ':attribute不是有效的連結',
    'after'            => ':attribute必須是:date之後的日期',
    'after_or_equal'   => ':attribute必須是:date之後或當天的日期',
    'alpha'            => ':attribute只包含字母',
    'alpha_dash'       => ':attribute只包含字母、數字以及底線',
    'alpha_num'        => ':attribute只包含字母以及數字',
    'latin'            => ':attribute 可能只包含 ISO 基本拉丁字母',
    'latin_dash_space' => ':attribute 可能只包含 ISO 基本拉丁字母、數字、破折號、連字符和空格',
    'array'            => ':attribute必須是陣列',
    'before'           => ':attribute必須是:date之前的時間',
    'before_or_equal'  => ':attribute必須是:date之後或當天的日期',
    'between'          => [
        'array'   => ':attribute必須介於:min和:max個項目之間',
        'file'    => ':attribute必須介於:min千和:max千之間',
        'numeric' => ':attribute必須介於:min和:max之間',
        'string'  => ':attribute必須介於:min和:max個字之間',
    ],
    'boolean'           => ':attribute必須是真或假',
    'confirmed'         => ':attribute與確認欄位驗證不符',
    'current_password'  => '與目前密碼不符.',
    'date'              => ':attribute並不是正確的日期',
    'date_equals'       => ':attribute必須是:date當天的日期',
    'date_format'       => ':attribute並乎合:format的格式要求',
    'declined'          => 'The :attribute must be declined.',
    'declined_if'       => 'The :attribute must be declined when :other is :value.',
    'different'         => ':attribute和:other 必須是不一樣的',
    'digits'            => ':attribute必須是:digits位數',
    'digits_between'    => ':attribute必須介於:min位數和:max位數之間',
    'dimensions'        => ':attribute存在錯誤的圖片尺寸 (限制:max_width x :max_height)',
    'distinct'          => ':attribute必須是雙數',
    'doesnt_end_with'   => 'The :attribute may not end with one of the following: :values.',
    'doesnt_start_with' => 'The :attribute may not start with one of the following: :values.',
    'email'             => ':attribute必須是個有效的電子郵件',
    'ends_with'         => ':attribute 必須以下列\":values\"之一結束',
    'enum'              => 'The selected :attribute is invalid.',
    'exists'            => '選取的:attribute無效',
    'file'              => ':attribute必須是個檔案',
    'filled'            => ':attribute必須填寫',
    'gt'                => [
        'array'   => ':attribute 必須有多個 :value 項',
        'file'    => ':attribute 必須大於 :value 千字節',
        'numeric' => ':attribute 必須大於 :value',
        'string'  => ':attribute 必須大於 :value 字符',
    ],
    'gte' => [
        'array'   => ':attribute 必須有 :value 項或更多項',
        'file'    => ':attribute 必須大於或等於 :value 千字節',
        'numeric' => ':attribute 必須大於或等於 :value',
        'string'  => ':attribute 必須大於或等於 :value 字符',
    ],

    'image'     => ':attribute必須是圖片',
    'in'        => '選取的:attribute無效',
    'in_array'  => ':attribute屬性在 :other裡不存在',
    'integer'   => ':attribute必須是整數',
    'ip'        => ':attribute必須是有效的IP地址',
    'ipv4'      => ':attribute 必須是有效的 IPv4 地址',
    'ipv6'      => ':attribute 必須是有效的 IPv6 地址',
    'json'      => ':attribute必須是有效的JSON字串',
    'lowercase' => 'The :attribute must be lowercase.',
    'lt'        => [
        'array'   => ':attribute 必須少於 :value 項',
        'file'    => ':attribute 必須小於 :value 千字節',
        'numeric' => ':attribute 必須小於 :value',
        'string'  => ':attribute 必須小於 :value 字符',
    ],
    'lte' => [
        'array'   => ':attribute 不能超過 :value 項',
        'file'    => ':attribute 必須小於或等於 :value 千字節',
        'numeric' => ':attribute 必須小於或等於 :value',
        'string'  => ':attribute 必須小於或等於 :value 字符',
    ],
    'mac_address' => 'The :attribute must be a valid MAC address.',
    'max'         => [
        'array'   => ':attribute不能大於:max項',
        'file'    => ':attribute不能大於:max kb',
        'numeric' => ':attribute不能大於  :max',
        'string'  => ':attribute不能大於 :max 個字元',
    ],
    'max_digits' => 'The :attribute must not have more than :max digits.',
    'mimes'      => ':attribute 必須是： :values類型的檔案',
    'mimetypes'  => ':attribute 必須是： :values類型的檔案',
    'min'        => [
        'array'   => ':attribute必須至少:min項',
        'file'    => ':attribute必須至少 :min kb',
        'numeric' => ':attribute必須至少 :min',
        'string'  => ':attribute至少輸入 :min 個字元',
    ],
    'min_digits'  => 'The :attribute must have at least :min digits.',
    'multiple_of' => 'The :attribute must be a multiple of :value.',
    'not_in'      => '所選的:attribute是無效的',
    'not_regex'   => ':attribute格式無效',
    'numeric'     => ':attribute必須是個數字',
    'password'    => [
        'letters'       => ':attribute必須至少包含一個字母。',
        'mixed'         => ':attribute必須同時包含一個大寫和一個小寫字母。',
        'numbers'       => ':attribute必須至少包含一個數字。',
        'symbols'       => ':attribute必須至少包含一個符號。',
        'uncompromised' => 'The given :attribute has appeared in a data leak. Please choose a different :attribute.',
    ],
    'present'              => ':attribute的值域必須是現在的',
    'prohibited'           => 'The :attribute field is prohibited.',
    'prohibited_if'        => 'The :attribute field is prohibited when :other is :value.',
    'prohibited_unless'    => 'The :attribute field is prohibited unless :other is in :values.',
    'prohibits'            => 'The :attribute field prohibits :other from being present.',
    'regex'                => ':attribute的格式是失效的',
    'required'             => ':attribute 為必填欄位',
    'required_array_keys'  => 'The :attribute field must contain entries for: :values.',
    'required_if'          => ':attribute的值是必須的',
    'required_if_accepted' => 'The :attribute field is required when :other is accepted.',
    'required_unless'      => '除非:other是在:values裡，則:attribute的值是必須的',
    'required_with'        => '當:values是現在:attribute的值是必須的',
    'required_with_all'    => '當:values是現在:attribute的值是必須的',
    'required_without'     => '當:values不是現在:attribute的值是必須的',
    'required_without_all' => '當沒有:values是現在:attribute的值是必須的',
    'same'                 => ':attribute和:other 必須是相符的',
    'size'                 => [
        'array'   => ':attribute必須包含:size大小的項目',
        'file'    => ':attribute一定是:size千的大小',
        'numeric' => ':attribute一定是:size的大小',
        'string'  => ':attribute一定是:size大小的字',
    ],
    'starts_with' => ':attribute 必須開始於這個值',
    'string'      => ':attribute必須是一串字串',
    'timezone'    => ':attribute必須是一個有效的範圍',
    'unique'      => ':attribute已經被取用',
    'uploaded'    => ':attribute上傳失敗',
    'uppercase'   => 'The :attribute must be uppercase.',
    'url'         => ':attribute的格式是無效的',
    'uuid'        => ':attribute必須是組合法ID',

    /*
    |--------------------------------------------------------------------------
    | Custom Validation Language Lines
    |--------------------------------------------------------------------------
    |
    | Here you may specify custom validation messages for attributes using the
    | convention "attribute.rule" to name the lines. This makes it quick to
    | specify a specific custom language line for a given attribute rule.
    |
    */

    'custom' => [
        'attribute-name' => [
            'rule-name' => 'custom-message',
        ],
    ],
    'reserved_word'                  => ':attribute含保留字',
    'dont_allow_first_letter_number' => '\":input\"欄位輸入第一個字元不得為數字',
    'exceeds_maximum_number'         => ':attribute 超過最大模型長度',
    'db_column'                      => ':attribute必須是符合ISO編碼的拉丁字母、數字，且第一個字元不得為數字',
    'values'                         => [],

    /*
    |--------------------------------------------------------------------------
    | Custom Validation Attributes
    |--------------------------------------------------------------------------
    |
    | The following language lines are used to swap our attribute placeholder
    | with something more reader friendly such as "E-Mail Address" instead
    | of "email". This simply helps us make our message more expressive.
    |
    */

    'attributes' => [
        'password' => '密碼',
        'file'     => '檔案',
    ],
];
