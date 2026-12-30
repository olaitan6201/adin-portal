<?php

namespace Database\Seeders;

use App\Models\Course;
use App\Models\Programme;
use Illuminate\Database\Seeder;

class CourseSeeder extends Seeder
{
    public function run(): void
    {
        $programmes = Programme::all();

        foreach ($programmes as $programme) {
            $prefix = strtoupper(preg_replace('/[^A-Za-z]/', '', $programme->code ?: 'GEN'));
            $prefix = substr($prefix, 0, 3) ?: 'GEN';

            $courses = [
                // First Semester
                ['code' => 'GST111', 'title' => 'Communication in English I', 'credit_units' => 2, 'level' => 100, 'semester' => 'First', 'is_elective' => false],
                ['code' => 'GST113', 'title' => 'Nigerian Peoples and Culture', 'credit_units' => 2, 'level' => 100, 'semester' => 'First', 'is_elective' => false],
                ['code' => "{$prefix}101", 'title' => "Introduction to {$programme->name} I", 'credit_units' => 3, 'level' => 100, 'semester' => 'First', 'is_elective' => false],
                ['code' => "{$prefix}103", 'title' => "Principles & Foundations of {$programme->name}", 'credit_units' => 3, 'level' => 100, 'semester' => 'First', 'is_elective' => false],
                ['code' => "{$prefix}105", 'title' => 'Quantitative Methods & Statistics I', 'credit_units' => 3, 'level' => 100, 'semester' => 'First', 'is_elective' => true],

                // Second Semester
                ['code' => 'GST112', 'title' => 'Logic, Philosophy and Human Existence', 'credit_units' => 2, 'level' => 100, 'semester' => 'Second', 'is_elective' => false],
                ['code' => 'COS102', 'title' => 'Introduction to Computing & Digital Literacy', 'credit_units' => 3, 'level' => 100, 'semester' => 'Second', 'is_elective' => false],
                ['code' => "{$prefix}102", 'title' => "Introduction to {$programme->name} II", 'credit_units' => 3, 'level' => 100, 'semester' => 'Second', 'is_elective' => false],
                ['code' => "{$prefix}104", 'title' => "Applied Studies in {$programme->name}", 'credit_units' => 3, 'level' => 100, 'semester' => 'Second', 'is_elective' => false],
            ];

            foreach ($courses as $course) {
                Course::updateOrCreate(
                    [
                        'programme_id' => $programme->id,
                        'code' => $course['code'],
                    ],
                    array_merge($course, ['is_active' => true])
                );
            }
        }

        $this->command->info('Sample 100-Level courses seeded across all programmes.');
    }
}
