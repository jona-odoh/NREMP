<?php

namespace Database\Seeders;

use App\Models\BlogCategory;
use App\Models\BlogPost;
use App\Models\BlogPostTag;
use App\Models\User;
use App\Scopes\TenantScope;
use App\Services\BlogService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class BlogSeeder extends Seeder
{
    public function run(): void
    {
        $blogService = app(BlogService::class);
        $blogService->seedDefaultCategories();

        $author = User::withoutGlobalScope(TenantScope::class)
            ->whereNull('tenant_id')
            ->first()
            ?? User::withoutGlobalScope(TenantScope::class)->first();

        if ($author === null) {
            return;
        }

        $newsCat = BlogCategory::query()->where('slug', 'news')->firstOrFail();
        $insightsCat = BlogCategory::query()->where('slug', 'energy-insights')->firstOrFail();
        $caseCat = BlogCategory::query()->where('slug', 'case-studies')->firstOrFail();

        $posts = [
            [
                'slug' => 'remp-launches-national-rural-electrification-planning-platform',
                'category_id' => $newsCat->id,
                'title' => 'REMP launches national rural electrification planning platform',
                'excerpt' => 'REMP v2.0 is now live for all 36 States, the FCT, and 774 LGAs to coordinate reporting, field verification, and costed investment plans.',
                'is_featured' => true,
                'published_at' => now()->subDays(5),
                'tags' => ['Federal', 'Community', 'Funding'],
                'content' => <<<'MD'
The National Rural Electrification Needs Assessment and Planning Platform (REMP v2.0) is now operational for Nigerian States, Local Government Areas, and Federal electrification agencies. Designed from lessons gathered during the Kogi State pilot across Okene, Idah, and Kabba/Bunu, REMP provides one structured workflow from community electricity reporting to budget-capped investment planning.

## Why one national framework matters

Rural electrification agencies across Nigeria have historically worked with disconnected spreadsheets, inconsistent load assumptions, and paper field logs. When communities submit requests through informal channels, planners struggle to verify whether a village has a clinic, a school, or a nearby distribution line. Without auditable baselines, proposals stall during budget reviews and donor appraisals.

REMP v2.0 resolves this gap through four linked stages:

- **Public Reporting**: Residents and community leaders submit electricity needs online or by SMS and receive a unique tracking code (`NG-STATE-YEAR-NNNNNN`). Built-in 24-hour deduplication prevents duplicate entries per community while Nigeria GPS bounds validation flags out-of-range coordinates.
- **Field Verification**: Assigned LGA officers review incoming reports and dispatch field collectors using offline-capable forms. Collectors verify household counts, public institutions, terrain, road access, security status, and distance to the nearest grid line.
- **Energy Needs Assessment**: Energy analysts apply State-specific solar Peak Sun Hours, coincidence factors, and distribution loss margins to calculate connected load, diversified demand, daily energy requirements, and an auditable 0 to 100 FRD severity score.
- **Recommendation, Costing, and Planning**: An eight-rule engineering decision tree sizes solar home systems, solar hybrid mini-grids, institutional solar, water pumping, or grid extension assessments, paired with Naira CAPEX templates and weighted prioritisation.

## Strict State isolation with national visibility

REMP v2.0 uses row-level multi-tenancy so every State workspace isolates its operational data while still contributing standardised metrics to Federal dashboards. Development partners and mini-grid developers can access anonymised investment pipelines through the read-only Partner API, which strips all reporter personal contact information and rounds coordinates for community privacy.

State agencies can begin evaluating REMP immediately with a 14-day Free Trial workspace, with no payment card required.
MD,
            ],
            [
                'slug' => 'how-remp-calculates-demand-and-frd-scores',
                'category_id' => $insightsCat->id,
                'title' => 'How REMP calculates demand and FRD scores',
                'excerpt' => 'A plain-English walkthrough of household load math, coincidence factors, distribution losses, and the 0 to 100 FRD severity score.',
                'is_featured' => false,
                'published_at' => now()->subDays(3),
                'tags' => ['Solar', 'Mini-Grid', 'Community'],
                'content' => <<<'MD'
Every funding decision in rural electrification depends on transparent engineering math. In REMP v2.0, demand estimation and severity scoring are computed deterministically inside the assessment engine, with every parameter stored in an immutable snapshot alongside the completed assessment.

## Step 1: Household and institutional load

An energy analyst begins with the verified household count from the field visit and selects an appliance mix from the State appliance library — such as LED lighting, mobile phone charging, fans, refrigeration, or productive-use grain mills. Multiplying each appliance wattage by quantity per household and total households yields the total connected load in kilowatts.

Public facilities verified during the field visit — primary schools, health centres, community water pumps, and local markets — are calculated separately and added to the community energy profile so critical social loads are never overlooked.

## Step 2: Coincidence factor and distribution loss

Households do not run every appliance at the same moment. REMP applies a configurable settlement coincidence factor based on verified settlement density: dispersed settlements use a lower coincidence factor (default 0.60), clustered settlements use 0.70, and dense settlements use 0.75.

Next, REMP adds a configurable distribution loss margin (default 10 percent) to produce total diversified demand in kilowatts, alongside daily, monthly, and annual kilowatt-hour estimates sized against the State solar Peak Sun Hours profile.

## Step 3: The 0 to 100 FRD severity score

The Field Readiness and Demand (FRD) score ranks urgency on a 0 to 100 scale so planners can compare communities consistently across LGAs and States. The score weighs current electricity access, daily hours of supply, household population affected, verified public institutions, and priority community needs. Communities are grouped into four standard bands: Critical, High, Moderate, and Low.

Whenever a State updates its solar profile or loss margin, existing approved assessments retain their original parameter snapshot so historical planning reports remain fully auditable.
MD,
            ],
            [
                'slug' => 'kogi-pilot-what-we-learned-from-okene-idah-and-kabba-bunu',
                'category_id' => $caseCat->id,
                'title' => 'Kogi pilot: What we learned from Okene, Idah, and Kabba/Bunu',
                'excerpt' => 'Practical field lessons from piloting community reporting, offline verification, and terrain-aware costing across three Kogi LGAs.',
                'is_featured' => false,
                'published_at' => now()->subDay(),
                'tags' => ['Kogi', 'Mini-Grid', 'Solar'],
                'content' => <<<'MD'
Before expanding REMP to all 36 States and the FCT, the platform workflow was piloted in Kogi State across three contrasting Local Government Areas: Okene, Idah, and Kabba/Bunu. Testing across varied terrain, settlement densities, and connectivity conditions shaped the design of REMP v2.0.

## Offline resilience is non-negotiable in the field

Field collectors visiting rural wards outside LGA headquarters frequently encounter intermittent mobile coverage. During pilot testing, forms that depended on continuous internet connections forced officers to revert to paper notebooks and re-enter data days later. REMP v2.0 addresses this with local browser draft storage and Sanctum-authenticated synchronisation, plus an Excel bulk import workflow for teams returning from extended field trips.

## Terrain and riverine access change project economics

Comparing highland and clustered communities around Okene with riverine settlements near Idah and agricultural wards in Kabba/Bunu confirmed that flat per-kilowatt cost assumptions distort State budgets. Transporting panels, batteries, and mounting structures across seasonal roads or riverine corridors adds real logistics overhead.

In response, REMP v2.0 incorporates explicit logistics multipliers for terrain, grid distance, and security status inside every Naira cost estimate, alongside an inflation index and a standard five percent contingency line.

## Keeping citizen reporting simple

Residents submitting electricity challenges on basic smartphones need short forms and immediate confirmation. Splitting public reporting into three concise steps, allowing optional GPS capture without blocking submission when location services are disabled, and returning a clear tracking code immediately improved report completion and reduced duplicate submissions.

These pilot lessons now form the baseline workflow available to every State workspace in REMP v2.0.
MD,
            ],
        ];

        foreach ($posts as $item) {
            $post = BlogPost::withoutGlobalScope(TenantScope::class)->updateOrCreate(
                ['slug' => $item['slug']],
                [
                    'tenant_id' => null,
                    'author_id' => $author->id,
                    'category_id' => $item['category_id'],
                    'title' => $item['title'],
                    'excerpt' => $item['excerpt'],
                    'content' => $item['content'],
                    'featured_image' => null,
                    'featured_image_alt' => '',
                    'featured_image_credit' => null,
                    'status' => BlogPost::STATUS_PUBLISHED,
                    'published_at' => $item['published_at'],
                    'is_featured' => $item['is_featured'],
                    'reading_time_minutes' => $blogService->calculateReadingTime($item['content']),
                    'allow_comments' => false,
                ],
            );

            $tagIds = [];
            foreach ($item['tags'] as $tagName) {
                $tag = BlogPostTag::query()->firstOrCreate(
                    ['slug' => Str::slug($tagName)],
                    ['name' => $tagName],
                );
                $tagIds[] = $tag->id;
            }
            $post->tags()->sync($tagIds);
        }
    }
}
