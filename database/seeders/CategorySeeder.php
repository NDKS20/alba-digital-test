<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Faker\Factory as Faker;
use App\Models\Category;

class CategorySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $faker = Faker::create('id_ID'); // Indonesian locale for more relevant data

        // Define category types to make data more realistic
        $categoryTypes = [
            'Technology',
            'Health & Wellness',
            'Food & Drinks',
            'Travel & Tourism',
            'Fashion & Style',
            'Sports & Fitness',
            'Education & Learning',
            'Business & Finance',
            'Entertainment',
            'Home & Garden',
            'Arts & Crafts',
            'Music',
            'Photography',
            'Gaming',
            'Books & Literature',
            'Movies & TV',
            'Science',
            'Nature & Environment',
            'Politics',
            'Social Issues',
            'Automotive',
            'Real Estate',
            'Shopping',
            'Parenting',
            'Pets & Animals',
            'Cooking',
            'DIY & Home Improvement',
            'Beauty & Skincare',
            'Mental Health',
            'Career Development',
            'Investment',
            'Cryptocurrency',
            'Web Development',
            'Mobile Apps',
            'Artificial Intelligence',
            'Digital Marketing',
            'E-commerce',
            'Startup',
            'Productivity',
            'Lifestyle',
            'History',
            'Geography',
            'Philosophy',
            'Religion',
            'Culture',
            'Language Learning',
            'Outdoor Activities',
            'Indoor Games',
            'Community',
            'Networking'
        ];

        // Create 50 categories
        for ($i = 0; $i < 50; $i++) {
            Category::create([
                'name' => $categoryTypes[$i],
                'description' => $faker->paragraph(rand(1, 3)),
                'is_active' => $faker->boolean(85), // 85% chance of being active
                'created_at' => $faker->dateTimeBetween('-1 year', 'now'),
                'updated_at' => $faker->dateTimeBetween('-6 months', 'now'),
            ]);
        }

        // Create some additional random categories to demonstrate faker variety
        $this->command->info('CategorySeeder: Created 50 categories with Indonesian faker data.');
    }
}
