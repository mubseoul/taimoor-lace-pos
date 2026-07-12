<?php

return [
    'categories' => ['Guipure', 'Chantilly', 'Embroidery', 'Cord', 'Border'],
    'products' => [
        [
            'slug' => 'main-guipure',
            'name' => 'Guipure Floral Lace',
            'category' => 'Guipure',
            'color' => '#F5F0E8',
            'variations' => [
                [
                    'slug' => 'v-gf-white',
                    'label' => 'White',
                    'color' => '#F5F0E8',
                    'items' => [
                        ['slug' => 'sku-001a', 'code' => 'GL-WF-12', 'width' => '12 cm', 'pattern' => 'WF-2024', 'price' => 780, 'stock' => 56],
                        ['slug' => 'sku-001', 'code' => 'GL-WF-15', 'width' => '15 cm', 'pattern' => 'WF-2024', 'price' => 850, 'stock' => 124.5],
                    ],
                ],
                [
                    'slug' => 'v-gf-navy',
                    'label' => 'Navy',
                    'color' => '#1E3A5F',
                    'items' => [
                        ['slug' => 'sku-006', 'code' => 'GL-NW-15', 'width' => '15 cm', 'pattern' => 'NW-2024', 'price' => 890, 'stock' => 32],
                    ],
                ],
                [
                    'slug' => 'v-gf-red',
                    'label' => 'Red',
                    'color' => '#B91C1C',
                    'items' => [
                        ['slug' => 'sku-011', 'code' => 'GL-RC-15', 'width' => '15 cm', 'pattern' => 'RC-2024', 'price' => 870, 'stock' => 18.7],
                    ],
                ],
            ],
        ],
        [
            'slug' => 'main-chantilly',
            'name' => 'Chantilly Rose Lace',
            'category' => 'Chantilly',
            'color' => '#FECDD3',
            'variations' => [
                [
                    'slug' => 'v-cr-black',
                    'label' => 'Black',
                    'color' => '#1C1917',
                    'items' => [
                        ['slug' => 'sku-002', 'code' => 'CH-BR-12', 'width' => '12 cm', 'pattern' => 'BR-2024', 'price' => 1200, 'stock' => 45.2],
                    ],
                ],
                [
                    'slug' => 'v-cr-blush',
                    'label' => 'Blush',
                    'color' => '#FECDD3',
                    'items' => [
                        ['slug' => 'sku-007', 'code' => 'CH-BP-12', 'width' => '12 cm', 'pattern' => 'BP-2024', 'price' => 1150, 'stock' => 5.2],
                    ],
                ],
                [
                    'slug' => 'v-cr-lav',
                    'label' => 'Lavender',
                    'color' => '#C4B5FD',
                    'items' => [
                        ['slug' => 'sku-012', 'code' => 'CH-LV-12', 'width' => '12 cm', 'pattern' => 'LV-2024', 'price' => 1180, 'stock' => 22.4],
                    ],
                ],
            ],
        ],
        [
            'slug' => 'main-embroidery',
            'name' => 'Embroidery Scroll Lace',
            'category' => 'Embroidery',
            'color' => '#FEF3C7',
            'variations' => [
                [
                    'slug' => 'v-es-ivory',
                    'label' => 'Ivory',
                    'color' => '#FEF3C7',
                    'items' => [
                        ['slug' => 'sku-003', 'code' => 'EM-IS-20', 'width' => '20 cm', 'pattern' => 'IS-2024', 'price' => 950, 'stock' => 8.5],
                    ],
                ],
                [
                    'slug' => 'v-es-sage',
                    'label' => 'Sage',
                    'color' => '#86EFAC',
                    'items' => [
                        ['slug' => 'sku-008', 'code' => 'EM-SL-18', 'width' => '18 cm', 'pattern' => 'SL-2024', 'price' => 920, 'stock' => 56.3],
                    ],
                ],
            ],
        ],
        [
            'slug' => 'main-cord',
            'name' => 'Cord Lace',
            'category' => 'Cord',
            'color' => '#FFFBEB',
            'variations' => [
                [
                    'slug' => 'v-cl-burg',
                    'label' => 'Burgundy',
                    'color' => '#7C2D12',
                    'items' => [
                        ['slug' => 'sku-004', 'code' => 'CD-BG-10', 'width' => '10 cm', 'pattern' => 'BG-2024', 'price' => 650, 'stock' => 210],
                    ],
                ],
                [
                    'slug' => 'v-cl-cream',
                    'label' => 'Cream',
                    'color' => '#FFFBEB',
                    'items' => [
                        ['slug' => 'sku-009', 'code' => 'CD-CR-10', 'width' => '10 cm', 'pattern' => 'CR-2024', 'price' => 620, 'stock' => 145],
                    ],
                ],
            ],
        ],
        [
            'slug' => 'main-border',
            'name' => 'Border Trim Lace',
            'category' => 'Border',
            'color' => '#CA8A04',
            'variations' => [
                [
                    'slug' => 'v-bt-gold',
                    'label' => 'Gold',
                    'color' => '#CA8A04',
                    'items' => [
                        ['slug' => 'sku-005', 'code' => 'BD-GT-08', 'width' => '8 cm', 'pattern' => 'GT-2024', 'price' => 480, 'stock' => 67.8],
                    ],
                ],
                [
                    'slug' => 'v-bt-silver',
                    'label' => 'Silver',
                    'color' => '#D4D4D8',
                    'items' => [
                        ['slug' => 'sku-010', 'code' => 'BD-SE-06', 'width' => '6 cm', 'pattern' => 'SE-2024', 'price' => 420, 'stock' => 89.5],
                    ],
                ],
            ],
        ],
    ],
];
