<?php

namespace Database\Seeders;

use App\Models\Destination;
use App\Models\Package;
use App\Models\PackageDeparture;
use App\Models\Review;
use App\Models\User;
use Illuminate\Database\Seeder;

class BangladeshTourSeeder extends Seeder
{
    public function run(): void
    {
        $traveler = User::where('email', 'traveler@ghurbo.demo')->first();
        $admin = User::where('email', 'admin@ghurbo.demo')->first();

        foreach ($this->catalog() as $destinationSlug => $destination) {
            $destinationModel = Destination::updateOrCreate(
                ['slug' => $destinationSlug],
                [
                    'name' => $destination['name'],
                    'division' => $destination['division'],
                    'description' => $destination['description'],
                    'image_url' => $destination['image_url'],
                    'is_active' => true,
                    'is_featured' => $destination['is_featured'] ?? false,
                ],
            );

            foreach ($destination['packages'] as $package) {
                $packageModel = Package::updateOrCreate(
                    ['slug' => $package['slug']],
                    [
                        'destination_id' => $destinationModel->id,
                        'title' => $package['title'],
                        'description' => $package['description'],
                        'price' => $package['price'],
                        'duration_days' => $package['duration_days'],
                        'cover_image_url' => $destination['image_url'],
                        'is_active' => true,
                    ],
                );

                foreach ($package['departures'] as $departure) {
                    // Match by date (not the raw timestamp) so re-seeding stays idempotent.
                    $existing = PackageDeparture::where('package_id', $packageModel->id)
                        ->whereDate('start_date', $departure['start_date'])
                        ->first();

                    if ($existing) {
                        $existing->update([
                            'end_date' => $departure['end_date'],
                            'seats_total' => $departure['seats_total'],
                            'price' => $package['price'],
                            'status' => 'open',
                        ]);
                    } else {
                        PackageDeparture::create([
                            'package_id' => $packageModel->id,
                            'start_date' => $departure['start_date'],
                            'end_date' => $departure['end_date'],
                            'seats_total' => $departure['seats_total'],
                            'seats_available' => $departure['seats_total'],
                            'price' => $package['price'],
                            'status' => 'open',
                        ]);
                    }
                }

                foreach ($package['reviews'] as $index => $review) {
                    $reviewer = $index % 2 === 0 ? $traveler : $admin;

                    if ($reviewer === null) {
                        continue;
                    }

                    Review::updateOrCreate(
                        [
                            'user_id' => $reviewer->id,
                            'package_id' => $packageModel->id,
                        ],
                        [
                            'rating' => $review['rating'],
                            'comment' => $review['comment'],
                            'is_published' => true,
                        ],
                    );
                }
            }
        }
    }

