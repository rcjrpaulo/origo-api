<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Client;
use Illuminate\Database\Seeder;

class ClientSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $clients = [
            [
                'name' => 'Claudianus Boast',
                'email' => 'cboast0@fastcompany.com ',
                'phone' => '(19) 957645371',
                'state' => 'São Paulo',
                'city' => 'Araraquara',
                'birth_date' => '1993-03-07',
            ],
            [
                'name' => 'Loni Jennions',
                'email' => 'ljennions1@va.gov',
                'phone' => '(19) 905613161',
                'state' => 'São Paulo',
                'city' => 'Limeira',
                'birth_date' => '1985-05-09',
            ],
            [
                'name' => 'Margi Gilhouley',
                'email' => 'mgilhouley2@telegraph.co.uk',
                'phone' => '(19) 966290104',
                'state' => 'São Paulo',
                'city' => 'Araraquara',
                'birth_date' => '1984-09-13',
            ],
            [
                'name' => 'Lexy Sprulls',
                'email' => 'lsprulls3@moonfruit.com',
                'phone' => '(19) 976121601',
                'state' => 'São Paulo',
                'city' => 'Rio Claro',
                'birth_date' => '1999-10-19',
            ],
            [
                'name' => 'Marie Shatliff',
                'email' => 'mshatliff4@cbslocal.com',
                'phone' => '(19) 991376354',
                'state' => 'São Paulo',
                'city' => 'Rio Claro',
                'birth_date' => '1990-07-20',
            ],
            [
                'name' => 'Graig Mouncey',
                'email' => 'gmouncey5@so-net.ne.jp',
                'phone' => '(19) 941806149',
                'state' => 'São Paulo',
                'city' => 'Araraquara',
                'birth_date' => '1990-03-27',
            ],
            [
                'name' => 'Laurice Liger',
                'email' => 'lliger0@php.net',
                'phone' => '(35) 971740954',
                'state' => 'Minas Gerais',
                'city' => 'Areado',
                'birth_date' => '1992-10-25',
            ],
            [
                'name' => 'Kendrick Sooper',
                'email' => 'ksooper1@slate.com',
                'phone' => '(31) 944324086',
                'state' => 'Minas Gerais',
                'city' => 'Belo Horizonte',
                'birth_date' => '1981-06-02',
            ],
            [
                'name' => 'Gordon Levington',
                'email' => 'glevington2@hpost.com',
                'phone' => '(31) 922405868',
                'state' => 'Minas Gerais',
                'city' => 'Belo Horizonte',
                'birth_date' => '1993-11-25',
            ],
            [
                'name' => 'Noam Scolland',
                'email' => 'nscolland3@mozilla.org',
                'phone' => '(35) 996817669',
                'state' => 'Minas Gerais',
                'city' => 'Areado',
                'birth_date' => '1999-12-31',
            ],
            [
                'name' => 'Lindon Skehens',
                'email' => 'lskehens4@npr.org',
                'phone' => '(35) 967671104',
                'state' => 'Minas Gerais',
                'city' => 'Areado',
                'birth_date' => '1985-01-10',
            ],
            [
                'name' => 'Kimbra Rase',
                'email' => 'krase5@topsy.com',
                'phone' => '(35) 999428030',
                'state' => 'Minas Gerais',
                'city' => 'Areado',
                'birth_date' => '1999-05-05',
            ],
            [
                'name' => 'Lorenzo Fisk',
                'email' => 'lfisk6@businessweek.com',
                'phone' => '(31) 912695467',
                'state' => 'Minas Gerais',
                'city' => 'Belo Horizonte',
                'birth_date' => '1985-12-22',
            ],
            [
                'name' => 'Bourke Flavelle',
                'email' => 'bflavelle7@fc2.com',
                'phone' => '(35) 959386145',
                'state' => 'Minas Gerais',
                'city' => 'Itapeva',
                'birth_date' => '1984-04-10',
            ],
            [
                'name' => 'Curran McSharry',
                'email' => 'cmcsharry8@webeden.co.uk',
                'phone' => '(35) 902916131',
                'state' => 'Minas Gerais',
                'city' => 'Itapeva',
                'birth_date' => '1983-01-15',
            ],
            [
                'name' => 'Aveline Dowtry',
                'email' => 'adowtry9@miibeian.gov.cn',
                'phone' => '(31) 945227500',
                'state' => 'Minas Gerais',
                'city' => 'Belo Horizonte',
                'birth_date' => '1994-12-23',
            ],
            [
                'name' => 'John Sebastian',
                'email' => 'jsebastiana@cbslocal.com',
                'phone' => '(31) 907366740',
                'state' => 'Minas Gerais',
                'city' => 'Belo Horizonte',
                'birth_date' => '1998-04-06',
            ],
            [
                'name' => 'Reynolds Greenan',
                'email' => 'rgreenanb@bloomberg.com',
                'phone' => '(35) 923551410',
                'state' => 'Minas Gerais',
                'city' => 'Itapeva',
                'birth_date' => '1985-07-19',
            ],
        ];

        foreach ($clients as $client) {
            Client::factory()->create($client);
        }
    }
}
