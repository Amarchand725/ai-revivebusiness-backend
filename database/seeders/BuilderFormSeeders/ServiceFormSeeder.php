<?php

namespace Database\Seeders\BuilderFormSeeders;


use Illuminate\Database\Seeder;
use Database\Seeders\BuilderFormSeeders\ServiceForms\AnnualReportSeeder;
use Database\Seeders\BuilderFormSeeders\ServiceForms\BOIFilingSeeder;
use Database\Seeders\BuilderFormSeeders\ServiceForms\BookkeepingSeeder;
use Database\Seeders\BuilderFormSeeders\ServiceForms\BusinessDissolutionSeeder;
use Database\Seeders\BuilderFormSeeders\ServiceForms\BusinessFormationSeeder;
use Database\Seeders\BuilderFormSeeders\ServiceForms\BusinessPlanSeeder;
use Database\Seeders\BuilderFormSeeders\ServiceForms\BusinessTaxReturnSeeder;
use Database\Seeders\BuilderFormSeeders\ServiceForms\CertificateOfGoodStandingSeeder;
use Database\Seeders\BuilderFormSeeders\ServiceForms\DBAFormationSeeder;
use Database\Seeders\BuilderFormSeeders\ServiceForms\DUNSNumberSeeder;
use Database\Seeders\BuilderFormSeeders\ServiceForms\IRSAuditSeeder;
use Database\Seeders\BuilderFormSeeders\ServiceForms\IRSNoticesSeeder;
use Database\Seeders\BuilderFormSeeders\ServiceForms\ITINApplicationSeeder;
use Database\Seeders\BuilderFormSeeders\ServiceForms\OperatingAgreementSeeder;
use Database\Seeders\BuilderFormSeeders\ServiceForms\PayrollTaxSeeder;
use Database\Seeders\BuilderFormSeeders\ServiceForms\PersonalTaxReturnSeeder;
use Database\Seeders\BuilderFormSeeders\ServiceForms\ReinstatementSeeder;
use Database\Seeders\BuilderFormSeeders\ServiceForms\SalesTaxSeeder;
use Database\Seeders\BuilderFormSeeders\ServiceForms\VirtualBankAccountSeeder;
use Database\Seeders\BuilderFormSeeders\ServiceForms\VirtualCardsSeeder;

class ServiceFormSeeder extends Seeder
{
    // php artisan db:seed --class="Database\Seeders\BuilderFormSeeders\ServiceFormSeeder"

    public function run(): void
    {
        $this->call([
            BusinessFormationSeeder::class,
            BusinessDissolutionSeeder::class,
            ReinstatementSeeder::class,
            AnnualReportSeeder::class,
            CertificateOfGoodStandingSeeder::class,
            OperatingAgreementSeeder::class,
            DBAFormationSeeder::class,
            DUNSNumberSeeder::class,
            ITINApplicationSeeder::class,
            PersonalTaxReturnSeeder::class,
            BusinessTaxReturnSeeder::class,
            PayrollTaxSeeder::class,
            SalesTaxSeeder::class,
            BOIFilingSeeder::class,
            IRSNoticesSeeder::class,
            IRSAuditSeeder::class,
            BookkeepingSeeder::class,
            BusinessPlanSeeder::class,
            VirtualBankAccountSeeder::class,
            VirtualCardsSeeder::class,
        ]);
    }
}