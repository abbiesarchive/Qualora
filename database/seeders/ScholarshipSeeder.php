<?php

namespace Database\Seeders;

use App\Models\Scholarship;
use Illuminate\Database\Seeder;

class ScholarshipSeeder extends Seeder
{
    public function run(): void
    {
        $year = (int) today()->format('Y');

        // SAMPLE DATA FOR LOCAL DEVELOPMENT ONLY. These are not real scholarships:
        // names say "(Sample)" and links point to example.com. Real scholarships are
        // entered by admins through the admin form or the AI import, never seeded.
        // Together they cover every eligibility rule, so the UI can be tested.
        $scholarshipsData = [
            [
                'name' => 'Beasiswa S2 Dalam Negeri (Sample)',
                'provider' => 'Qualora Sample Foundation',
                'level' => 'S2',
                'scholarship_type' => 'full',
                'scholarship_category' => 'Fully Funded',
                'study_countries' => ['Indonesia'],
                'min_gpa' => 3.00,
                'max_age' => 35,
                'requires_degree_completed' => true,
                'deadline' => today()->addDays(30),
                'announcement_date' => today()->addDays(60),
                'official_url' => 'https://example.com/sample-s2-dalam-negeri',
                'description' => 'Sample data for development. A fully funded master\'s scholarship at an Indonesian university for applicants who have finished S1.',
                'eligibility' => [
                    'additional_notes' => 'Sample: applicants must hold an S1 degree when they apply.',
                ],
                'benefits' => [
                    ['type' => 'Tuition', 'name' => 'Biaya Kuliah Penuh', 'amount' => null, 'desc' => 'Sample benefit.'],
                    ['type' => 'Living Allowance', 'name' => 'Biaya Hidup Bulanan', 'amount' => 3000000, 'currency' => 'IDR', 'desc' => 'Sample benefit.'],
                ],
                'documents' => [
                    ['name' => 'Ijazah dan Transkrip S1', 'desc' => 'Sample document.', 'required' => true],
                    ['name' => 'Esai Rencana Studi', 'desc' => 'Sample document.', 'required' => true],
                ],
                'selections' => [
                    ['name' => 'Seleksi Administrasi', 'order' => 1, 'date' => today()->addDays(30), 'desc' => 'Sample stage.'],
                    ['name' => 'Wawancara', 'order' => 2, 'date' => today()->addDays(45), 'desc' => 'Sample stage.'],
                ],
            ],
            [
                'name' => 'UK Master\'s Leadership Award (Sample)',
                'provider' => 'Qualora Sample Foundation',
                'level' => 'S2',
                'scholarship_type' => 'full',
                'scholarship_category' => 'Fully Funded',
                'study_countries' => ['United Kingdom'],
                'study_field_categories' => ['Social Sciences & Law', 'Business & Economics'],
                'requires_degree_completed' => true,
                'min_experience_years' => 2,
                'language_tests' => [['test' => 'IELTS', 'min_score' => 6.5], ['test' => 'TOEFL iBT', 'min_score' => 79]],
                'deadline' => today()->addDays(45),
                'announcement_date' => today()->addDays(120),
                'official_url' => 'https://example.com/sample-uk-masters',
                'description' => 'Sample data for development. A one-year master\'s in the UK that asks for two years of work experience.',
                'benefits' => [
                    ['type' => 'Tuition', 'name' => 'Tuition fees', 'amount' => null, 'desc' => 'Sample benefit.'],
                    ['type' => 'Travel', 'name' => 'Return flights', 'amount' => null, 'desc' => 'Sample benefit.'],
                ],
                'documents' => [
                    ['name' => 'Two reference letters', 'desc' => 'Sample document.', 'required' => true],
                    ['name' => 'IELTS certificate', 'desc' => 'Sample document.', 'required' => true],
                ],
                'selections' => [
                    ['name' => 'Online application', 'order' => 1, 'date' => today()->addDays(45), 'desc' => 'Sample stage.'],
                    ['name' => 'Interview', 'order' => 2, 'date' => today()->addDays(90), 'desc' => 'Sample stage.'],
                ],
            ],
            [
                'name' => 'Japan Doctoral Research Scholarship (Sample)',
                'provider' => 'Qualora Sample Foundation',
                'level' => 'S3',
                'scholarship_type' => 'full',
                'scholarship_category' => 'Fully Funded',
                'study_countries' => ['Japan'],
                'min_gpa' => 3.25,
                'max_age' => 35,
                'requires_degree_completed' => true,
                'language_tests' => [['test' => 'TOEFL iBT', 'min_score' => 80], ['test' => 'IELTS', 'min_score' => 6.0], ['test' => 'JLPT', 'min_score' => 2]],
                'deadline' => today()->addDays(20),
                'announcement_date' => today()->addDays(100),
                'official_url' => 'https://example.com/sample-japan-phd',
                'description' => 'Sample data for development. A PhD scholarship in Japan for applicants with a finished master\'s degree.',
                'benefits' => [
                    ['type' => 'Living Allowance', 'name' => 'Monthly stipend', 'amount' => null, 'desc' => 'Sample benefit.'],
                ],
                'documents' => [
                    ['name' => 'Research proposal', 'desc' => 'Sample document.', 'required' => true],
                ],
            ],
            [
                'name' => 'Beasiswa Pascasarjana ASN (Sample)',
                'provider' => 'Qualora Sample Foundation',
                'level' => 'S2/S3',
                'scholarship_type' => 'full',
                'scholarship_category' => 'Fully Funded',
                'study_countries' => null, // any country: the student chooses
                'min_gpa' => 3.00,
                'max_age' => 40,
                'requires_degree_completed' => true,
                'requires_civil_servant' => true,
                'deadline' => today()->addDays(25),
                'announcement_date' => today()->addDays(70),
                'official_url' => 'https://example.com/sample-asn',
                'description' => 'Sample data for development. A master\'s or PhD scholarship only for civil servants (ASN).',
                'documents' => [
                    ['name' => 'SK Pengangkatan ASN', 'desc' => 'Sample document.', 'required' => true],
                    ['name' => 'Surat Izin Atasan', 'desc' => 'Sample document.', 'required' => true],
                ],
            ],
            [
                'name' => 'Australia Master\'s Opportunity Grant (Sample)',
                'provider' => 'Qualora Sample Foundation',
                'level' => 'S2',
                'scholarship_type' => 'partial',
                'scholarship_category' => 'Partial',
                'study_countries' => ['Australia', 'New Zealand'],
                'min_gpa' => 3.25,
                'requires_degree_completed' => false,
                'requires_financial_need' => true,
                'language_tests' => [['test' => 'IELTS', 'min_score' => 6.5]],
                'deadline' => today()->addDays(35),
                'announcement_date' => today()->addDays(80),
                'official_url' => 'https://example.com/sample-australia',
                'description' => 'Sample data for development. A partial master\'s grant that final-year S1 students can apply for, for students with financial need.',
                'benefits' => [
                    ['type' => 'Tuition', 'name' => 'Tuition discount', 'amount' => null, 'desc' => 'Sample benefit.'],
                ],
                'documents' => [
                    ['name' => 'Latest transcript', 'desc' => 'Sample document.', 'required' => true],
                    ['name' => 'Proof of family income', 'desc' => 'Sample document.', 'required' => true],
                ],
            ],
        ];

        foreach ($scholarshipsData as $data) {
            $eligibility = $data['eligibility'] ?? [];
            $benefits = $data['benefits'] ?? [];
            $documents = $data['documents'] ?? [];
            $selections = $data['selections'] ?? [];

            unset($data['eligibility'], $data['benefits'], $data['documents'], $data['selections']);

            $scholarship = Scholarship::firstOrNew(['name' => $data['name'], 'year' => $year]);
            $scholarship->forceFill($data + [
                'year' => $year,
                'open_date' => today()->subDays(10),
                'last_verified' => today(),
                'is_active' => true,
            ])->save();

            // 1. Sync Eligibility
            if ($eligibility) {
                $scholarship->eligibility()->updateOrCreate([], $eligibility);
            }

            // 2. Sync Benefits
            $scholarship->benefitsList()->delete();
            foreach ($benefits as $b) {
                $scholarship->benefitsList()->create([
                    'benefit_type' => $b['type'],
                    'benefit_name' => $b['name'],
                    'amount' => $b['amount'],
                    'currency' => $b['currency'] ?? 'IDR',
                    'benefit_description' => $b['desc'] ?? null,
                    'coverage_status' => 'Fully Covered',
                ]);
            }

            // 3. Sync Documents
            $scholarship->documentsList()->delete();
            foreach ($documents as $d) {
                $scholarship->documentsList()->create([
                    'document_name' => $d['name'],
                    'document_description' => $d['desc'] ?? null,
                    'is_required' => $d['required'] ?? true,
                ]);
            }

            // 4. Sync Selection Stages
            $scholarship->selections()->delete();
            foreach ($selections as $s) {
                $scholarship->selections()->create([
                    'stage_name' => $s['name'],
                    'stage_order' => $s['order'],
                    'estimated_date' => $s['date'],
                    'stage_description' => $s['desc'] ?? null,
                    'is_required' => true,
                ]);
            }
        }
    }
}
