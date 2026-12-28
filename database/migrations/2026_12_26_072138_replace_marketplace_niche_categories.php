<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * @return array<string, string>
     */
    private function categories(): array
    {
        return [
            'AI Agents & Automation' => 'Agent workflows, copilots, and process automation.',
            'Data Analytics & Business Intelligence' => 'Dashboards, reporting, and decision intelligence.',
            'Data Engineering & AI Integration' => 'Pipelines, warehouses, and AI-ready data platforms.',
            'AI Infrastructure & MLOps' => 'Model serving, evaluation, and production ML operations.',
            'Software Development & DevOps' => 'Engineering teams, CI/CD, and developer platforms.',
            'IoT & Industrial AI' => 'Connected devices, factories, and industrial intelligence.',
            'Cybersecurity & Compliance' => 'Security operations, risk, and regulatory compliance.',
            'Computer Vision & Visual AI' => 'Image, video, and visual inspection systems.',
            'Voice & Conversational AI' => 'Speech, chat, and conversational assistants.',
            'Energy & Climate Technology' => 'Energy systems, climate software, and sustainability tech.',
            'Marketing & E-Commerce AI' => 'Growth, retail, and commerce automation.',
            'FinTech & Financial AI' => 'Banking, payments, investing, and financial intelligence.',
            'Education Technology (EdTech)' => 'Learning platforms, classrooms, and training tools.',
            'Health, Fitness & Wellness Technology' => 'Care, fitness, and wellness products and platforms.',
        ];
    }

    /**
     * @return list<string>
     */
    private function previousCategories(): array
    {
        return [
            'Technology',
            'Software & IT',
            'Software and IT',
            'Business',
            'Finance',
            'Health',
            'Education',
            'Travel',
            'Fashion & Beauty',
            'Fashion and Beauty',
            'Lifestyle',
            'Real Estate',
            'E-commerce',
            'Automotive',
            'Sports',
            'Food',
            'Agriculture & Farming',
            'Agriculture and Farming',
            'Legal',
            'Marketing',
        ];
    }

    public function up(): void
    {
        if (! Schema::hasTable('niches')) {
            return;
        }

        $now = now();
        $categories = $this->categories();

        foreach ($categories as $name => $description) {
            $existing = DB::table('niches')->where('niche_name', $name)->first();

            if ($existing === null) {
                DB::table('niches')->insert([
                    'niche_name' => $name,
                    'description' => $description,
                    'status' => 'active',
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);

                continue;
            }

            DB::table('niches')->where('id', $existing->id)->update([
                'description' => $description,
                'status' => 'active',
                'updated_at' => $now,
            ]);
        }

        $keep = array_keys($categories);
        $oldIds = DB::table('niches')->whereNotIn('niche_name', $keep)->pluck('id');

        if ($oldIds->isNotEmpty() && Schema::hasTable('website_niches')) {
            DB::table('website_niches')->whereIn('niche_id', $oldIds)->delete();
        }

        if ($oldIds->isNotEmpty()) {
            DB::table('niches')->whereIn('id', $oldIds)->delete();
        }

        if (Schema::hasTable('websites') && Schema::hasColumn('websites', 'niche')) {
            DB::table('websites')->whereNotIn('niche', $keep)->update(['niche' => 'Unassigned']);
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('niches')) {
            return;
        }

        $now = now();
        $keep = array_keys($this->categories());
        $newIds = DB::table('niches')->whereIn('niche_name', $keep)->pluck('id');

        if ($newIds->isNotEmpty() && Schema::hasTable('website_niches')) {
            DB::table('website_niches')->whereIn('niche_id', $newIds)->delete();
        }

        if ($newIds->isNotEmpty()) {
            DB::table('niches')->whereIn('id', $newIds)->delete();
        }

        foreach ($this->previousCategories() as $name) {
            if (DB::table('niches')->where('niche_name', $name)->exists()) {
                continue;
            }

            DB::table('niches')->insert([
                'niche_name' => $name,
                'description' => null,
                'status' => 'active',
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }
};
