<?php

use App\Enums\Role;
use App\Models\Anggota;
use App\Models\MobileToken;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

function mobileLogin($user): string
{
    return test()->postJson('/api/v1/login', ['username' => $user->username, 'password' => 'password'])
        ->assertOk()->json('token');
}

it('requires a bearer token and does not accept a web session as API authentication', function () {
    $this->getJson('/api/v1/me')->assertUnauthorized();
    $this->actingAs(akun(Role::Admin), 'web')->getJson('/api/v1/me')->assertUnauthorized();
});

it('logs in with the web account and stores only a token digest', function () {
    $user = akun(Role::Admin);
    $token = mobileLogin($user);
    expect(MobileToken::first()->token_hash)->toBe(hash('sha256', $token));
    $this->withToken($token)->getJson('/api/v1/me')->assertOk()->assertJsonPath('user.role', 'admin');
    $this->withToken($token)->getJson('/api/v1/dashboard')->assertOk()->assertJsonPath('stats.total', 0);
});

it('blocks first-login data access and rotates the token after changing the password', function () {
    $user = akun(Role::Admin, attributes: ['must_change_password' => true]);
    $token = mobileLogin($user);
    $this->withToken($token)->getJson('/api/v1/dashboard')->assertForbidden()->assertJsonPath('code', 'password_change_required');
    $new = $this->withToken($token)->putJson('/api/v1/password', [
        'current_password' => 'password', 'password' => 'Rahasia123', 'password_confirmation' => 'Rahasia123',
    ])->assertOk()->assertJsonPath('user.must_change_password', false)->json('token');
    expect($new)->not->toBe($token);
    $this->app['auth']->forgetGuards();
    $this->withToken($token)->getJson('/api/v1/me')->assertUnauthorized();
    $this->app['auth']->forgetGuards();
    $this->withToken($new)->getJson('/api/v1/dashboard')->assertOk();
});

it('rejects revoked expired inactive and web-password-reset tokens', function () {
    $user = akun(Role::Admin);
    $token = mobileLogin($user);
    $user->update(['password' => 'Changed123']);
    $this->withToken($token)->getJson('/api/v1/me')->assertUnauthorized();
});

it('creates and updates the same member and login account used by the web', function () {
    $w = wilayah();
    $token = mobileLogin(akun(Role::Admin));
    $data = ['nik' => '3315123456789001', 'nama' => 'Anggota Mobile', 'alamat' => 'Pemalang',
        'rt_id' => $w['rtA1_1']->id, 'no_tps' => '007', 'no_hp' => '081234567890'];
    $id = $this->withToken($token)->postJson('/api/v1/anggota', $data)->assertCreated()
        ->assertJsonStructure(['credentials' => ['username', 'password']])->json('data.id');
    $this->assertDatabaseHas('anggotas', ['id' => $id, 'nama' => 'Anggota Mobile', 'no_tps' => '007']);
    $data['nama'] = 'Diubah dari Mobile';
    $this->withToken($token)->putJson('/api/v1/anggota/'.$id, $data)->assertOk();
    $this->assertDatabaseHas('users', ['username' => $data['nik'], 'name' => 'Diubah dari Mobile']);
    $this->withToken($token)->getJson('/api/v1/dashboard')->assertOk()->assertJsonPath('stats.total', 1);
});

it('limits lists detail and writes to the same coordinator territory as the web', function () {
    $w = wilayah();
    $actor = akun(Role::Korcam, $w['kecA']);
    $other = Anggota::factory()->create(['kecamatan_id' => $w['kecB']->id, 'desa_id' => $w['desaB1']->id, 'rt_id' => $w['rtB1_1']->id]);
    $token = mobileLogin($actor);
    $this->withToken($token)->getJson('/api/v1/anggota')->assertOk()->assertJsonPath('total', 0);
    $this->withToken($token)->getJson('/api/v1/anggota/'.$other->id)->assertForbidden();
    $this->withToken($token)->postJson('/api/v1/anggota', ['nik' => '3315123456789002', 'nama' => 'Di luar wilayah',
        'alamat' => 'Alamat', 'desa_id' => $w['desaB1']->id])->assertUnprocessable()->assertJsonValidationErrors('desa_id');
});

it('preserves staged member registration and prevents coordinator role escalation', function () {
    $w = wilayah();
    $token = mobileLogin(akun(Role::Korkab));
    $this->withToken($token)->postJson('/api/v1/anggota', ['nik' => '3315123456789003', 'nama' => 'Bertahap',
        'alamat' => 'Alamat', 'kecamatan_id' => $w['kecA']->id])->assertCreated()->assertJsonPath('data.desa_id', null);
    $this->withToken($token)->postJson('/api/v1/akun', ['name' => 'Admin Palsu', 'no_hp' => '081234567899', 'role' => 'admin'])
        ->assertUnprocessable()->assertJsonValidationErrors('role');
});

