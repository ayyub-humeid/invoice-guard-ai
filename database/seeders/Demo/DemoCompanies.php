<?php

namespace Database\Seeders\Demo;

use App\Enums\UserRole;

/**
 * Three companies for checking data isolation by hand. Beta and Gamma reuse a
 * vendor tax number and an item name from Alpha with different prices on
 * purpose: if any of those ever leaks across companies, it shows at once.
 *
 * Prices are minor units: 2000 = ₪20.00.
 */
final class DemoCompanies
{
    /** @return list<array{name:string, users:array, vendors:array, items:array, contracts:array}> */
    public static function all(): array
    {
        return [
            [
                'name'      => 'سوبرماركت الأمل (Alpha)',
                'users'     => self::ALPHA_USERS,
                'vendors'   => self::ALPHA_VENDORS,
                'items'     => self::ALPHA_ITEMS,
                'contracts' => self::ALPHA_CONTRACTS,
            ],
            [
                'name'      => 'مخابز السلام (Beta)',
                'users'     => self::BETA_USERS,
                'vendors'   => self::BETA_VENDORS,
                'items'     => self::BETA_ITEMS,
                'contracts' => self::BETA_CONTRACTS,
            ],
            [
                'name'      => 'مطاعم الزيتونة (Gamma)',
                'users'     => self::GAMMA_USERS,
                'vendors'   => self::GAMMA_VENDORS,
                'items'     => self::GAMMA_ITEMS,
                'contracts' => self::GAMMA_CONTRACTS,
            ],
        ];
    }

    private const ALPHA_USERS = [
        ['name' => 'Sara', 'email' => 'sara@demo.test', 'role' => UserRole::Finance],
        ['name' => 'Lina', 'email' => 'lina@demo.test', 'role' => UserRole::Procurement],
        ['name' => 'Omar', 'email' => 'omar@demo.test', 'role' => UserRole::Warehouse],
        ['name' => 'Admin', 'email' => 'admin@demo.test', 'role' => UserRole::Admin],
    ];

    private const ALPHA_VENDORS = [
        ['name' => 'النجاح للأغذية', 'tax_number' => '512345678'],
        ['name' => 'القمح الذهبي للمطاحن', 'tax_number' => '523456789'],
        ['name' => 'ألبان الخليل', 'tax_number' => '534567890'],
    ];

    private const ALPHA_ITEMS = [
        ['name' => 'زيت زيتون 1 لتر', 'base_uom' => 'bottle', 'uom_conversions' => ['carton' => 12]],
        ['name' => 'ملح بحري 500 غرام', 'base_uom' => 'piece', 'uom_conversions' => ['carton' => 24]],
        ['name' => 'سكر أبيض 1 كغم', 'base_uom' => 'kg', 'uom_conversions' => ['sack' => 50]],
        ['name' => 'طحين أبيض 1 كغم', 'base_uom' => 'kg', 'uom_conversions' => ['sack' => 25]],
        ['name' => 'أرز بسمتي 5 كغم', 'base_uom' => 'bag', 'uom_conversions' => null],
        ['name' => 'حليب كامل الدسم 1 لتر', 'base_uom' => 'piece', 'uom_conversions' => ['carton' => 12]],
        ['name' => 'معجون بندورة 400 غرام', 'base_uom' => 'piece', 'uom_conversions' => ['carton' => 24]],
    ];

