<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     *
     * @return void
     */
    public function run()
    {
        // $this->call(ProvincesSeeder::class);
        // $this->call(DistrictsSeeder::class);
        // $this->call(TambonsSeeder::class);
        // $this->call(OrganizationsSeeder::class);
        // $this->call(ZonesSeeder::class);
        // $this->call(SubzonesSeeder::class);

        // $this->call(RolesSeeder::class);
        // $this->call(PermissionsSeeder::class);
        // $this->call(AdminSeeder::class);
        $this->call(TabwaterStaffSeeder::class);


        //   $this->call(swat\SwatM7User::class);
        $this->call(swat\SwatM7Invoice::class);
        // $this->call(swat\SwatM8User::class);
        $this->call(swat\SwatM8Invoice::class);
        // $this->call(swat\SwatM15User::class);
        $this->call(swat\SwatM15Invoice::class);
      
        // $this->call(swat\SwatM16User::class);
        $this->call(swat\SwatM16Invoice::class);
    }
}