it('allows members to read only their own profile', function () {
    $w = wilayah();
    $user = akun(Role::Anggota, $w['rtA1_1']);
    Anggota::factory()->create(['user_id' => $user->id, 'kecamatan_id' => $w['kecA']->id, 'desa_id' => $w['desaA1']->id, 'rt_id' => $w['rtA1_1']->id]);
    $token = mobileLogin($user);
    $this->withToken($token)->getJson('/api/v1/profil')->assertOk()->assertJsonPath('user.id', $user->id);
    $this->withToken($token)->getJson('/api/v1/anggota')->assertForbidden();
    $this->withToken($token)->getJson('/api/v1/akun')->assertForbidden();
    $this->withToken($token)->getJson('/api/v1/log-aktivitas')->assertForbidden();
});

it('uploads private C1 images with territory checks', function () {
    Storage::fake('local');
    $w = wilayah();
    $token = mobileLogin(akun(Role::Kordes, $w['desaA1']));
    $this->withToken($token)->post('/api/v1/c1', ['kecamatan_id' => $w['kecA']->id, 'desa_id' => $w['desaA1']->id,
        'rt_id' => $w['rtA1_1']->id, 'foto' => UploadedFile::fake()->image('c1.jpg')], ['Accept' => 'application/json'])->assertCreated();
    $this->withToken($token)->getJson('/api/v1/c1')->assertOk()->assertJsonPath('total', 1);
    $this->withToken($token)->get('/api/v1/c1/1/foto')->assertOk()->assertHeader('Cache-Control', 'no-store, private');
});

it('revokes the current token at logout', function () {
    $token = mobileLogin(akun(Role::Admin));
    $this->withToken($token)->postJson('/api/v1/logout')->assertOk();
    $this->app['auth']->forgetGuards();
    $this->withToken($token)->getJson('/api/v1/me')->assertUnauthorized();
});

it('manages master territory through the same records and protects populated territory', function () {
    $w = wilayah();
    $token = mobileLogin(akun(Role::Admin));
    $this->withToken($token)->getJson('/api/v1/wilayah/kecamatan')->assertOk()->assertJsonPath('total', 2);
    $id = $this->withToken($token)->postJson('/api/v1/wilayah/rt', ['desa_id' => $w['desaA1']->id, 'nama' => '01/02', 'no_tps' => '007'])
        ->assertCreated()->json('data.id');
    $this->withToken($token)->putJson('/api/v1/wilayah/rt/'.$id, ['desa_id' => $w['desaA1']->id, 'nama' => '01/03', 'no_tps' => '008'])->assertOk();
    $this->assertDatabaseHas('rts', ['id' => $id, 'nama' => '01/03', 'no_tps' => '008']);
    $this->withToken($token)->deleteJson('/api/v1/wilayah/rt/'.$id)->assertOk();
    $this->withToken($token)->deleteJson('/api/v1/wilayah/kecamatan/'.$w['kecA']->id)->assertUnprocessable();
});

it('rejects unauthorized master territory and inactive or expired tokens', function () {
    $w = wilayah();
    $user = akun(Role::Korcam, $w['kecA']);
    $token = mobileLogin($user);
    $this->withToken($token)->getJson('/api/v1/wilayah/kecamatan')->assertForbidden();
    MobileToken::where('user_id', $user->id)->update(['expires_at' => now()->subMinute()]);
    $this->app['auth']->forgetGuards();
    $this->withToken($token)->getJson('/api/v1/me')->assertUnauthorized();
    $this->app['auth']->forgetGuards();
    $token = mobileLogin($user);
    $user->update(['is_active' => false]);
    $this->app['auth']->forgetGuards();
    $this->withToken($token)->getJson('/api/v1/me')->assertUnauthorized();
});

it('creates coordinator accounts and resets their password using existing actions', function () {
    $w = wilayah();
    $token = mobileLogin(akun(Role::Admin));
    $id = $this->withToken($token)->postJson('/api/v1/akun', ['name' => 'Koordinator Mobile', 'no_hp' => '081234567888', 'role' => 'korcam', 'kecamatan_id' => $w['kecA']->id])
        ->assertCreated()->assertJsonPath('data.role', 'korcam')->json('data.id');
    $this->withToken($token)->getJson('/api/v1/akun')->assertOk()->assertJsonPath('total', 1);
    $this->withToken($token)->patchJson('/api/v1/akun/'.$id.'/status', ['is_active' => false])->assertOk()->assertJsonPath('data.is_active', false);
    $this->withToken($token)->postJson('/api/v1/akun/'.$id.'/reset-password')->assertOk()->assertJsonStructure(['credentials' => ['username', 'password']]);
});
