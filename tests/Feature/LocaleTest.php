<?php

use App\Enums\UserRole;
use App\Http\Middleware\SetLocale;
use App\Models\Category;
use App\Models\User;

test('the website language follows the browser preference through sign in and sign out', function () {
    $admin = User::factory()->create(['role' => UserRole::ItcAdmin]);

    $this->get('/')
        ->assertSee('<html lang="en">', false)
        ->assertSee('data-theme-toggle', false)
        ->assertSee('aria-label="Bahasa Melayu"', false);

    $change = $this->post(route('locale.update', 'ms'), ['return_to' => '/login']);
    $change->assertRedirect('/login')->assertCookie(SetLocale::COOKIE, 'ms');
    $this->withCookie(SetLocale::COOKIE, $change->getCookie(SetLocale::COOKIE)->getValue());

    $this->get('/login')
        ->assertSee('<html lang="ms">', false)
        ->assertSeeText('Gunakan e-mel berdaftar dan peranan akaun anda.');

    $this->get('/forgot-password')->assertSeeText('Lupa kata laluan anda?')->assertSee('aria-label="Mod gelap"', false);
    $this->get('/register')->assertSeeText('Butiran pelajar')->assertSee('aria-label="Mod gelap"', false);
    $this->from('/login')->post('/login', [])->assertSessionHasErrors([
        'email' => 'Alamat e-mel diperlukan.',
    ]);

    $this->post('/login', [
        'email' => $admin->email,
        'password' => 'password',
        'role' => UserRole::ItcAdmin->value,
    ])->assertRedirect(route('itc.dashboard', absolute: false));

    $this->get(route('itc.dashboard'))
        ->assertSee('<html lang="ms">', false)
        ->assertSeeText('Papan Pemuka Pentadbir ITC')
        ->assertSeeText('Aktiviti Akan Datang')
        ->assertSee('aria-label="Bahasa Melayu" title="Bahasa Melayu" aria-pressed="true"', false);

    $this->post('/logout')->assertRedirect('/');
    $this->get('/')->assertSee('<html lang="ms">', false);

    $change = $this->post(route('locale.update', 'en'), ['return_to' => '/forgot-password']);
    $change->assertRedirect('/forgot-password')->assertCookie(SetLocale::COOKIE, 'en');
    $this->withCookie(SetLocale::COOKIE, $change->getCookie(SetLocale::COOKIE)->getValue())
        ->get('/forgot-password')->assertSeeText('Forgot your password?');
});

test('switching languages preserves the active page filters', function () {
    $category = Category::where('official_code', 7)->sole();
    $path = route('itc.activities.index', ['date' => 'upcoming', 'registration' => 'open', 'category' => $category->id], absolute: false);
    $this->actingAs(User::factory()->itcAdmin()->create())->get($path)
        ->assertOk()
        ->assertSee('<option value="'.$category->id.'" selected>Science, Technology, Engineering &amp; Mathematics</option>', false);

    $this->post(route('locale.update', 'ms'), ['return_to' => $path])
        ->assertRedirect($path);
    $this->withCookie(SetLocale::COOKIE, 'ms')->get($path)
        ->assertOk()
        ->assertSee('<option value="'.$category->id.'" selected>Sains, Teknologi, Kejuruteraan &amp; Matematik</option>', false);
});

test('all official categories switch languages while custom categories keep their names', function () {
    $official = Category::official()->get();
    $custom = Category::create(['name' => 'Robotik Kampus', 'lampiran_h_category_id' => $official->first()->id]);
    $englishNames = [
        'Culture', 'Entrepreneurship', 'Sports & Recreation', 'Public Speaking', 'Training & Leadership',
        'Intellectual Discourse', 'Science, Technology, Engineering & Mathematics', 'Ethics & Spirituality',
        'Volunteering (Community Welfare)', 'Volunteering (Environment)', 'Volunteering (Humanitarian Aid)',
        'Creative Media', 'Research & Innovation', 'Campus Sustainability', 'Patriotism', 'Unity',
    ];
    $url = route('coordinator.categories');
    $this->actingAs(User::factory()->coordinator()->create())->get($url)->assertOk()
        ->assertSeeTextInOrder($englishNames)
        ->assertSeeText($custom->name)
        ->assertDontSeeText('Kebudayaan');

    $this->withCookie(SetLocale::COOKIE, 'ms')->get($url)->assertOk()
        ->assertSeeTextInOrder($official->pluck('name')->all())
        ->assertSeeText($custom->name)
        ->assertDontSeeText('Entrepreneurship');
});

test('a language switch uses the home page for invalid return paths', function ($path) {
    $this->post(route('locale.update', 'ms'), ['return_to' => $path])
        ->assertRedirect('/');
})->with(['https://example.com', '//example.com', '/\example.com', "/\t/example.com"]);

test('an unsupported language cannot be set', function () {
    $this->post(route('locale.update', 'fr'))->assertNotFound()->assertCookieMissing(SetLocale::COOKIE);
    $this->withCookie(SetLocale::COOKIE, 'fr')->get('/')->assertSee('<html lang="en">', false);
});
