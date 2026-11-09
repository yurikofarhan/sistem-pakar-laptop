<?php

return [
    /**
     * Registry 9 field_key yang didukung sistem pakar.
     * Setiap pertanyaan harus mereferensikan salah satu field_key ini.
     * Tidak boleh ada field_key custom di luar registry ini.
     */
    'fields' => [
        'usage' => [
            'label' => 'Kebutuhan Utama',
            'type' => 'single',
            'step' => 1,
            'required' => true,
            'description' => 'Pilih kebutuhan utama penggunaan laptop.',
        ],
        'application' => [
            'label' => 'Aplikasi',
            'type' => 'multi',
            'step' => 2,
            'required' => true,
            'description' => 'Pilih aplikasi yang sering digunakan.',
        ],
        'secondary_needs' => [
            'label' => 'Kebutuhan Tambahan',
            'type' => 'multi',
            'step' => 2,
            'required' => false,
            'description' => 'Pilih kebutuhan tambahan atau spesialisasi.',
        ],
        'usage_intensity' => [
            'label' => 'Tingkat Penggunaan',
            'type' => 'single',
            'step' => 2,
            'required' => true,
            'description' => 'Seberapa intensif penggunaan aplikasi utama.',
        ],
        'graphics_need' => [
            'label' => 'Kebutuhan Grafis',
            'type' => 'single',
            'step' => 2,
            'required' => true,
            'description' => 'Tingkat kebutuhan grafis dan proses visual.',
        ],
        'multitasking' => [
            'label' => 'Multitasking',
            'type' => 'single',
            'step' => 2,
            'required' => true,
            'description' => 'Seberapa sering melakukan multitasking.',
        ],
        'budget_range' => [
            'label' => 'Anggaran',
            'type' => 'single',
            'step' => 3,
            'required' => true,
            'description' => 'Rentang anggaran yang tersedia.',
        ],
        'brand' => [
            'label' => 'Preferensi Merek',
            'type' => 'single',
            'step' => 3,
            'required' => false,
            'description' => 'Merek laptop yang disukai.',
        ],
        'portability' => [
            'label' => 'Portabilitas',
            'type' => 'single',
            'step' => 3,
            'required' => false,
            'description' => 'Preferensi portabilitas dan berat laptop.',
        ],
    ],

    /**
     * Pemetaan field_key ke nilai yang valid.
     * Digunakan untuk validasi pilihan jawaban dan backward compatibility.
     */
    'allowed_values' => [
        'usage' => ['kuliah', 'programming', 'gaming', 'content-creation'],
        'application' => [
            'vscode', 'android-studio', 'docker', 'figma', 'sketchup',
            'ms-office', 'browser', 'blender', 'photoshop',
        ],
        'secondary_needs' => ['vm-emulator', 'video-editing', 'cad-3d', 'gaming', 'data-science'],
        'usage_intensity' => ['ringan', 'sedang', 'berat'],
        'graphics_need' => ['rendah', 'sedang', 'tinggi'],
        'multitasking' => ['rendah', 'sedang', 'tinggi'],
        'budget_range' => ['< 10000000', '10000000 - 15000000', '> 15000000'],
        'brand' => ['ASUS', 'Lenovo', 'Acer', 'any'],
        'portability' => ['low', 'medium', 'high'],
    ],
];
