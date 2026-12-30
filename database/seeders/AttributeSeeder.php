<?php

namespace Database\Seeders;

use App\Enum\FootageBussinessEnum;
use App\Enum\InventoryMaintainedEnum;
use App\Enum\MerchantOwnEnum;
use App\Enum\TypeOfBuildingEnum;
use App\Enum\ZoneEnum;
use App\Models\AttributeType;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class AttributeSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $types = [
            [
                'name' => 'Other Information',
                'attributes' => [
                    ['content' => 'Currently processing with another company', 'type' => 'checkbox', 'options' => ['yes' => 1, 'no' => 0]],
                    ['content' => 'Is this business seasonal?', 'type' => 'checkbox', 'options' => ['yes' => 1, 'no' => 0]],
                    ['content' => 'Any lawsuits or judgments pending against business owner?', 'type' => 'checkbox', 'options' => ['yes' => 1, 'no' => 0]],
                    ['content' => 'Have Merchant or Owners/Principals Ever Filed for Bankruptcy?', 'type' => 'checkbox', 'options' => ['yes' => 1, 'no' => 0]],
                    ['content' => 'Any open state/federal tax liens against business owner?', 'type' => 'checkbox', 'options' => ['yes' => 1, 'no' => 0]],
                    ['content' => 'Is business for sale?', 'type' => 'checkbox', 'options' => ['yes' => 1, 'no' => 0]],
                    ['content' => 'Were you declined for Quantum machines and want to shift to other options?', 'type' => 'checkbox', 'options' => ['yes' => 1, 'no' => 0]],
                ]

            ],

            // pass through
            [
                'name' => 'Visa/MasterCard, Discover',
                'attributes' => [
                    ['content' => 'Qualified Discount', 'type' => 'number'],
                    ['content' => 'Mid Qual', 'type' => 'number'],
                    ['content' => 'Non Qual', 'type' => 'number'],

                ]
            ],

            [
                'name' => 'American Express',
                'attributes' => [
                    ['content' => 'Credit Qual', 'type' => 'number'],
                    ['content' => 'Credit Mid Qual', 'type' => 'number'],
                    ['content' => 'Credit Non Qual', 'type' => 'number'],
                ]
            ],
            [
                'name' => 'Pin Debit',
                'attributes' => [
                    ['content' => 'PIN Debit Pass Through IC +', 'type' => 'number'],
                ]
            ],
            [
                'name' => 'Authorization & Per Item Fees',
                'attributes' => [
                    ['content' => 'Visa/MC/Discover Networks', 'type' => 'number'],
                    ['content' => 'Pin Debit', 'type' => 'number'],
                    ['content' => 'Electronic AVS', 'type' => 'number'],
                    ['content' => 'Voice AVS', 'type' => 'number'],
                    ['content' => 'Return Transactions', 'type' => 'number'],
                    ['content' => 'Micros Fee (Per Transaction)', 'type' => 'number'],
                    ['content' => 'AMEX/Fleet/Other', 'type' => 'number'],
                    ['content' => 'EBT', 'type' => 'number'],
                    ['content' => 'Voice Auth', 'type' => 'number'],
                    ['content' => 'Sales Transaction Fee', 'type' => 'number'],
                    ['content' => 'Batch Fee (Per Item)', 'type' => 'number'],
                ]
            ],
            [
                'name' => 'Monthly Fees',
                'attributes' => [
                    ['content' => 'Monthly Service', 'type' => 'number'],
                    ['content' => 'Pin Debit Monthly', 'type' => 'number'],
                    ['content' => 'Govt Compliance', 'type' => 'number'],
                    ['content' => 'PCI Monthly Fee', 'type' => 'number'],
                    ['content' => 'Quantum Standard Club', 'type' => 'number'],
                    ['content' => 'Next Day Funding', 'type' => 'number'],
                    ['content' => 'Monthly Minimum', 'type' => 'number'],
                    ['content' => 'EBT Monthly', 'type' => 'number'],
                    ['content' => 'Licensing Fee', 'type' => 'number'],
                    ['content' => 'Security Software', 'type' => 'number'],
                    ['content' => 'Quantum Premium Club', 'type' => 'number'],
                ]
            ],
            [
                'name' => 'Miscellaneous Fees',
                'attributes' => [
                    ['content' => 'Chargeback Fee (Per Occurrence)', 'type' => 'number'],
                    ['content' => 'ACH Reject Fee (Per Occurrence)', 'type' => 'number'],
                    ['content' => 'TIN Mis-Match (Until Validated)', 'type' => 'number'],
                    ['content' => 'PCI Non-Compliance (Until Compliant)', 'type' => 'number'],
                    ['content' => 'POS Software (Monthly)', 'type' => 'number'],
                    ['content' => 'SPM Monthly Fee', 'type' => 'number'],
                    ['content' => 'Early Termination Fee', 'type' => 'number'],
                    ['content' => 'Retrieval Fee (Per Occurrence)', 'type' => 'number'],
                    ['content' => 'Annual Fee', 'type' => 'number'],
                    ['content' => 'PCI Annual Fee', 'type' => 'number'],
                    ['content' => 'Risk Monitoring (Monthly)', 'type' => 'number'],
                    ['content' => 'SPM Setup Fee', 'type' => 'number'],
                    ['content' => 'High Risk Registration Fee', 'type' => 'number'],
                    ['content' => 'Agreement Expiration Date', 'type' => 'select', 'options' => ['1' => 1, '2' => 2, '3' => 3, '4' => 4, '5' => 5]],
                ]
            ],
            [
                'name' => 'Retail, Non-Retail, Wireless',
                'attributes' => [
                    ['content' => 'Gateway Setup Fee', 'type' => 'number'],
                    ['content' => 'Gateway Transaction Fee', 'type' => 'number'],
                    ['content' => 'Gateway Monthly Fee', 'type' => 'number'],
                    ['content' => 'Gateway Batch Fee', 'type' => 'number'],
                ]
            ],
            [
                'name' => 'Wireless Fees',
                'attributes' => [
                    ['content' => 'Setup Fee', 'type' => 'number'],
                    ['content' => 'Monthly Fee', 'type' => 'number'],
                    ['content' => 'Quantity', 'type' => 'select', 'options' => ['1' => 1, '2' => 2, '3' => 3, '4' => 4, '5' => 5]],
                    ['content' => 'Wireless Plan', 'type' => 'select', 'options' => ['none' => 1, 'basic' => 2, 'standard' => 3, 'premium' => 4]],
                ]
            ],


            // end of pass through

            // flat rate

            [
                'name' => 'Flat Rate',
                'attributes' => [
                    ['content' => 'Flat Rate', 'type' => 'number'],
                    ['content' => 'Flat Rate Amex', 'type' => 'number'],
                ]
            ],

            [
                'name' => 'Authorization & Per Item Fees',
                'attributes' => [
                    ['content' => 'Visa/MC/Discover Networks', 'type' => 'number'],
                    ['content' => 'Pin Debit', 'type' => 'number'],
                    ['content' => 'Electronic AVS', 'type' => 'number'],
                    ['content' => 'Voice AVS', 'type' => 'number'],
                    ['content' => 'Return Transactions', 'type' => 'number'],
                    ['content' => 'Micros Fee (Per Transaction)', 'type' => 'number'],
                    ['content' => 'AMEX/Fleet/Other', 'type' => 'number'],
                    ['content' => 'EBT', 'type' => 'number'],
                    ['content' => 'Voice Auth', 'type' => 'number'],
                    ['content' => 'Sales Transaction Fee', 'type' => 'number'],
                    ['content' => 'Batch Fee (Per Item)', 'type' => 'number'],
                ]
            ],

            [
                'name' => 'Monthly Fees',
                'attributes' => [
                    ['content' => 'Monthly Service', 'type' => 'number'],
                    ['content' => 'Pin Debit Monthly', 'type' => 'number'],
                    ['content' => 'Govt Compliance', 'type' => 'number'],
                    ['content' => 'PCI Monthly Fee', 'type' => 'number'],
                    ['content' => 'Quantum Standard Club', 'type' => 'number'],
                    ['content' => 'Next Day Funding', 'type' => 'number'],
                    ['content' => 'Monthly Minimum', 'type' => 'number'],
                    ['content' => 'EBT Monthly', 'type' => 'number'],
                    ['content' => 'Licensing Fee', 'type' => 'number'],
                    ['content' => 'Security Software', 'type' => 'number'],
                    ['content' => 'Quantum Premium Club', 'type' => 'number'],
                ]
            ],

            [
                'name' => 'Miscellaneous Fees',
                'attributes' => [
                    ['content' => 'Chargeback Fee (Per Occurrence)', 'type' => 'number'],
                    ['content' => 'ACH Reject Fee (Per Occurrence)', 'type' => 'number'],
                    ['content' => 'TIN Mis-Match (Until Validated)', 'type' => 'number'],
                    ['content' => 'PCI Non-Compliance (Until Compliant)', 'type' => 'number'],
                    ['content' => 'POS Software (Monthly)', 'type' => 'number'],
                    ['content' => 'SPM Monthly Fee', 'type' => 'number'],
                    ['content' => 'Early Termination Fee', 'type' => 'number'],
                    ['content' => 'Retrieval Fee (Per Occurrence)', 'type' => 'number'],
                    ['content' => 'Annual Fee', 'type' => 'number'],
                    ['content' => 'PCI Annual Fee', 'type' => 'number'],
                    ['content' => 'Risk Monitoring (Monthly)', 'type' => 'number'],
                    ['content' => 'SPM Setup Fee', 'type' => 'number'],
                    ['content' => 'High Risk Registration Fee', 'type' => 'number'],
                    ['content' => 'Agreement Expiration Date', 'type' => 'select', 'options' => ['1' => 1, '2' => 2, '3' => 3, '4' => 4, '5' => 5]],
                ]
                ],
                [
                'name' => 'Retail, Non-Retail, Wireless',
                'attributes' => [
                    ['content' => 'Gateway Setup Fee', 'type' => 'number'],
                    ['content' => 'Gateway Transaction Fee', 'type' => 'number'],
                    ['content' => 'Gateway Monthly Fee', 'type' => 'number'],
                    ['content' => 'Gateway Batch Fee', 'type' => 'number'],
                ]
            ],
            [
                'name' => 'Wireless Fees',
                'attributes' => [
                    ['content' => 'Setup Fee', 'type' => 'number'],
                    ['content' => 'Monthly Fee', 'type' => 'number'],
                    ['content' => 'Quantity', 'type' => 'select', 'options' => ['1' => 1, '2' => 2, '3' => 3, '4' => 4, '5' => 5]],
                    ['content' => 'Wireless Plan', 'type' => 'select', 'options' => ['none' => 1, 'basic' => 2, 'standard' => 3, 'premium' => 4]],
                ]
            ],
            // end of flat rate

            // tier plan
            [
                'name' => 'Authorization & Per Item Fees',
                'attributes' => [
                    ['content' => 'Visa/MC/Discover Networks', 'type' => 'number'],
                    ['content' => 'Pin Debit', 'type' => 'number'],
                    ['content' => 'Electronic AVS', 'type' => 'number'],
                    ['content' => 'Voice AVS', 'type' => 'number'],
                    ['content' => 'Return Transactions', 'type' => 'number'],
                    ['content' => 'Micros Fee (Per Transaction)', 'type' => 'number'],
                    ['content' => 'AMEX/Fleet/Other', 'type' => 'number'],
                    ['content' => 'EBT', 'type' => 'number'],
                    ['content' => 'Voice Auth', 'type' => 'number'],
                    ['content' => 'Sales Transaction Fee', 'type' => 'number'],
                    ['content' => 'Batch Fee (Per Item)', 'type' => 'number'],
                ]
            ],
            [
                'name' => 'Monthly Fees',
                'attributes' => [
                    ['content' => 'Monthly Service', 'type' => 'number'],
                    ['content' => 'Pin Debit Monthly', 'type' => 'number'],
                    ['content' => 'Govt Compliance', 'type' => 'number'],
                    ['content' => 'PCI Monthly Fee', 'type' => 'number'],
                    ['content' => 'Quantum Standard Club', 'type' => 'number'],
                    ['content' => 'Next Day Funding', 'type' => 'number'],
                    ['content' => 'Monthly Minimum', 'type' => 'number'],
                    ['content' => 'EBT Monthly', 'type' => 'number'],
                    ['content' => 'Licensing Fee', 'type' => 'number'],
                    ['content' => 'Security Software', 'type' => 'number'],
                    ['content' => 'Quantum Premium Club', 'type' => 'number'],
                ]
            ],
            [
                'name' => 'Miscellaneous Fees',
                'attributes' => [
                    ['content' => 'Chargeback Fee (Per Occurrence)', 'type' => 'number'],
                    ['content' => 'ACH Reject Fee (Per Occurrence)', 'type' => 'number'],
                    ['content' => 'TIN Mis-Match (Until Validated)', 'type' => 'number'],
                    ['content' => 'PCI Non-Compliance (Until Compliant)', 'type' => 'number'],
                    ['content' => 'POS Software (Monthly)', 'type' => 'number'],
                    ['content' => 'SPM Monthly Fee', 'type' => 'number'],
                    ['content' => 'Early Termination Fee', 'type' => 'number'],
                    ['content' => 'Retrieval Fee (Per Occurrence)', 'type' => 'number'],
                    ['content' => 'Annual Fee', 'type' => 'number'],
                    ['content' => 'PCI Annual Fee', 'type' => 'number'],
                    ['content' => 'Risk Monitoring (Monthly)', 'type' => 'number'],
                    ['content' => 'SPM Setup Fee', 'type' => 'number'],
                    ['content' => 'High Risk Registration Fee', 'type' => 'number'],
                    ['content' => 'Agreement Expiration Date', 'type' => 'select', 'options' => ['1' => 1, '2' => 2, '3' => 3, '4' => 4, '5' => 5]],
                ]
                ],
                [
                'name' => 'Retail, Non-Retail, Wireless',
                'attributes' => [
                    ['content' => 'Gateway Setup Fee', 'type' => 'number'],
                    ['content' => 'Gateway Transaction Fee', 'type' => 'number'],
                    ['content' => 'Gateway Monthly Fee', 'type' => 'number'],
                    ['content' => 'Gateway Batch Fee', 'type' => 'number'],
                ]
            ],
            [
                'name' => 'Wireless Fees',
                'attributes' => [
                    ['content' => 'Setup Fee', 'type' => 'number'],
                    ['content' => 'Monthly Fee', 'type' => 'number'],
                    ['content' => 'Quantity', 'type' => 'select', 'options' => ['1' => 1, '2' => 2, '3' => 3, '4' => 4, '5' => 5]],
                    ['content' => 'Wireless Plan', 'type' => 'select', 'options' => ['none' => 1, 'basic' => 2, 'standard' => 3, 'premium' => 4]],
                ]
            ],

            // end of tier plan

            // other plan
            [
                'name' => 'Authorization & Per Item Fees',
                'attributes' => [
                    ['content' => 'Visa/MC/Discover Networks', 'type' => 'number'],
                    ['content' => 'Pin Debit', 'type' => 'number'],
                    ['content' => 'Electronic AVS', 'type' => 'number'],
                    ['content' => 'Voice AVS', 'type' => 'number'],
                    ['content' => 'Return Transactions', 'type' => 'number'],
                    ['content' => 'Micros Fee (Per Transaction)', 'type' => 'number'],
                    ['content' => 'AMEX/Fleet/Other', 'type' => 'number'],
                    ['content' => 'EBT', 'type' => 'number'],
                    ['content' => 'Voice Auth', 'type' => 'number'],
                    ['content' => 'Sales Transaction Fee', 'type' => 'number'],
                    ['content' => 'Batch Fee (Per Item)', 'type' => 'number'],
                ]
                ],
                [
                'name' => 'Monthly Fees',
                'attributes' => [
                    ['content' => 'Monthly Service', 'type' => 'number'],
                    ['content' => 'Pin Debit Monthly', 'type' => 'number'],
                    ['content' => 'Govt Compliance', 'type' => 'number'],
                    ['content' => 'PCI Monthly Fee', 'type' => 'number'],
                    ['content' => 'Quantum Standard Club', 'type' => 'number'],
                    ['content' => 'Next Day Funding', 'type' => 'number'],
                    ['content' => 'Monthly Minimum', 'type' => 'number'],
                    ['content' => 'EBT Monthly', 'type' => 'number'],
                    ['content' => 'Licensing Fee', 'type' => 'number'],
                    ['content' => 'Security Software', 'type' => 'number'],
                    ['content' => 'Quantum Premium Club', 'type' => 'number'],
                ]
            ],
            [
                'name' => 'Miscellaneous Fees',
                'attributes' => [
                    ['content' => 'Chargeback Fee (Per Occurrence)', 'type' => 'number'],
                    ['content' => 'ACH Reject Fee (Per Occurrence)', 'type' => 'number'],
                    ['content' => 'TIN Mis-Match (Until Validated)', 'type' => 'number'],
                    ['content' => 'PCI Non-Compliance (Until Compliant)', 'type' => 'number'],
                    ['content' => 'POS Software (Monthly)', 'type' => 'number'],
                    ['content' => 'SPM Monthly Fee', 'type' => 'number'],
                    ['content' => 'Early Termination Fee', 'type' => 'number'],
                    ['content' => 'Retrieval Fee (Per Occurrence)', 'type' => 'number'],
                    ['content' => 'Annual Fee', 'type' => 'number'],
                    ['content' => 'PCI Annual Fee', 'type' => 'number'],
                    ['content' => 'Risk Monitoring (Monthly)', 'type' => 'number'],
                    ['content' => 'SPM Setup Fee', 'type' => 'number'],
                    ['content' => 'High Risk Registration Fee', 'type' => 'number'],
                    ['content' => 'Agreement Expiration Date', 'type' => 'select', 'options' => ['1' => 1, '2' => 2, '3' => 3, '4' => 4, '5' => 5]],]
                    ],
                    [
                        'name' => 'Retail, Non-Retail, Wireless',
                        'attributes' => [
                            ['content' => 'Gateway Setup Fee', 'type' => 'number'],
                            ['content' => 'Gateway Transaction Fee', 'type' => 'number'],
                            ['content' => 'Gateway Monthly Fee', 'type' => 'number'],
                            ['content' => 'Gateway Batch Fee', 'type' => 'number'],
                        ]
                    ],
                    [
                        'name' => 'Wireless Fees',
                        'attributes' => [
                            ['content' => 'Setup Fee', 'type' => 'number'],
                            ['content' => 'Monthly Fee', 'type' => 'number'],
                            ['content' => 'Quantity', 'type' => 'select', 'options' => ['1' => 1, '2' => 2, '3' => 3, '4' => 4, '5' => 5]],
                            ['content' => 'Wireless Plan', 'type' => 'select', 'options' => ['none' => 1, 'basic' => 2, 'standard' => 3, 'premium' => 4]],
                        ]
                    ],

        ];
        foreach ($types as $type) {
            $attributeType = new AttributeType;
            $attributeType->toFill($type, ['attributes']);
            $attributeType->save();
            $attributeType->attributes()->createMany($type['attributes']);
        }
    }
}
