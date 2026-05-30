<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Validation Language Lines
    |--------------------------------------------------------------------------
    */

    'accepted'             => 'The :attribute must be accepted.',
    'accepted_if'          => 'The :attribute must be accepted when :other is :value.',
    'active_url'           => 'The :attribute field must be a valid URL.',
    'after'                => 'The :attribute must be a date after :date.',
    'after_or_equal'       => 'The :attribute must be a date after or equal to :date.',
    'alpha'                => 'The :attribute may only contain letters.',
    'alpha_dash'           => 'The :attribute may only contain letters, numbers, dashes and underscores.',
    'alpha_num'            => 'The :attribute may only contain letters and numbers.',
    'array'                => 'The :attribute must be an array.',
    'ascii'                => 'The :attribute field must only contain single-byte alphanumeric characters and symbols.',
    'before'               => 'The :attribute must be a date before :date.',
    'before_or_equal'      => 'The :attribute must be a date before or equal to :date.',
    'between'              => [
        'array'   => 'The :attribute must have between :min and :max items.',
        'file'    => 'The :attribute must be between :min and :max kilobytes.',
        'numeric' => 'The :attribute must be between :min and :max.',
        'string'  => 'The :attribute must be between :min and :max characters.',
    ],
    'boolean'              => 'The :attribute field must be true or false.',
    'can'                  => 'The :attribute field contains an unauthorized value.',
    'confirmed'            => 'The :attribute confirmation does not match.',
    'current_password'     => 'The password is incorrect.',
    'date'                 => 'The :attribute is not a valid date.',
    'date_equals'          => 'The :attribute must be a date equal to :date.',
    'date_format'          => 'The :attribute does not match the format :format.',
    'decimal'              => 'The :attribute field must have :decimal decimal places.',
    'declined'             => 'The :attribute must be declined.',
    'declined_if'          => 'The :attribute must be declined when :other is :value.',
    'different'            => 'The :attribute and :other must be different.',
    'digits'               => 'The :attribute must be :digits digits.',
    'digits_between'       => 'The :attribute must be between :min and :max digits.',
    'dimensions'           => 'The :attribute has invalid image dimensions.',
    'distinct'             => 'The :attribute field has a duplicate value.',
    'doesnt_end_with'      => 'The :attribute field must not end with one of the following: :values.',
    'doesnt_start_with'    => 'The :attribute field must not start with one of the following: :values.',
    'email'                => 'The :attribute must be a valid email address.',
    'ends_with'            => 'The :attribute must end with one of the following: :values.',
    'enum'                 => 'The selected :attribute is invalid.',
    'exists'               => 'The selected :attribute is invalid.',
    'extensions'           => 'The :attribute field must have one of the following extensions: :values.',
    'file'                 => 'The :attribute must be a file.',
    'filled'               => 'The :attribute field must have a value.',
    'gt'                   => [
        'array'   => 'The :attribute must have more than :value items.',
        'file'    => 'The :attribute must be greater than :value kilobytes.',
        'numeric' => 'The :attribute must be greater than :value.',
        'string'  => 'The :attribute must be greater than :value characters.',
    ],
    'gte'                  => [
        'array'   => 'The :attribute must have :value items or more.',
        'file'    => 'The :attribute must be greater than or equal to :value kilobytes.',
        'numeric' => 'The :attribute must be greater than or equal to :value.',
        'string'  => 'The :attribute must be greater than or equal to :value characters.',
    ],
    'hex_color'            => 'The :attribute field must be a valid hexadecimal color.',
    'image'                => 'The :attribute must be an image.',
    'in'                   => 'The selected :attribute is invalid.',
    'in_array'             => 'The :attribute field does not exist in :other.',
    'integer'              => 'The :attribute must be an integer.',
    'ip'                   => 'The :attribute must be a valid IP address.',
    'ipv4'                 => 'The :attribute must be a valid IPv4 address.',
    'ipv6'                 => 'The :attribute must be a valid IPv6 address.',
    'json'                 => 'The :attribute must be a valid JSON string.',
    'list'                 => 'The :attribute field must be a list.',
    'lowercase'            => 'The :attribute field must be lowercase.',
    'lt'                   => [
        'array'   => 'The :attribute must have less than :value items.',
        'file'    => 'The :attribute must be less than :value kilobytes.',
        'numeric' => 'The :attribute must be less than :value.',
        'string'  => 'The :attribute must be less than :value characters.',
    ],
    'lte'                  => [
        'array'   => 'The :attribute must not have more than :value items.',
        'file'    => 'The :attribute must be less than or equal to :value kilobytes.',
        'numeric' => 'The :attribute must be less than or equal to :value.',
        'string'  => 'The :attribute must be less than or equal to :value characters.',
    ],
    'mac_address'          => 'The :attribute must be a valid MAC address.',
    'max'                  => [
        'array'   => 'The :attribute may not have more than :max items.',
        'file'    => 'The :attribute may not be greater than :max kilobytes.',
        'numeric' => 'The :attribute may not be greater than :max.',
        'string'  => 'The :attribute may not be greater than :max characters.',
    ],
    'max_digits'           => 'The :attribute field must not have more than :max digits.',
    'mimes'                => 'The :attribute must be a file of type: :values.',
    'mimetypes'            => 'The :attribute must be a file of type: :values.',
    'min'                  => [
        'array'   => 'The :attribute must have at least :min items.',
        'file'    => 'The :attribute must be at least :min kilobytes.',
        'numeric' => 'The :attribute must be at least :min.',
        'string'  => 'The :attribute must be at least :min characters.',
    ],
    'min_digits'           => 'The :attribute field must have at least :min digits.',
    'missing'              => 'The :attribute field must be missing.',
    'missing_if'           => 'The :attribute field must be missing when :other is :value.',
    'missing_unless'       => 'The :attribute field must be missing unless :other is :value.',
    'missing_with'         => 'The :attribute field must be missing when :values is present.',
    'missing_with_all'     => 'The :attribute field must be missing when :values are present.',
    'multiple_of'          => 'The :attribute must be a multiple of :value.',
    'not_in'               => 'The selected :attribute is invalid.',
    'not_regex'            => 'The :attribute format is invalid.',
    'numeric'              => 'The :attribute must be a number.',
    'password'             => [
        'letters'       => 'The :attribute must contain at least one letter.',
        'mixed'         => 'The :attribute must contain at least one uppercase and one lowercase letter.',
        'numbers'       => 'The :attribute must contain at least one number.',
        'symbols'       => 'The :attribute must contain at least one symbol.',
        'uncompromised' => 'The given :attribute has appeared in a data leak. Please choose a different :attribute.',
    ],
    'present'              => 'The :attribute field must be present.',
    'present_if'           => 'The :attribute field must be present when :other is :value.',
    'present_unless'       => 'The :attribute field must be present unless :other is :value.',
    'present_with'         => 'The :attribute field must be present when :values is present.',
    'present_with_all'     => 'The :attribute field must be present when :values are present.',
    'prohibited'           => 'The :attribute field is prohibited.',
    'prohibited_if'        => 'The :attribute field is prohibited when :other is :value.',
    'prohibited_unless'    => 'The :attribute field is prohibited unless :other is in :values.',
    'prohibits'            => 'The :attribute field prohibits :other from being present.',
    'regex'                => 'The :attribute format is invalid.',
    'required'             => 'The :attribute field is required.',
    'required_array_keys'  => 'The :attribute field must contain entries for: :values.',
    'required_if'          => 'The :attribute field is required when :other is :value.',
    'required_if_accepted' => 'The :attribute field is required when :other is accepted.',
    'required_unless'      => 'The :attribute field is required unless :other is in :values.',
    'required_with'        => 'The :attribute field is required when :values is present.',
    'required_with_all'    => 'The :attribute field is required when :values are present.',
    'required_without'     => 'The :attribute field is required when :values is not present.',
    'required_without_all' => 'The :attribute field is required when none of :values are present.',
    'same'                 => 'The :attribute and :other must match.',
    'size'                 => [
        'array'   => 'The :attribute must contain :size items.',
        'file'    => 'The :attribute must be :size kilobytes.',
        'numeric' => 'The :attribute must be :size.',
        'string'  => 'The :attribute must be :size characters.',
    ],
    'starts_with'          => 'The :attribute must start with one of the following: :values.',
    'string'               => 'The :attribute must be a string.',
    'timezone'             => 'The :attribute must be a valid timezone.',
    'unique'               => 'The :attribute has already been taken.',
    'uploaded'             => 'The :attribute failed to upload.',
    'uppercase'            => 'The :attribute field must be uppercase.',
    'url'                  => 'The :attribute must be a valid URL.',
    'ulid'                 => 'The :attribute field must be a valid ULID.',
    'uuid'                 => 'The :attribute must be a valid UUID.',

    /*
    |--------------------------------------------------------------------------
    | Custom Validation Messages
    |--------------------------------------------------------------------------
    | Field-specific, human-readable messages that replace the generic defaults.
    */

    'custom' => [

        // ── Registration & profile ─────────────────────────────────────────
        'name' => [
            'required' => 'Your full name is required — please enter it to continue.',
            'max'      => 'Your name is too long. Please keep it under 255 characters.',
            'regex'    => 'Your name may only contain letters, spaces, and numbers — no special characters or symbols.',
        ],
        'email' => [
            'required' => 'Your email address is required — we need it to create your account.',
            'email'    => 'Please enter a valid email address (e.g. you@example.com).',
            'max'      => 'Your email address is too long. Please use a shorter one (max 255 characters).',
            'unique'   => 'This email address is already registered. Please log in instead, or use a different email.',
        ],
        'phone' => [
            'required' => 'A phone number is required to complete your registration.',
            'min'      => 'Your phone number is too short — it must contain at least 10 digits.',
            'max'      => 'Your phone number is too long — it cannot exceed 20 characters.',
            'regex'    => 'Please enter a valid phone number. Only digits, spaces, +, -, and parentheses are allowed (e.g. +963 912 345 678).',
        ],
        'password' => [
            'required'  => 'A password is required to secure your account.',
            'confirmed' => 'The passwords you entered do not match — please retype them carefully.',
            'min'       => 'Your password must be at least 8 characters long. Please choose a stronger password.',
        ],
        'current_password' => [
            'required' => 'Please enter your current password to authorise this change.',
        ],

        // ── Product form ───────────────────────────────────────────────────
        'category_id' => [
            'required' => 'Please select a category for this product.',
            'exists'   => 'The selected category does not exist. Please refresh the page and try again.',
        ],
        'name_ar' => [
            'required' => 'The Arabic product name is required.',
            'max'      => 'The Arabic product name is too long — it cannot exceed 150 characters.',
            'string'   => 'The Arabic product name must be a text value.',
        ],
        'name_en' => [
            'required' => 'The English product name is required.',
            'max'      => 'The English product name is too long — it cannot exceed 150 characters.',
            'string'   => 'The English product name must be a text value.',
        ],
        'description_ar' => [
            'string' => 'The Arabic description must be plain text.',
        ],
        'description_en' => [
            'string' => 'The English description must be plain text.',
        ],
        'price' => [
            'required' => 'A price is required for this product.',
            'numeric'  => 'The price must be a valid number (e.g. 25 or 12.50).',
            'min'      => 'The price cannot be a negative value.',
        ],
        'sort_order' => [
            'integer' => 'The display order must be a whole number (e.g. 1, 2, 3).',
            'min'     => 'The display order cannot be a negative number.',
        ],
        'image' => [
            'image'  => 'The uploaded file must be a valid image.',
            'mimes'  => 'Only JPEG, PNG, JPG, and WebP image formats are accepted.',
            'max'    => 'The image file size must not exceed 2 MB. Please compress or resize the image and try again.',
            'uploaded' => 'The image could not be uploaded. Please check the file and try again.',
        ],

        // ── Points adjustment ──────────────────────────────────────────────
        'points' => [
            'required' => 'Please enter the number of points you want to adjust.',
            'integer'  => 'The points value must be a whole number — decimals are not allowed.',
            'min'      => 'You must adjust at least 1 point.',
        ],
        'operation' => [
            'required' => 'Please select an operation: add points or deduct points.',
            'in'       => 'The operation must be either "add" or "deduct".',
        ],
        'description' => [
            'max'    => 'The description is too long — please keep it under 255 characters.',
            'string' => 'The description must be plain text.',
        ],

        // ── Member status ──────────────────────────────────────────────────
        'is_active' => [
            'boolean' => 'The status value is invalid — it must be either active or inactive.',
        ],

    ],

    /*
    |--------------------------------------------------------------------------
    | Custom Attribute Names
    |--------------------------------------------------------------------------
    */

    'attributes' => [
        'name'                  => 'full name',
        'email'                 => 'email address',
        'phone'                 => 'phone number',
        'password'              => 'password',
        'password_confirmation' => 'password confirmation',
        'current_password'      => 'current password',
        'category_id'           => 'category',
        'name_ar'               => 'Arabic name',
        'name_en'               => 'English name',
        'description_ar'        => 'Arabic description',
        'description_en'        => 'English description',
        'price'                 => 'price',
        'sort_order'            => 'display order',
        'image'                 => 'product image',
        'is_featured'           => 'featured status',
        'is_active'             => 'status',
        'points'                => 'points',
        'operation'             => 'operation',
        'description'           => 'description',
    ],

];
