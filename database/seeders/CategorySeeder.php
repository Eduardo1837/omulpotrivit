<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    public function run(): void
    {
        // --- 8 Top-level categories (including the 4 original categories) ---
        $catIT = Category::updateOrCreate(
            ['name' => 'IT & Programare'],
            ['description' => 'Servicii de dezvoltare web, scripturi și meditații IT.', 'parent_id' => null]
        );

        $catGaming = Category::updateOrCreate(
            ['name' => 'Gaming & Game Dev'],
            ['description' => 'Asistență în jocuri, creare servere și dezvoltare 3D.', 'parent_id' => null]
        );

        $catGatit = Category::updateOrCreate(
            ['name' => 'Gastronomie'],
            ['description' => 'Preparare mâncare la domiciliu, catering și rețete personalizate.', 'parent_id' => null]
        );

        $catCuratenie = Category::updateOrCreate(
            ['name' => 'Curățenie & Casă'],
            ['description' => 'Servicii de curățenie, întreținere locuință și reparații mărunte.', 'parent_id' => null]
        );

        $catDesign = Category::updateOrCreate(
            ['name' => 'Design & Foto-Video'],
            ['description' => 'Grafică publicitară, branding, fotografie de eveniment și montaj video.', 'parent_id' => null]
        );

        Category::updateOrCreate(
            ['name' => 'Educație & Meditații'],
            ['description' => 'Pregătire pentru Bacalaureat, Evaluare Națională, limbi străine și cursuri particulare.', 'parent_id' => null]
        );

        Category::updateOrCreate(
            ['name' => 'Auto & Transport'],
            ['description' => 'Transport marfă, mutări mobilă, diagnoză auto și detailing profesional.', 'parent_id' => null]
        );

        Category::updateOrCreate(
            ['name' => 'Sănătate & Fitness'],
            ['description' => 'Antrenamente personale, planuri de nutriție, kinetoterapie și masaj terapeutic.', 'parent_id' => null]
        );

        // --- 4 Subcategories (demonstrating hierarchical parent_id relationships) ---
        Category::updateOrCreate(
            ['name' => 'Dezvoltare Web & Mobile'],
            [
                'description' => 'Site-uri de prezentare, magazine online, aplicații Laravel, React și Flutter.',
                'parent_id' => $catIT->id,
            ]
        );

        Category::updateOrCreate(
            ['name' => 'Meditații IT & Rețelistică'],
            [
                'description' => 'Pregătire informatică, algoritmică, baze de date și configurare rețele.',
                'parent_id' => $catIT->id,
            ]
        );

        Category::updateOrCreate(
            ['name' => 'Instalații & Reparații'],
            [
                'description' => 'Electricieni, instalatori sanitari, montaj mobilier și reparații electrocasnice.',
                'parent_id' => $catCuratenie->id,
            ]
        );

        Category::updateOrCreate(
            ['name' => 'Fotografie & Editare Video'],
            [
                'description' => 'Ședințe foto portret/produs, filmare cu drona și editare Reels/YouTube.',
                'parent_id' => $catDesign->id,
            ]
        );
    }
}
