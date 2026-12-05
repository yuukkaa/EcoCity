<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $adminPassword = Hash::make('adminpass');
        $admin2Password = Hash::make('adminpass2');
        $userPassword = Hash::make('userpass1');

        $admin1 = User::firstOrNew(['email' => 'admin@ecocity.wsk']);
        $admin1->fill([
            'name' => 'Администратор EcoCity',
            'phone' => '+77000000001',
            'password' => $adminPassword,
        ]);
        $admin1->role = UserRole::Admin;
        $admin1->save();

        $admin2 = User::firstOrNew(['email' => 'admin2@ecocity.wsk']);
        $admin2->fill([
            'name' => 'Второй администратор',
            'phone' => '+77000000002',
            'password' => $admin2Password,
        ]);
        $admin2->role = UserRole::Admin;
        $admin2->save();

        $names = [
            1 => 'Айгерим Садыкова',
            2 => 'Данияр Нурланов',
            3 => 'Мадина Касымова',
            4 => 'Тимур Алимов',
            5 => 'Алина Серикова',
            6 => 'Ерлан Жумабаев',
            7 => 'Сауле Бекова',
            8 => 'Арман Тулегенов',
            9 => 'Динара Омарова',
            10 => 'Нурсултан Абенов',
            11 => 'Камила Исаева',
            12 => 'Руслан Кенжебаев',
            13 => 'Жанар Мусаева',
            14 => 'Олжас Смагулов',
            15 => 'Асель Бектурова',
            16 => 'Бауржан Есенов',
            17 => 'Гульназ Рахимова',
            18 => 'Ильяс Кожахметов',
            19 => 'Лаура Досанова',
            20 => 'Мурат Сапаров',
            21 => 'Назерке Тасова',
            22 => 'Павел Ким',
            23 => 'Раушан Ахметова',
            24 => 'Санжар Болатов',
            25 => 'Томирис Ержанова',
            26 => 'Улан Каримов',
            27 => 'Фарида Сулейменова',
            28 => 'Хасан Байжанов',
            29 => 'Шолпан Куанышева',
            30 => 'Эльдар Маратов',
        ];

        for ($i = 1; $i <= 30; $i++) {
            $num = str_pad((string) $i, 2, '0', STR_PAD_LEFT);
            $user = User::firstOrNew(['email' => "user{$num}@ecocity.wsk"]);
            $user->fill([
                'name' => $names[$i],
                'phone' => '+770110000'.$num,
                'password' => $userPassword,
            ]);
            $user->role = UserRole::User;
            if ($i === 30) {
                $user->is_blocked = true;
                $user->blocked_reason = 'Нарушение правил сообщества';
                $user->blocked_at = now();
            }
            $user->save();
        }
    }
}