    /**
     * 6 destinations, 12 packages (2 each) with departures and reviews.
     *
     * @return array<string, array<string, mixed>>
     */
    private function catalog(): array
    {
        $image = fn (string $prompt): string => 'https://coresg-normal.trae.ai/api/ide/v1/text_to_image?prompt='
            .urlencode($prompt).'&image_size=landscape_16_9';

        return [
            'coxs-bazar' => [
                'name' => "Cox's Bazar",
                'division' => 'Chattogram',
                'is_featured' => true,
                'description' => 'Home to the longest natural sea beach in the world.',
                'image_url' => $image("Cox's Bazar beach sunset Bangladesh"),
                'packages' => [
                    [
                        'title' => "Cox's Bazar Beach Escape",
                        'slug' => 'coxs-bazar-beach-escape',
                        'price' => 6500,
                        'duration_days' => 3,
                        'description' => 'Sun, sand and seafood along the world\'s longest natural beach.',
                        'departures' => [
                            ['start_date' => '2027-01-10', 'end_date' => '2027-01-12', 'seats_total' => 30],
                            ['start_date' => '2027-02-14', 'end_date' => '2027-02-16', 'seats_total' => 30],
                        ],
                        'reviews' => [
                            ['rating' => 5, 'comment' => 'The sunset at Laboni beach was unreal.'],
                            ['rating' => 4, 'comment' => 'Great value, delicious seafood.'],
                        ],
                    ],
                    [
                        'title' => 'Himchari & Inani Adventure',
                        'slug' => 'himchari-inani-adventure',
                        'price' => 8200,
                        'duration_days' => 4,
                        'description' => 'Waterfalls, hilltop viewpoints and the coral-filled Inani beach.',
                        'departures' => [
                            ['start_date' => '2027-01-20', 'end_date' => '2027-01-23', 'seats_total' => 24],
                            ['start_date' => '2027-03-05', 'end_date' => '2027-03-08', 'seats_total' => 24],
                        ],
                        'reviews' => [
                            ['rating' => 5, 'comment' => 'Himchari waterfall and the drive were fantastic.'],
                        ],
                    ],
                ],
            ],
            'sundarbans' => [
                'name' => 'Sundarbans',
                'division' => 'Khulna',
                'is_featured' => true,
                'description' => 'The largest mangrove forest on earth, home of the Royal Bengal Tiger.',
                'image_url' => $image('Sundarbans mangrove forest boat Bangladesh'),
                'packages' => [
                    [
                        'title' => 'Sundarbans Mangrove Cruise',
                        'slug' => 'sundarbans-mangrove-cruise',
                        'price' => 9500,
                        'duration_days' => 3,
                        'description' => 'A three-day boat cruise deep into the mangrove wilderness.',
                        'departures' => [
                            ['start_date' => '2027-01-15', 'end_date' => '2027-01-17', 'seats_total' => 20],
                            ['start_date' => '2027-02-19', 'end_date' => '2027-02-21', 'seats_total' => 20],
                        ],
                        'reviews' => [
                            ['rating' => 5, 'comment' => 'Sleeping on the boat under the stars was magic.'],
                            ['rating' => 4, 'comment' => 'Spotted deer everywhere, worth every taka.'],
                        ],
                    ],
                    [
                        'title' => 'Karamjal Wildlife Safari',
                        'slug' => 'karamjal-wildlife-safari',
                        'price' => 5200,
                        'duration_days' => 2,
                        'description' => 'Short safari to the Karamjal wildlife breeding centre.',
                        'departures' => [
                            ['start_date' => '2027-02-02', 'end_date' => '2027-02-03', 'seats_total' => 18],
                        ],
                        'reviews' => [
                            ['rating' => 4, 'comment' => 'Nice weekend getaway, saw crocodiles and deer.'],
                        ],
                    ],
                ],
            ],
            'sylhet' => [
                'name' => 'Sylhet',
                'division' => 'Sylhet',
                'is_featured' => true,
                'description' => 'Rolling tea gardens, rivers and shrines in the green heart of Bangladesh.',
                'image_url' => $image('Sylhet tea garden green hills Bangladesh'),
                'packages' => [
                    [
                        'title' => 'Sylhet Tea Garden Retreat',
                        'slug' => 'sylhet-tea-garden-retreat',
                        'price' => 7200,
                        'duration_days' => 3,
                        'description' => 'Wake up among endless rows of tea bushes and rolling hills.',
                        'departures' => [
                            ['start_date' => '2027-01-22', 'end_date' => '2027-01-24', 'seats_total' => 28],
                            ['start_date' => '2027-03-12', 'end_date' => '2027-03-14', 'seats_total' => 28],
                        ],
                        'reviews' => [
                            ['rating' => 5, 'comment' => 'Finlay Tea Estate was so peaceful.'],
                        ],
                    ],
                    [
                        'title' => 'Srimangal Rainforest Trail',
                        'slug' => 'srimangal-rainforest-trail',
                        'price' => 8800,
                        'duration_days' => 4,
                        'description' => 'Lawachara forest walks, seven-layer tea and Bisnakandi.',
                        'departures' => [
                            ['start_date' => '2027-02-08', 'end_date' => '2027-02-11', 'seats_total' => 22],
                        ],
                        'reviews' => [
                            ['rating' => 5, 'comment' => 'The seven-layer tea was a highlight!'],
                            ['rating' => 4, 'comment' => 'Lovely forest walks with a great guide.'],
                        ],
                    ],
                ],
            ],
            'bandarban' => [
                'name' => 'Bandarban',
                'division' => 'Chattogram',
                'is_featured' => true,
                'description' => 'The highest peaks and most rugged hill tracts of Bangladesh.',
                'image_url' => $image('Bandarban hill tracts mountains Bangladesh'),
                'packages' => [
                    [
                        'title' => 'Bandarban Hill Tracts Trek',
                        'slug' => 'bandarban-hill-tracts-trek',
                        'price' => 9800,
                        'duration_days' => 4,
                        'description' => 'Trek through remote hill villages and bamboo forests.',
                        'departures' => [
                            ['start_date' => '2027-01-18', 'end_date' => '2027-01-21', 'seats_total' => 16],
                            ['start_date' => '2027-03-01', 'end_date' => '2027-03-04', 'seats_total' => 16],
                        ],
                        'reviews' => [
                            ['rating' => 5, 'comment' => 'Challenging trek with stunning mountain views.'],
                        ],
                    ],
                    [
                        'title' => 'Nilgiri & Chimbuk Explorer',
                        'slug' => 'nilgiri-chimbuk-explorer',
                        'price' => 7600,
                        'duration_days' => 3,
                        'description' => 'Sunrise from Nilgiri and the winding road to Chimbuk Hill.',
                        'departures' => [
                            ['start_date' => '2027-02-25', 'end_date' => '2027-02-27', 'seats_total' => 20],
                        ],
                        'reviews' => [
                            ['rating' => 5, 'comment' => 'Sunrise above the clouds at Nilgiri.'],
                            ['rating' => 4, 'comment' => 'Smooth trip, great local food stops.'],
                        ],
                    ],
                ],
            ],
            'saint-martins-island' => [
                'name' => "Saint Martin's Island",
                'division' => 'Chattogram',
                'is_featured' => false,
                'description' => "Bangladesh's only coral island with crystal-clear water.",
                'image_url' => $image("Saint Martin's Island clear water beach Bangladesh"),
                'packages' => [
                    [
                        'title' => "Saint Martin's Island Getaway",
                        'slug' => 'saint-martins-island-getaway',
                        'price' => 8900,
                        'duration_days' => 3,
                        'description' => 'Ferry across the Bay of Bengal to a coral island paradise.',
                        'departures' => [
                            ['start_date' => '2027-01-25', 'end_date' => '2027-01-27', 'seats_total' => 26],
                            ['start_date' => '2027-02-15', 'end_date' => '2027-02-17', 'seats_total' => 26],
                        ],
                        'reviews' => [
                            ['rating' => 5, 'comment' => 'Crystal water and coconut groves, pure bliss.'],
                        ],
                    ],
                    [
                        'title' => 'Coral Island Snorkeling',
                        'slug' => 'coral-island-snorkeling',
                        'price' => 6900,
                        'duration_days' => 2,
                        'description' => 'Snorkel the coral gardens and watch the sunset at Chera Dwip.',
                        'departures' => [
                            ['start_date' => '2027-03-08', 'end_date' => '2027-03-09', 'seats_total' => 18],
                        ],
                        'reviews' => [
                            ['rating' => 4, 'comment' => 'Chera Dwip at sunset is unforgettable.'],
                        ],
                    ],
                ],
            ],
            'sajek-valley' => [
                'name' => 'Sajek Valley',
                'division' => 'Chattogram',
                'is_featured' => true,
                'description' => 'The land of clouds in the Rangamati hill district.',
                'image_url' => $image('Sajek Valley clouds hills Bangladesh'),
                'packages' => [
                    [
                        'title' => 'Sajek Valley Cloud Tour',
                        'slug' => 'sajek-valley-cloud-tour',
                        'price' => 8400,
                        'duration_days' => 3,
                        'description' => 'Walk above a sea of clouds and watch sunrise from Konglak Hill.',
                        'departures' => [
                            ['start_date' => '2027-01-12', 'end_date' => '2027-01-14', 'seats_total' => 24],
                            ['start_date' => '2027-02-20', 'end_date' => '2027-02-22', 'seats_total' => 24],
                        ],
                        'reviews' => [
                            ['rating' => 5, 'comment' => 'Floating above the clouds at Konglak was surreal.'],
                            ['rating' => 4, 'comment' => 'Cold nights, amazing views, go prepared.'],
                        ],
                    ],
                    [
                        'title' => 'Rangamati & Sajek Combo',
                        'slug' => 'rangamati-sajek-combo',
                        'price' => 10500,
                        'duration_days' => 4,
                        'description' => 'Lake cruise in Rangamati followed by two nights in Sajek.',
                        'departures' => [
                            ['start_date' => '2027-03-18', 'end_date' => '2027-03-21', 'seats_total' => 20],
                        ],
                        'reviews' => [
                            ['rating' => 5, 'comment' => 'Great combination of lake and hills.'],
                        ],
                    ],
                ],
            ],
        ];
    }
}
