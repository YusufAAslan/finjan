<?php

return [

    /*
    |--------------------------------------------------------------------------
    | رسائل التحقق من الصحة
    |--------------------------------------------------------------------------
    */

    'accepted'             => 'يجب قبول حقل :attribute.',
    'accepted_if'          => 'يجب قبول حقل :attribute عندما يكون :other هو :value.',
    'active_url'           => 'يجب أن يكون :attribute رابطاً صحيحاً.',
    'after'                => 'يجب أن يكون :attribute تاريخاً بعد :date.',
    'after_or_equal'       => 'يجب أن يكون :attribute تاريخاً بعد أو يساوي :date.',
    'alpha'                => 'يجب أن يحتوي :attribute على أحرف فقط.',
    'alpha_dash'           => 'يجب أن يحتوي :attribute على أحرف وأرقام وشرطات فقط.',
    'alpha_num'            => 'يجب أن يحتوي :attribute على أحرف وأرقام فقط.',
    'array'                => 'يجب أن يكون :attribute مصفوفة.',
    'ascii'                => 'يجب أن يحتوي حقل :attribute على أحرف أحادية البايت وأرقام ورموز فقط.',
    'before'               => 'يجب أن يكون :attribute تاريخاً قبل :date.',
    'before_or_equal'      => 'يجب أن يكون :attribute تاريخاً قبل أو يساوي :date.',
    'between'              => [
        'array'   => 'يجب أن يحتوي :attribute على :min إلى :max عنصر.',
        'file'    => 'يجب أن يكون حجم ملف :attribute بين :min و :max كيلوبايت.',
        'numeric' => 'يجب أن تكون قيمة :attribute بين :min و :max.',
        'string'  => 'يجب أن يكون طول نص :attribute بين :min و :max محرف.',
    ],
    'boolean'              => 'يجب أن تكون قيمة حقل :attribute صحيحة أو خاطئة.',
    'can'                  => 'حقل :attribute يحتوي على قيمة غير مصرح بها.',
    'confirmed'            => 'تأكيد :attribute غير متطابق.',
    'current_password'     => 'كلمة المرور غير صحيحة.',
    'date'                 => ':attribute ليس تاريخاً صحيحاً.',
    'date_equals'          => 'يجب أن يكون :attribute تاريخاً مساوياً لـ :date.',
    'date_format'          => ':attribute لا يتطابق مع الصيغة :format.',
    'decimal'              => 'يجب أن يحتوي حقل :attribute على :decimal خانة عشرية.',
    'declined'             => 'يجب رفض :attribute.',
    'declined_if'          => 'يجب رفض :attribute عندما يكون :other هو :value.',
    'different'            => 'يجب أن يختلف :attribute عن :other.',
    'digits'               => 'يجب أن يتكون :attribute من :digits رقم.',
    'digits_between'       => 'يجب أن يتكون :attribute من :min إلى :max رقم.',
    'dimensions'           => 'أبعاد صورة :attribute غير صالحة.',
    'distinct'             => 'حقل :attribute يحتوي على قيمة مكررة.',
    'doesnt_end_with'      => 'يجب ألا ينتهي حقل :attribute بأحد القيم التالية: :values.',
    'doesnt_start_with'    => 'يجب ألا يبدأ حقل :attribute بأحد القيم التالية: :values.',
    'email'                => 'يجب أن يكون :attribute عنوان بريد إلكتروني صحيحاً.',
    'ends_with'            => 'يجب أن ينتهي :attribute بأحد القيم التالية: :values.',
    'enum'                 => 'القيمة المختارة لـ :attribute غير صالحة.',
    'exists'               => 'القيمة المختارة لـ :attribute غير صالحة.',
    'extensions'           => 'يجب أن يكون لحقل :attribute أحد الامتدادات التالية: :values.',
    'file'                 => 'يجب أن يكون :attribute ملفاً.',
    'filled'               => 'حقل :attribute إلزامي.',
    'gt'                   => [
        'array'   => 'يجب أن يحتوي :attribute على أكثر من :value عنصر.',
        'file'    => 'يجب أن يكون حجم ملف :attribute أكبر من :value كيلوبايت.',
        'numeric' => 'يجب أن تكون قيمة :attribute أكبر من :value.',
        'string'  => 'يجب أن يكون طول نص :attribute أكبر من :value محرف.',
    ],
    'gte'                  => [
        'array'   => 'يجب أن يحتوي :attribute على :value عنصر أو أكثر.',
        'file'    => 'يجب أن يكون حجم ملف :attribute أكبر من أو يساوي :value كيلوبايت.',
        'numeric' => 'يجب أن تكون قيمة :attribute أكبر من أو تساوي :value.',
        'string'  => 'يجب أن يكون طول نص :attribute أكبر من أو يساوي :value محرف.',
    ],
    'hex_color'            => 'يجب أن يكون حقل :attribute لوناً سداسيًا عشريًا صالحًا.',
    'image'                => 'يجب أن يكون :attribute صورة.',
    'in'                   => 'القيمة المختارة لـ :attribute غير صالحة.',
    'in_array'             => 'حقل :attribute غير موجود في :other.',
    'integer'              => 'يجب أن يكون :attribute عدداً صحيحاً.',
    'ip'                   => 'يجب أن يكون :attribute عنوان IP صحيحاً.',
    'ipv4'                 => 'يجب أن يكون :attribute عنوان IPv4 صحيحاً.',
    'ipv6'                 => 'يجب أن يكون :attribute عنوان IPv6 صحيحاً.',
    'json'                 => 'يجب أن يكون :attribute نص JSON صحيحاً.',
    'list'                 => 'يجب أن يكون حقل :attribute قائمة.',
    'lowercase'            => 'يجب أن يكون حقل :attribute بأحرف صغيرة.',
    'lt'                   => [
        'array'   => 'يجب أن يحتوي :attribute على أقل من :value عنصر.',
        'file'    => 'يجب أن يكون حجم ملف :attribute أقل من :value كيلوبايت.',
        'numeric' => 'يجب أن تكون قيمة :attribute أقل من :value.',
        'string'  => 'يجب أن يكون طول نص :attribute أقل من :value محرف.',
    ],
    'lte'                  => [
        'array'   => 'يجب ألا يحتوي :attribute على أكثر من :value عنصر.',
        'file'    => 'يجب أن يكون حجم ملف :attribute أقل من أو يساوي :value كيلوبايت.',
        'numeric' => 'يجب أن تكون قيمة :attribute أقل من أو تساوي :value.',
        'string'  => 'يجب أن يكون طول نص :attribute أقل من أو يساوي :value محرف.',
    ],
    'mac_address'          => 'يجب أن يكون :attribute عنوان MAC صحيحاً.',
    'max'                  => [
        'array'   => 'يجب ألا يحتوي :attribute على أكثر من :max عنصر.',
        'file'    => 'يجب ألا يتجاوز حجم ملف :attribute :max كيلوبايت.',
        'numeric' => 'يجب ألا تتجاوز قيمة :attribute :max.',
        'string'  => 'يجب ألا يتجاوز طول نص :attribute :max محرف.',
    ],
    'max_digits'           => 'يجب ألا يحتوي حقل :attribute على أكثر من :max رقم.',
    'mimes'                => 'يجب أن يكون :attribute ملفاً من النوع: :values.',
    'mimetypes'            => 'يجب أن يكون :attribute ملفاً من النوع: :values.',
    'min'                  => [
        'array'   => 'يجب أن يحتوي :attribute على :min عنصر على الأقل.',
        'file'    => 'يجب أن يكون حجم ملف :attribute على الأقل :min كيلوبايت.',
        'numeric' => 'يجب أن تكون قيمة :attribute على الأقل :min.',
        'string'  => 'يجب أن يكون طول نص :attribute على الأقل :min محرف.',
    ],
    'min_digits'           => 'يجب أن يحتوي حقل :attribute على :min رقم على الأقل.',
    'missing'              => 'يجب أن يكون حقل :attribute مفقوداً.',
    'missing_if'           => 'يجب أن يكون حقل :attribute مفقوداً عندما يكون :other هو :value.',
    'missing_unless'       => 'يجب أن يكون حقل :attribute مفقوداً إلا إذا كان :other في :values.',
    'missing_with'         => 'يجب أن يكون حقل :attribute مفقوداً عندما يكون :values موجوداً.',
    'missing_with_all'     => 'يجب أن يكون حقل :attribute مفقوداً عندما تكون :values موجودة.',
    'multiple_of'          => 'يجب أن تكون قيمة :attribute من مضاعفات :value.',
    'not_in'               => 'القيمة المختارة لـ :attribute غير صالحة.',
    'not_regex'            => 'صيغة :attribute غير صالحة.',
    'numeric'              => 'يجب أن يكون :attribute رقماً.',
    'password'             => [
        'letters'       => 'يجب أن تحتوي :attribute على حرف واحد على الأقل.',
        'mixed'         => 'يجب أن تحتوي :attribute على حرف كبير وحرف صغير على الأقل.',
        'numbers'       => 'يجب أن تحتوي :attribute على رقم واحد على الأقل.',
        'symbols'       => 'يجب أن تحتوي :attribute على رمز واحد على الأقل.',
        'uncompromised' => ':attribute التي أدخلتها ظهرت في تسريب بيانات. يرجى اختيار :attribute مختلفة.',
    ],
    'present'              => 'يجب أن يكون حقل :attribute موجوداً.',
    'present_if'           => 'يجب أن يكون حقل :attribute موجوداً عندما يكون :other هو :value.',
    'present_unless'       => 'يجب أن يكون حقل :attribute موجوداً إلا إذا كان :other في :values.',
    'present_with'         => 'يجب أن يكون حقل :attribute موجوداً عندما يكون :values موجوداً.',
    'present_with_all'     => 'يجب أن يكون حقل :attribute موجوداً عندما تكون :values موجودة.',
    'prohibited'           => 'حقل :attribute محظور.',
    'prohibited_if'        => 'حقل :attribute محظور عندما يكون :other هو :value.',
    'prohibited_unless'    => 'حقل :attribute محظور إلا إذا كان :other في :values.',
    'prohibits'            => 'حقل :attribute يمنع وجود :other.',
    'regex'                => 'صيغة :attribute غير صالحة.',
    'required'             => ':attribute مطلوب ولا يمكن تركه فارغاً.',
    'required_array_keys'  => 'يجب أن يحتوي حقل :attribute على مدخلات لـ: :values.',
    'required_if'          => 'حقل :attribute مطلوب عندما يكون :other هو :value.',
    'required_if_accepted' => 'حقل :attribute مطلوب عندما يُقبل :other.',
    'required_unless'      => 'حقل :attribute مطلوب إلا إذا كان :other في :values.',
    'required_with'        => 'حقل :attribute مطلوب عندما يكون :values موجوداً.',
    'required_with_all'    => 'حقل :attribute مطلوب عندما تكون :values موجودة.',
    'required_without'     => 'حقل :attribute مطلوب عندما لا يكون :values موجوداً.',
    'required_without_all' => 'حقل :attribute مطلوب عندما لا تكون أي من :values موجودة.',
    'same'                 => 'يجب أن يتطابق :attribute مع :other.',
    'size'                 => [
        'array'   => 'يجب أن يحتوي :attribute على :size عنصر.',
        'file'    => 'يجب أن يكون حجم ملف :attribute :size كيلوبايت.',
        'numeric' => 'يجب أن تكون قيمة :attribute :size.',
        'string'  => 'يجب أن يكون طول نص :attribute :size محرف.',
    ],
    'starts_with'          => 'يجب أن يبدأ :attribute بأحد القيم التالية: :values.',
    'string'               => 'يجب أن يكون :attribute نصاً.',
    'timezone'             => 'يجب أن يكون :attribute منطقة زمنية صحيحة.',
    'unique'               => ':attribute مستخدم بالفعل.',
    'uploaded'             => 'فشل تحميل :attribute.',
    'uppercase'            => 'يجب أن يكون حقل :attribute بأحرف كبيرة.',
    'url'                  => 'صيغة :attribute غير صالحة.',
    'ulid'                 => 'يجب أن يكون حقل :attribute ULID صالحاً.',
    'uuid'                 => 'يجب أن يكون :attribute UUID صالحاً.',

    /*
    |--------------------------------------------------------------------------
    | رسائل التحقق المخصصة
    |--------------------------------------------------------------------------
    | رسائل واضحة وودية لكل حقل في نموذج التسجيل.
    */

    'custom' => [
        'name' => [
            'required' => 'الاسم الكامل مطلوب ولا يمكن تركه فارغاً — يرجى إدخاله للمتابعة.',
            'max'      => 'الاسم طويل جداً، يرجى إدخال اسم لا يتجاوز 255 حرفاً.',
            'regex'    => 'الاسم يجب أن يحتوي على أحرف ومسافات وأرقام فقط — لا رموز خاصة.',
        ],
        'email' => [
            'required' => 'البريد الإلكتروني مطلوب ولا يمكن تركه فارغاً — نحتاجه لإنشاء حسابك.',
            'email'    => 'يرجى إدخال عنوان بريد إلكتروني صحيح (مثال: you@example.com).',
            'max'      => 'عنوان البريد الإلكتروني طويل جداً، يرجى استخدام عنوان أقصر.',
            'unique'   => 'هذا البريد الإلكتروني مسجل بالفعل — جرّب تسجيل الدخول بدلاً من ذلك.',
        ],
        'phone' => [
            'required' => 'رقم الهاتف مطلوب لتتمكن من الانضمام للنادي.',
            'min'      => 'رقم الهاتف يجب أن يتكون من 10 أرقام على الأقل.',
            'max'      => 'رقم الهاتف لا يمكن أن يتجاوز 20 حرفاً.',
            'regex'    => 'يرجى إدخال رقم هاتف صحيح (أرقام، مسافات، +، -، والأقواس فقط).',
        ],
        'password' => [
            'required'  => 'كلمة المرور مطلوبة لحماية حسابك.',
            'confirmed' => 'كلمتا المرور غير متطابقتين — يرجى المحاولة مرة أخرى.',
            'min'       => 'كلمة المرور يجب أن تتكون من 8 أحرف على الأقل.',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | أسماء الحقول المخصصة
    |--------------------------------------------------------------------------
    */

    'attributes' => [
        'name'                  => 'الاسم الكامل',
        'email'                 => 'البريد الإلكتروني',
        'phone'                 => 'رقم الهاتف',
        'password'              => 'كلمة المرور',
        'password_confirmation' => 'تأكيد كلمة المرور',
    ],

];
