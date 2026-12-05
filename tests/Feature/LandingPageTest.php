<?php

use App\Models\Household;
use App\Models\User;
use App\Services\System\BarangayProfileDataService;
use Inertia\Testing\AssertableInertia as Assert;

test('landing page loads successfully with Inertia props', function () {
    $head = User::factory()->create();
    Household::create([
        'household_code' => 'HH-2026-0101',
        'family_head_id' => $head->id,
        'address' => '123 Mabini St',
        'purok_sitio' => 'Purok 1',
        'status' => 'verified',
    ]);

    $expectedProfile = app(BarangayProfileDataService::class)->getLandingData();
    $expectedHouseholds = Household::count();

    $response = $this->get(route('home'));

    $response->assertOk();
    $response->assertInertia(fn (Assert $page) => $page
        ->component('welcome')
        ->has('t')
        ->has('locale')
        ->has('statistics')
        ->has('barangay_profile', fn (Assert $profile) => $profile
            ->where('term', $expectedProfile['term'])
            ->where('demographics.total_population', $expectedProfile['demographics']['total_population'])
            ->where('punong_barangay.name', 'Cecilia M. Decillo')
            ->has('barangay_officials', 9)
            ->has('sk_officials', 10)
            ->has('appointed_workers', 8)
            ->where('counts.barangay_officials', 10)
            ->where('counts.sk_officials', 10)
            ->where('counts.appointed_workers', 79)
            ->where('counts.total_personnel', 99)
        )
        ->where('statistics.total_population', $expectedProfile['demographics']['total_population'])
        ->where('statistics.total_households', $expectedHouseholds)
        ->missing('statistics.actual_population')
        ->where('statistics.total_officials', 99)
        ->has('services')
        ->has('announcements')
    );
});

test('locale switch endpoint toggles session locale', function () {
    $response = $this->post(route('locale.switch'), [
        'locale' => 'fil',
    ]);

    $response->assertSessionHas('locale', 'fil');

    $response = $this->post(route('locale.switch'), [
        'locale' => 'en',
    ]);

    $response->assertSessionHas('locale', 'en');
});

test('public inquiry form successfully validates and processes inquiry with test turnstile', function () {
    $response = $this->post(route('inquiry.submit'), [
        'name' => 'Maria Santos',
        'email' => 'maria@example.com',
        'subject' => 'Barangay Certificate Requirements',
        'message' => 'Good day, I would like to inquire about the turnaround time for a certificate of residency.',
        'cf-turnstile-response' => '1x00000000000000000000AA',
    ]);

    $response->assertSessionHas('success');

    $this->assertDatabaseHas('inquiries', [
        'name' => 'Maria Santos',
        'email' => 'maria@example.com',
        'subject' => 'Barangay Certificate Requirements',
        'status' => 'pending',
    ]);
});

test('public inquiry form rejects missing turnstile token', function () {
    $response = $this->post(route('inquiry.submit'), [
        'name' => 'Maria Santos',
        'email' => 'maria@example.com',
        'subject' => 'Inquiry',
        'message' => 'Inquiry message...',
        'cf-turnstile-response' => '',
    ]);

    $response->assertSessionHasErrors(['cf-turnstile-response']);
});
