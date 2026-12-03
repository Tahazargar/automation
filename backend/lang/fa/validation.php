<?php

declare(strict_types=1);

return [
    'required' => 'فیلد :attribute الزامی است.',
    'string' => 'فیلد :attribute باید متن باشد.',
    'email' => 'فیلد :attribute باید یک ایمیل معتبر باشد.',
    'confirmed' => 'تکرار :attribute مطابقت ندارد.',
    'unique' => 'این :attribute قبلاً ثبت شده است.',
    'min' => [
        'string' => 'فیلد :attribute باید حداقل :min کاراکتر باشد.',
    ],
    'max' => [
        'string' => 'فیلد :attribute نباید بیشتر از :max کاراکتر باشد.',
    ],
    'password' => [
        'letters' => 'فیلد :attribute باید حداقل یک حرف داشته باشد.',
        'numbers' => 'فیلد :attribute باید حداقل یک عدد داشته باشد.',
    ],
    'attributes' => [
        'name' => 'نام',
        'email' => 'ایمیل',
        'password' => 'رمز عبور',
    ],
];
