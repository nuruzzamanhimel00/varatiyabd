<?php

namespace Database\Seeders;

use App\Enums\PlaceCategory;
use App\Enums\PlaceSource;
use App\Enums\PlaceStatus;
use App\Models\Place;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * A small starter set of well-known landmarks (SRS 7.9: a manually verified
 * place database). Public facts typed by hand, coordinates are approximate and
 * every row says so; nothing is copied from any map provider. Idempotent: rows
 * are matched by slug, so re-running never duplicates or overwrites an admin's
 * later edits to status or visibility.
 */
class PlaceSeeder extends Seeder
{
    private const NOTE = 'approximate; verify before launch';

    public function run(): void
    {
        foreach ($this->landmarks() as [$category, $nameEn, $nameBn, $latitude, $longitude]) {
            Place::query()->firstOrCreate(
                ['slug' => Str::slug($nameEn)],
                [
                    'name_bn' => $nameBn,
                    'name_en' => $nameEn,
                    'category' => $category,
                    'latitude' => $latitude,
                    'longitude' => $longitude,
                    'source' => PlaceSource::Manual,
                    'source_note' => self::NOTE,
                    'status' => PlaceStatus::Verified,
                    'is_public' => true,
                    'verified_at' => now(),
                ],
            );
        }
    }

    /**
     * @return list<array{PlaceCategory, string, string, float, float}>
     */
    private function landmarks(): array
    {
        return [
            // Dhaka
            [PlaceCategory::Hospital, 'Dhaka Medical College Hospital', 'ঢাকা মেডিকেল কলেজ হাসপাতাল', 23.7258, 90.3976],
            [PlaceCategory::University, 'Bangabandhu Sheikh Mujib Medical University', 'বঙ্গবন্ধু শেখ মুজিব মেডিকেল বিশ্ববিদ্যালয়', 23.7390, 90.3956],
            [PlaceCategory::Hospital, 'Square Hospital', 'স্কয়ার হাসপাতাল', 23.7525, 90.3815],
            [PlaceCategory::Hospital, 'Labaid Specialized Hospital', 'ল্যাবএইড স্পেশালাইজড হাসপাতাল', 23.7430, 90.3813],
            [PlaceCategory::University, 'University of Dhaka', 'ঢাকা বিশ্ববিদ্যালয়', 23.7340, 90.3928],
            [PlaceCategory::University, 'Bangladesh University of Engineering and Technology', 'বাংলাদেশ প্রকৌশল বিশ্ববিদ্যালয় (বুয়েট)', 23.7265, 90.3925],
            [PlaceCategory::College, 'Dhaka College', 'ঢাকা কলেজ', 23.7344, 90.3860],
            [PlaceCategory::Market, 'New Market', 'নিউ মার্কেট', 23.7335, 90.3849],
            [PlaceCategory::ShoppingMall, 'Bashundhara City Shopping Complex', 'বসুন্ধরা সিটি শপিং কমপ্লেক্স', 23.7510, 90.3910],
            [PlaceCategory::ShoppingMall, 'Jamuna Future Park', 'যমুনা ফিউচার পার্ক', 23.8130, 90.4240],
            [PlaceCategory::Mosque, 'Baitul Mukarram National Mosque', 'বায়তুল মোকাররম জাতীয় মসজিদ', 23.7305, 90.4122],
            [PlaceCategory::Park, 'Ramna Park', 'রমনা পার্ক', 23.7380, 90.4010],
            [PlaceCategory::Bank, 'Bangladesh Bank Head Office', 'বাংলাদেশ ব্যাংক প্রধান কার্যালয়', 23.7330, 90.4170],
            [PlaceCategory::GovernmentOffice, 'Bangladesh Secretariat', 'বাংলাদেশ সচিবালয়', 23.7305, 90.4000],
            [PlaceCategory::BusStand, 'Mohakhali Bus Terminal', 'মহাখালী বাস টার্মিনাল', 23.7785, 90.4045],
            [PlaceCategory::RailwayStation, 'Kamalapur Railway Station', 'কমলাপুর রেলওয়ে স্টেশন', 23.7315, 90.4262],
            [PlaceCategory::MetroStation, 'Mirpur 10 Metro Station', 'মিরপুর ১০ মেট্রো স্টেশন', 23.8069, 90.3687],

            // Chattogram
            [PlaceCategory::Hospital, 'Chattogram Medical College Hospital', 'চট্টগ্রাম মেডিকেল কলেজ হাসপাতাল', 22.3590, 91.8310],
            [PlaceCategory::RailwayStation, 'Chattogram Railway Station', 'চট্টগ্রাম রেলওয়ে স্টেশন', 22.3253, 91.8412],
            [PlaceCategory::University, 'University of Chittagong', 'চট্টগ্রাম বিশ্ববিদ্যালয়', 22.4710, 91.7860],
            [PlaceCategory::University, 'Chittagong University of Engineering and Technology', 'চট্টগ্রাম প্রকৌশল ও প্রযুক্তি বিশ্ববিদ্যালয় (চুয়েট)', 22.4617, 91.9709],
            [PlaceCategory::Mosque, 'Andarkilla Shahi Jame Mosque', 'আন্দরকিল্লা শাহী জামে মসজিদ', 22.3358, 91.8340],

            // Khulna
            [PlaceCategory::University, 'Khulna University', 'খুলনা বিশ্ববিদ্যালয়', 22.8991, 89.5017],
            [PlaceCategory::University, 'Khulna University of Engineering and Technology', 'খুলনা প্রকৌশল ও প্রযুক্তি বিশ্ববিদ্যালয় (কুয়েট)', 22.8995, 89.5030],
        ];
    }
}
