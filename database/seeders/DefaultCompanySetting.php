<?php

namespace Database\Seeders;

use App\Models\Settings;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DefaultCompanySetting extends Seeder
{
  /**
   * Run the database seeds.
   */
  public function run(): void
  {
    $company = User::query()
      ->whereIn('type', [User::ROLE_SUPER_ADMIN, 'admin'])
      ->orderBy('id')
      ->first();

    if (empty($company)) {
      return;
    }

    $defaultCompanySetting = companySettingDefaults($company->id);

    foreach ($defaultCompanySetting as $key => $value) {
      $setting = Settings::where('name', $key)->where('created_by', $company->id)->first();
      if (empty($setting)) {
        $data = [
          'name' => $key,
          'value' => $value,
          'created_by' => $company->id
        ];
        Settings::create($data);
      }
    }
  }
}
