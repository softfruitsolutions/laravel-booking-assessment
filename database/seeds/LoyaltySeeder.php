<?php

use App\Models\Booking;
use App\Models\LoyaltyTransaction;
use App\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

class LoyaltySeeder extends Seeder
{
    public function run()
    {
        LoyaltyTransaction::truncate();
        Booking::truncate();
        User::truncate();

        $sports = ['Badminton', 'Football', 'Tennis', 'Cricket', 'Basketball'];
        $venues = ['Downtown Arena', 'Riverside Courts', 'Greenfield Sports Hub', 'Central Turf', 'Eastside Complex'];

        for ($i = 1; $i <= 8; $i++) {
            $user = User::create([
                'name' => 'Player ' . $i,
                'email' => 'player' . $i . '@example.com',
                'password' => bcrypt('password'),
            ]);

            $bookingCount = rand(3, 6);

            for ($b = 0; $b < $bookingCount; $b++) {
                $booking = Booking::create([
                    'user_id' => $user->id,
                    'venue_name' => $venues[array_rand($venues)],
                    'sport' => $sports[array_rand($sports)],
                    'starts_at' => Carbon::now()->subDays(rand(1, 400)),
                    'amount' => rand(10, 80),
                ]);

                LoyaltyTransaction::create([
                    'user_id' => $user->id,
                    'type' => 'earn',
                    'points' => (int) ($booking->amount * 2),
                    'booking_id' => $booking->id,
                    'reference' => 'earn_' . $booking->id,
                    'note' => 'Points earned for booking ' . $booking->id,
                    'expired' => false,
                    'created_at' => $booking->starts_at,
                ]);
            }

            if (rand(0, 1)) {
                LoyaltyTransaction::create([
                    'user_id' => $user->id,
                    'type' => 'redeem',
                    'points' => rand(10, 50),
                    'booking_id' => null,
                    'reference' => 'rdm_seed_' . $user->id,
                    'note' => 'Redeemed at checkout',
                    'expired' => false,
                    'created_at' => Carbon::now()->subDays(rand(1, 30)),
                ]);
            }
        }
    }
}
