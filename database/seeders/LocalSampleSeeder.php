<?php

namespace Database\Seeders;

use App\Models\Application;
use App\Models\CanonicalJob;
use App\Models\Resume;
use App\Models\SearchProfile;
use App\Models\User;
use App\Services\SiteSettings;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * A made-up job search for local development, run by docker/dev-start.sh.
 * All or nothing, and only into a database without users.
 */
class LocalSampleSeeder extends Seeder
{
    private const JOBS = [
        ['Staff Frontend Engineer', 'Example Health', 'remote_only', 'Remote (US)', 0.86, 91],
        ['Senior Platform Engineer', 'Sample Freight', 'hybrid_ok', 'Atlanta, GA', 0.79, 82],
        ['Principal Engineer', 'Placeholder Bank', 'onsite', 'New York, NY', 0.71, 74],
        ['Engineering Manager', 'Demo Studios', 'hybrid_ok', 'Austin, TX', 0.63, 58],
        ['Full-Stack Developer', 'Test Kitchen Co.', 'remote_only', 'Remote', 0.55, 49],
    ];

    public function run(): void
    {
        if (app()->isProduction() || User::exists()) {
            return;
        }

        DB::transaction(function () {
            $this->call(DatabaseSeeder::class);

            // The login that compose.yaml names
            $user = User::factory()->create(['name' => 'Local Owner', 'email' => 'owner@example.com', 'password' => 'local-only']);
            $user->forceFill(['role' => 'admin'])->save();
            $resume = Resume::factory()->parsed()->default()->create(['user_id' => $user->id, 'name' => 'Staff engineer']);
            $profile = SearchProfile::factory()->create(['user_id' => $user->id, 'resume_id' => $resume->id, 'name' => 'Staff engineer search']);

            foreach (self::JOBS as $i => [$title, $company, $remote, $place, $similarity, $fit]) {
                $job = CanonicalJob::factory()->create([
                    'source' => 'sample',
                    'source_board' => 'sample',
                    'title' => $title,
                    'company_name' => $company,
                    'remote_mode' => $remote,
                    'location_raw' => $place,
                    'apply_url' => 'https://example.com/jobs/'.($i + 1),
                    'posted_at' => now()->subDays($i),
                ]);
                DB::table('job_matches')->insert([
                    'user_id' => $user->id,
                    'search_profile_id' => $profile->id,
                    'canonical_job_id' => $job->id,
                    'stage1_score' => $similarity,
                    'stage2_score' => $fit,
                    'stage2_rationale' => 'Sample rationale: the role continues what the resume shows.',
                    'stage2_gaps' => json_encode([['requirement' => 'Sample requirement', 'severity' => 'stretch']]),
                    'stage2_narrative' => 'Sample narrative for local development.',
                    'stage2_at' => now(),
                ]);
                if ($i < 2) {
                    Application::factory()->create([
                        'user_id' => $user->id,
                        'canonical_job_id' => $job->id,
                        'search_profile_id' => $profile->id,
                        'resume_id' => $resume->id,
                        'status' => $i === 0 ? 'saved' : 'applied',
                        'applied_at' => $i === 0 ? null : now()->subDay(),
                    ]);
                }
            }
        });

        // Ranking needs an AI key, and would replace the sample scores after a day
        app(SiteSettings::class)->set('rerank_enabled', false);
    }
}
