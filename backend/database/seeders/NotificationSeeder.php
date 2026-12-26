<?php

namespace Database\Seeders;

use App\Models\Booking;
use App\Models\Complaint;
use App\Models\GroupTripRegistration;
use App\Models\ProviderProfile;
use App\Models\User;
use App\Notifications\BookingFailedForAdmins;
use App\Notifications\BookingReceived;
use App\Notifications\BookingStatusChanged;
use App\Notifications\ComplaintHandled;
use App\Notifications\GroupTripRegistrationChanged;
use App\Notifications\NewComplaintFiled;
use App\Notifications\NewProviderRegistered;
use App\Notifications\ProviderAccountReviewed;
use Database\Seeders\Concerns\RefusesProduction;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Seeder;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class NotificationSeeder extends Seeder
{
    use RefusesProduction;

    private const UNREAD_PER_USER = 3;

    /** @var list<array{user: User, notification: Notification, at: Carbon}> */
    private array $entries = [];

    /**
     * Add, once, the in-app notifications the demo activity would have produced. No mail is sent.
     */
    public function run(): void
    {
        $this->refuseProduction();

        $providers = collect(ProviderSeeder::profiles());
        $tourists = TouristSeeder::tourists();
        $admins = User::where('role', 'admin')->where('status', 'active')->get();
        $userIds = [...$tourists->modelKeys(), ...$providers->pluck('user_id'), ...$admins->modelKeys()];

        if (DatabaseNotification::where('notifiable_type', (new User)->getMorphClass())->whereIn('notifiable_id', $userIds)->exists()) {
            return;
        }

        $this->entries = [];
        $this->addBookings([...$tourists->modelKeys(), ...$providers->pluck('user_id')], $admins);
        $this->addComplaints($tourists->modelKeys(), $admins);
        $this->addRegistrations($providers->pluck('id')->all());
        $this->addProviderReviews($providers->all(), $admins);

        DB::transaction($this->store(...));
    }

    /**
     * @param  list<int>  $userIds
     * @param  Collection<int, User>  $admins
     */
    private function addBookings(array $userIds, Collection $admins): void
    {
        $bookings = Booking::with(['user', 'service.provider.user', 'statusHistory'])->whereIn('user_id', $userIds)->get();

        foreach ($bookings as $booking) {
            $provider = $booking->service->provider->user;

            foreach ($booking->statusHistory as $entry) {
                $status = $entry->to_status;
                $bookingThen = (clone $booking)->setAttribute('status', $status);

                if (in_array($status, ['pending', 'confirmed', 'rejected', 'cancelled', 'failed'], true)) {
                    $this->add($booking->user, new BookingStatusChanged($bookingThen), $entry->created_at);
                }

                $providerEvent = ['pending' => 'new', 'cancel_requested' => 'cancel_requested', 'cancelled' => 'cancelled'][$status] ?? null;

                if ($providerEvent !== null) {
                    $this->add($provider, new BookingReceived($bookingThen, $providerEvent), $entry->created_at);
                }

                if ($status === 'failed') {
                    $this->addForAll($admins, new BookingFailedForAdmins($bookingThen), $entry->created_at);
                }
            }
        }
    }

    /**
     * @param  list<int>  $touristIds
     * @param  Collection<int, User>  $admins
     */
    private function addComplaints(array $touristIds, Collection $admins): void
    {
        foreach (Complaint::with(['user', 'service', 'provider'])->whereIn('user_id', $touristIds)->get() as $complaint) {
            $this->addForAll($admins, new NewComplaintFiled($complaint), $complaint->created_at);

            if ($complaint->status !== 'open') {
                $this->add($complaint->user, new ComplaintHandled($complaint), $complaint->updated_at);
            }
        }
    }

    /**
     * @param  list<int>  $providerIds
     */
    private function addRegistrations(array $providerIds): void
    {
        $registrations = GroupTripRegistration::with(['user', 'trip.provider.user'])
            ->whereHas('trip', fn ($trip) => $trip->whereIn('provider_id', $providerIds))
            ->get();

        foreach ($registrations as $registration) {
            $office = $registration->trip->provider->user;
            $this->add($office, new GroupTripRegistrationChanged($registration), $registration->created_at);

            if ($registration->status === 'cancelled') {
                $this->add($office, new GroupTripRegistrationChanged($registration, 'cancelled'), $registration->updated_at);
            }
        }
    }

    /**
     * @param  array<string, ProviderProfile>  $providers
     * @param  Collection<int, User>  $admins
     */
    private function addProviderReviews(array $providers, Collection $admins): void
    {
        foreach ($providers as $provider) {
            if ($provider->account_status === 'pending') {
                $this->addForAll($admins, new NewProviderRegistered($provider), $provider->created_at);
            }

            if ($provider->account_status === 'rejected') {
                $this->add($provider->user, new ProviderAccountReviewed($provider), $provider->updated_at);
            }
        }
    }

    /**
     * @param  Collection<int, User>  $users
     */
    private function addForAll(Collection $users, Notification $notification, Carbon $at): void
    {
        foreach ($users as $user) {
            $this->add($user, $notification, $at);
        }
    }

    private function add(User $user, Notification $notification, Carbon $at): void
    {
        $this->entries[] = ['user' => $user, 'notification' => $notification, 'at' => $at];
    }

    /**
     * Each user's newest notifications stay unread.
     */
    private function store(): void
    {
        $byUser = collect($this->entries)->sortByDesc('at')->groupBy(fn (array $entry): int => $entry['user']->id);

        foreach ($byUser as $entries) {
            foreach ($entries->values() as $index => ['user' => $user, 'notification' => $notification, 'at' => $at]) {
                $user->notifications()->forceCreate([
                    'id' => (string) Str::uuid(),
                    'type' => $notification->databaseType($user),
                    'data' => $notification->toArray($user),
                    'read_at' => $index < self::UNREAD_PER_USER ? null : $at->copy()->addHour()->min(now()),
                    'created_at' => $at,
                    'updated_at' => $at,
                ]);
            }
        }
    }
}
