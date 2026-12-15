<?php

namespace Database\Seeders;

use App\Models\Setting;
use Illuminate\Database\Seeder;

class InvoiceSettingsSeeder extends Seeder
{
    /**
     * The issuer of the subscription invoices. Only the name and address are real: replace the rest
     * under "Setări platformă" before issuing real invoices. Values already saved there are kept.
     */
    public function run(): void
    {
        collect([
            'name' => 'A&A Digital Solutions SRL',
            'address' => 'Strada Calea Unirii nr. 273, loc. Boldești-Scăieni, jud. Prahova',
            'cui' => 'RO00000000',
            'reg_com' => 'J29/0000/2026',
            'email' => 'facturare@example.com',
            'phone' => '0700 000 000',
            'bank' => 'Banca Exemplu',
            'iban' => 'RO00 XXXX 0000 0000 0000 0000',
        ])->each(fn (string $value, string $field) => Setting::firstOrCreate(
            ['key' => "invoice.{$field}"],
            ['value' => $value],
        ));
    }
}
