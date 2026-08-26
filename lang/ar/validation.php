<?php

return [
    'accepted'             => 'يجب قبول حقل :attribute.',
    'active_url'           => 'حقل :attribute ليس رابطًا صحيحًا.',
    'after'                => 'يجب أن يكون حقل :attribute تاريخًا لاحقًا لتاريخ :date.',
    'alpha'                => 'يجب أن يحتوي حقل :attribute على أحرف فقط.',
    'alpha_dash'           => 'يجب أن يحتوي حقل :attribute على أحرف وأرقام وشرطات فقط.',
    'alpha_num'            => 'يجب أن يحتوي حقل :attribute على أحرف وأرقام فقط.',
    'array'                => 'يجب أن يكون حقل :attribute مصفوفة.',
    'before'               => 'يجب أن يكون حقل :attribute تاريخًا سابقًا لتاريخ :date.',
    'between'              => [
        'numeric' => 'يجب أن تكون قيمة :attribute بين :min و :max.',
        'file'    => 'يجب أن يكون حجم ملف :attribute بين :min و :max كيلوبايت.',
        'string'  => 'يجب أن يكون طول نص :attribute بين :min و :max حروف.',
        'array'   => 'يجب أن يحتوي حقل :attribute على عدد من العناصر بين :min و :max.',
    ],
    'boolean'              => 'يجب أن تكون قيمة حقل :attribute إما صحيح أو خطأ.',
    'confirmed'            => 'تأكيد حقل :attribute غير مطابق.',
    'date'                 => 'حقل :attribute ليس تاريخًا صحيحًا.',
    'date_format'          => 'لا يتوافق حقل :attribute مع الشكل :format.',
    'different'            => 'يجب أن يكون حقل :attribute مختلفًا عن :other.',
    'digits'               => 'يجب أن يحتوي حقل :attribute على :digits أرقام.',
    'digits_between'       => 'يجب أن يحتوي حقل :attribute على أرقام بين :min و :max.',
    'dimensions'           => 'أبعاد الصورة في حقل :attribute غير صالحة.',
    'distinct'             => 'حقل :attribute يحتوي على قيمة مكررة.',
    'email'                => 'يجب أن يكون حقل :attribute عنوان بريد إلكتروني صالحًا.',
    'exists'               => 'القيمة المحددة في حقل :attribute غير صالحة.',
    'file'                 => 'يجب أن يكون حقل :attribute ملفًا.',
    'filled'               => 'حقل :attribute إجباري.',
    'image'                => 'يجب أن يكون حقل :attribute صورة.',
    'in'                   => 'القيمة المحددة في حقل :attribute غير صالحة.',
    'in_array'             => 'حقل :attribute غير موجود في :other.',
    'integer'              => 'يجب أن يكون حقل :attribute عددًا صحيحًا.',
    'ip'                   => 'يجب أن يكون حقل :attribute عنوان IP صحيحًا.',
    'json'                 => 'يجب أن يكون حقل :attribute نصًا من نوع JSON صحيحًا.',
    'max'                  => [
        'numeric' => 'يجب ألا تكون قيمة :attribute أكبر من :max.',
        'file'    => 'يجب ألا يكون حجم ملف :attribute أكبر من :max كيلوبايت.',
        'string'  => 'يجب ألا يكون طول نص :attribute أكثر من :max حروف.',
        'array'   => 'يجب ألا يحتوي حقل :attribute على أكثر من :max عناصر.',
    ],
    'mimes'                => 'يجب أن يكون حقل :attribute ملفًا من نوع: :values.',
    'mimetypes'            => 'يجب أن يكون حقل :attribute ملفًا من نوع: :values.',
    'min'                  => [
        'numeric' => 'يجب أن تكون قيمة :attribute على الأقل :min.',
        'file'    => 'يجب أن يكون حجم ملف :attribute على الأقل :min كيلوبايت.',
        'string'  => 'يجب أن يكون طول نص :attribute على الأقل :min حروف.',
        'array'   => 'يجب أن يحتوي حقل :attribute على الأقل على :min عناصر.',
    ],
    'not_in'               => 'القيمة المحددة في حقل :attribute غير صالحة.',
    'numeric'              => 'يجب أن يكون حقل :attribute رقمًا.',
    'present'              => 'يجب أن يكون حقل :attribute موجودًا.',
    'regex'                => 'صيغة حقل :attribute غير صالحة.',
    'required'             => 'حقل :attribute مطلوب.',
    'required_if'          => 'حقل :attribute مطلوب عندما يكون :other هو :value.',
    'required_unless'      => 'حقل :attribute مطلوب إلا إذا كان :other في :values.',
    'required_with'        => 'حقل :attribute مطلوب عندما يكون :values موجودًا.',
    'required_with_all'    => 'حقل :attribute مطلوب عندما يكون :values موجودًا.',
    'required_without'     => 'حقل :attribute مطلوب عندما لا يكون :values موجودًا.',
    'required_without_all' => 'حقل :attribute مطلوب عندما لا يكون أي من :values موجودًا.',
    'same'                 => 'يجب أن يتطابق حقل :attribute مع :other.',
    'size'                 => [
        'numeric' => 'يجب أن تكون قيمة حقل :attribute :size.',
        'file'    => 'يجب أن يكون حجم ملف :attribute :size كيلوبايت.',
        'string'  => 'يجب أن يكون طول نص :attribute :size حروف.',
        'array'   => 'يجب أن يحتوي حقل :attribute على :size عناصر بالضبط.',
    ],
    'string'               => 'يجب أن يكون حقل :attribute نصًا.',
    'timezone'             => 'يجب أن يكون حقل :attribute منطقة زمنية صالحة.',
    'unique'               => 'قيمة حقل :attribute مُستخدمة من قبل.',
    'uploaded'             => 'فشل في تحميل حقل :attribute.',
    'url'                  => 'صيغة الرابط في حقل :attribute غير صالحة.',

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
        'name'            => 'الاسم',
        'email'           => 'البريد الإلكتروني',
        'password'        => 'كلمة المرور',
        'tax_number'      => 'الرقم الضريبي',
        'contact_email'   => 'بريد التواصل',
        'contact_phone'   => 'هاتف التواصل',
        'sku'             => 'رمز الصنف (SKU)',
        'base_uom'        => 'وحدة القياس الأساسية',
        'uom_conversions' => 'تحويلات الوحدات',
        'agreed_price'    => 'السعر المتفق عليه',
        'valid_from'      => 'صالح من',
        'valid_to'        => 'صالح إلى',
        'qty_tier_min'    => 'الحد الأدنى للكمية',
    ],
];
