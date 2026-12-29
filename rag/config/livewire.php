<?php

return [
    // Video knowledge uploads promise up to 200MB; Livewire's default
    // temporary-upload rule (12MB) would reject them before validation.
    'temporary_file_upload' => [
        'rules' => ['required', 'file', 'max:204800'],
    ],
];