    private const ALPHA_CONTRACTS = [
        [
            'vendor_tax_number' => '512345678',
            'contract_number'   => 'AN-2026-H1',
            'valid_from'        => '2026-01-01',
            'valid_to'          => '2026-06-30',
            'lines'             => [
                [
                    'item'  => 'زيت زيتون 1 لتر',
                    'tiers' => [
                        ['min_qty' => 1, 'agreed_price' => 2000],
                        ['min_qty' => 100, 'agreed_price' => 1850],
                        ['min_qty' => 500, 'agreed_price' => 1700],
                    ],
                ],
            ],
        ],
        [
            'vendor_tax_number' => '512345678',
            'contract_number'   => 'AN-2026-H2',
            'valid_from'        => '2026-07-01',
            'valid_to'          => '2026-12-31',
            'lines'             => [
                [
                    'item'  => 'زيت زيتون 1 لتر',
                    'tiers' => [
                        ['min_qty' => 1, 'agreed_price' => 2100],
                        ['min_qty' => 100, 'agreed_price' => 1950],
                        ['min_qty' => 500, 'agreed_price' => 1800],
                    ],
                ],
                [
                    'item'  => 'ملح بحري 500 غرام',
                    'tiers' => [
                        ['min_qty' => 1, 'agreed_price' => 300],
                        ['min_qty' => 200, 'agreed_price' => 280],
                    ],
                ],
                [
                    'item'  => 'سكر أبيض 1 كغم',
                    'tiers' => [
                        ['min_qty' => 1, 'agreed_price' => 400],
                    ],
                ],
            ],
        ],
        [
            'vendor_tax_number' => '523456789',
            'contract_number'   => 'GW-2026',
            'valid_from'        => '2026-01-01',
            'valid_to'          => '2026-12-31',
            'lines'             => [
                [
                    'item'  => 'طحين أبيض 1 كغم',
                    'tiers' => [
                        ['min_qty' => 1, 'agreed_price' => 350],
                        ['min_qty' => 1000, 'agreed_price' => 330],
                    ],
                ],
                [
                    'item'  => 'أرز بسمتي 5 كغم',
                    'tiers' => [
                        ['min_qty' => 1, 'agreed_price' => 2200],
                    ],
                ],
            ],
        ],
        [
            'vendor_tax_number' => '534567890',
            'contract_number'   => 'HD-2026-H1',
            'valid_from'        => '2026-01-01',
            'valid_to'          => '2026-08-31',
            'lines'             => [
                [
                    'item'  => 'حليب كامل الدسم 1 لتر',
                    'tiers' => [
                        ['min_qty' => 1, 'agreed_price' => 450],
                        ['min_qty' => 240, 'agreed_price' => 420],
                    ],
                ],
            ],
        ],
    ];

    private const BETA_USERS = [
        ['name' => 'Beta Admin', 'email' => 'admin@beta.test', 'role' => UserRole::Admin],
        ['name' => 'Beta Store', 'email' => 'store@beta.test', 'role' => UserRole::Warehouse],
    ];

    private const BETA_VENDORS = [
        ['name' => 'القمح الذهبي للمطاحن', 'tax_number' => '523456789'],
        ['name' => 'خميرة الشرق', 'tax_number' => '611111111'],
    ];

    private const BETA_ITEMS = [
        ['name' => 'طحين أبيض 1 كغم', 'base_uom' => 'kg', 'uom_conversions' => ['sack' => 50]],
        ['name' => 'خميرة فورية 500 غرام', 'base_uom' => 'piece', 'uom_conversions' => ['carton' => 20]],
    ];

    private const BETA_CONTRACTS = [
        [
            'vendor_tax_number' => '523456789',
            'contract_number'   => 'BETA-GW-2026',
            'valid_from'        => '2026-01-01',
            'valid_to'          => '2026-12-31',
            'lines'             => [
                ['item' => 'طحين أبيض 1 كغم', 'tiers' => [['min_qty' => 1, 'agreed_price' => 290]]],
            ],
        ],
        [
            'vendor_tax_number' => '611111111',
            'contract_number'   => 'BETA-YS-2026',
            'valid_from'        => '2026-01-01',
            'valid_to'          => '2026-12-31',
            'lines'             => [
                ['item' => 'خميرة فورية 500 غرام', 'tiers' => [['min_qty' => 1, 'agreed_price' => 900]]],
            ],
        ],
    ];

    private const GAMMA_USERS = [
        ['name' => 'Gamma Admin', 'email' => 'admin@gamma.test', 'role' => UserRole::Admin],
        ['name' => 'Gamma Finance', 'email' => 'finance@gamma.test', 'role' => UserRole::Finance],
    ];

    private const GAMMA_VENDORS = [
        ['name' => 'النجاح للأغذية', 'tax_number' => '512345678'],
        ['name' => 'خضار الوادي', 'tax_number' => '722222222'],
    ];

    private const GAMMA_ITEMS = [
        ['name' => 'زيت زيتون 1 لتر', 'base_uom' => 'bottle', 'uom_conversions' => ['carton' => 6]],
        ['name' => 'بندورة طازجة', 'base_uom' => 'kg', 'uom_conversions' => ['box' => 10]],
    ];

    private const GAMMA_CONTRACTS = [
        [
            'vendor_tax_number' => '512345678',
            'contract_number'   => 'GAMMA-AN-2026',
            'valid_from'        => '2026-01-01',
            'valid_to'          => '2026-12-31',
            'lines'             => [
                ['item' => 'زيت زيتون 1 لتر', 'tiers' => [['min_qty' => 1, 'agreed_price' => 2500]]],
            ],
        ],
        [
            'vendor_tax_number' => '722222222',
            'contract_number'   => 'GAMMA-VG-2026',
            'valid_from'        => '2026-01-01',
            'valid_to'          => '2026-12-31',
            'lines'             => [
                ['item' => 'بندورة طازجة', 'tiers' => [['min_qty' => 1, 'agreed_price' => 350]]],
            ],
        ],
    ];
}
