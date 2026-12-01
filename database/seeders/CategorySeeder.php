<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    public function run(): void
    {
        $tree = [
            'Фильмы' => ['Боевики', 'Комедии', 'Драмы', 'Триллеры', 'Фантастика', 'Ужасы', 'Мелодрамы'],
            'Сериалы' => ['Детективные', 'Исторические', 'Комедийные'],
            'Мультфильмы' => ['Детские', 'Для взрослых'],
            'Аниме' => [],
        ];

        foreach ($tree as $parentName => $children) {
            $parent = Category::factory()->create(['name' => $parentName]);

            foreach ($children as $childName) {
                Category::factory()->create(['name' => $childName, 'parent_id' => $parent->id]);
            }
        }
    }
}
