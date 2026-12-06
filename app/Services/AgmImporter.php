<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

class AgmImporter
{
    /**
     * Copy shareholders and admin users from the legacy `agm` database.
     *
     * @return array{shareholders: int, users: int}
     */
    public function import(): array
    {
        $shareholders = 0;
        $users = 0;

        $existingShareholders = DB::table('shareholders')->pluck('id')->flip();
        $rows = DB::connection('agm')->table('shareholder_person')->orderBy('id')->get();
        $payload = [];

        foreach ($rows as $row) {
            if ($existingShareholders->has($row->id)) {
                continue;
            }

            $checked = in_array($row->checked, ['Yes', 'No'], true) ? $row->checked : 'No';
            $payload[] = [
                'id' => $row->id,
                'name' => $row->name,
                'nrc_number' => $row->nrc_number,
                'share_cert' => $row->share_cert,
                'phone' => $row->phone,
                'email' => $row->email,
                'address' => $row->address,
                'nrc_front' => $row->nrc_front,
                'nrc_back' => $row->nrc_back,
                'answer1' => $row->answer1,
                'answer2' => $row->answer2,
                'answer3' => $row->answer3,
                'answer4' => $row->answer4,
                'answer5' => $row->answer5,
                'answer6' => $row->answer6,
                'answer7' => $row->answer7,
                'answer8' => $row->answer8,
                'checked' => $checked,
                'access_ip_address' => $row->access_ip_address,
                'created_at' => $row->updated_time,
                'updated_at' => $row->updated_time,
            ];
        }

        foreach (array_chunk($payload, 100) as $chunk) {
            DB::table('shareholders')->insert($chunk);
            $shareholders += count($chunk);
        }

        $existingUsers = DB::table('users')->pluck('username')->flip();
        $legacyUsers = DB::connection('agm')->table('users')->orderBy('id')->get();
        foreach ($legacyUsers as $user) {
            if ($existingUsers->has($user->username)) {
                continue;
            }

            DB::table('users')->insert([
                'id' => $user->id,
                'fullname' => $user->fullname,
                'username' => $user->username,
                'password' => $user->password,
                'user_active' => $user->user_active === 'N' ? 'N' : 'Y',
                'login_attempt' => (int) $user->login_attempt,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            $users++;
        }

        if (DB::getDriverName() === 'mysql') {
            $nextShareholder = ((int) DB::table('shareholders')->max('id')) + 1;
            $nextUser = ((int) DB::table('users')->max('id')) + 1;
            DB::statement('ALTER TABLE shareholders AUTO_INCREMENT = '.$nextShareholder);
            DB::statement('ALTER TABLE users AUTO_INCREMENT = '.$nextUser);
        }

        return ['shareholders' => $shareholders, 'users' => $users];
    }
}
