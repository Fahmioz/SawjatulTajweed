<?php

namespace Database\Seeders;

use App\Models\Material;
use App\Models\MaterialItem;
use App\Models\Teacher;
use Illuminate\Database\Seeder;

class SampleMaterialSeeder extends Seeder
{
    public function run(): void
    {
        $teacher = Teacher::query()->whereHas('user', function ($query) {
            $query->where('email', 'teach@gmail.com');
        })->first() ?? Teacher::query()->first();

        if (! $teacher) {
            $this->command?->warn('No teacher found; sample materials were not added.');
            return;
        }

        $samples = [
            [
                'title' => 'Madd Rules: Recitation Practice',
                'description' => 'A starter reference for identifying natural and extended elongation in Quranic recitation.',
                'category' => 'Madd Rules',
                'item_title' => 'Quranic verse for Madd practice',
                'item_description' => 'Listen, recite slowly, and compare elongation with recitation reference.',
                'path' => 'https://quran.com/2/1',
            ],
            [
                'title' => 'Idgham Billa Ghunnah: Essentials',
                'description' => 'Introductory material for merging without nasalization, with Quranic recitation practice.',
                'category' => 'Idgham Billa Ghunnah',
                'item_title' => 'Quranic recitation reference',
                'item_description' => 'Locate occurrences, recite carefully, and check against recitation.',
                'path' => 'https://quran.com',
            ],
            [
                'title' => 'Idgham Bi Ghunnah: Essentials',
                'description' => 'Introductory material for merging with nasalization and a short starter checklist.',
                'category' => 'Idgham Bi Ghunnah',
                'item_title' => 'Tajweed study reference',
                'item_description' => 'Review the pattern, find examples, and recite them slowly.',
                'path' => 'https://corpus.quran.com',
            ],
            [
                'title' => 'Quranic Orthography & Tajweed Reference',
                'description' => 'General readable reference for Quranic spelling, pauses, and recitation review.',
                'category' => 'Others',
                'item_title' => 'Quranic reference library',
                'item_description' => 'Open trusted Quranic text and recitation references.',
                'path' => 'https://quran.com',
            ],
        ];

        foreach ($samples as $sample) {
            $material = Material::query()->firstOrNew(
                ['teacher_id' => $teacher->id, 'title' => $sample['title']]
            );

            if (! $material->exists) {
                $material->description = $sample['description'];
                $material->type = 'document';
            }
            $material->category = $sample['category'];
            $material->is_public = true;
            $material->save();

            MaterialItem::query()->firstOrCreate(
                ['material_id' => $material->material_id, 'path' => $sample['path']],
                [
                    'type' => 'url',
                    'title' => $sample['item_title'],
                    'description' => $sample['item_description'],
                ]
            );
        }
    }
}
