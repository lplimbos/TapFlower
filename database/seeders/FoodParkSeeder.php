<?php

namespace Database\Seeders;

/**
 * Food Park PV as a second, sample restaurant (database/seed-data/foodpark.php). Staging only:
 * it is NOT in DatabaseSeeder, so production never gets it by accident (the real Food Park page
 * is still the static one). Run: php artisan db:seed --class=FoodParkSeeder --force
 */
class FoodParkSeeder extends RestaurantDataSeeder
{
    protected const FILE = 'foodpark';
}
