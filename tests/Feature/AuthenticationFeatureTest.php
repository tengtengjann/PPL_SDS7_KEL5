<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthenticationFeatureTest extends TestCase
{
    use RefreshDatabase;

    private User $student;
    private User $sreAdmin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->student = User::create([
            'name' => 'Mahasiswa Uji',
            'nim' => '1202210099',
            'email' => 'mahasiswa.uji@student.ac.id',
            'password' => Hash::make('Password123!'),
            'role' => 'mahasiswa',
            'xp' => 50,
        ]);

        $this->sreAdmin = User::create([
            'name' => 'Admin SRE Uji',
            'email' => 'admin.uji@sre.org',
            'password' => Hash::make('AdminPass123!'),
            'role' => 'sre',
            'xp' => 450,
        ]);
    }

    public function test_demo_mode_bar_and_routes_are_removed(): void
    {
        $response = $this->get(route('home'));
        $response->assertStatus(200);
        $response->assertDontSee('Mode demo');
        $response->assertDontSee('/demo-switch/');
        $response->assertSee('Masuk');
        $response->assertSee('Daftar');
        $response->assertSee(route('login'));
        $response->assertSee(route('register'));

        // Route demo-switch tidak lagi tersedia
        $this->get('/demo-switch/mahasiswa')->assertStatus(404);
        $this->get('/demo-switch/sre')->assertStatus(404);
        $this->get('/demo-switch/guest')->assertStatus(404);
    }

    public function test_guest_sees_public_navbar_and_clean_login_page(): void
    {
        $home = $this->get(route('home'));
        $home->assertStatus(200);
        $home->assertSee('Beranda');
        $home->assertSee('Materi');
        $home->assertSee('Kuis');
        $home->assertSee('Tantangan');
        $home->assertSee('Misi');
        $home->assertSee('Game');
        $home->assertSee('Peringkat');
        $home->assertSee(route('login'));
        $home->assertSee(route('register'));
        $home->assertDontSee('Logout');

        $login = $this->get(route('login'));
        $login->assertStatus(200);
        $login->assertSee('Masuk');
        $login->assertSee(route('register'));
        $login->assertDontSee('Akses Cepat Pengujian');
        $login->assertDontSee('demo-switch');
        $login->assertDontSee('faris@student.ac.id');
        $login->assertDontSee('password123');
    }

    public function test_guest_can_register_as_mahasiswa_only_and_cannot_spoof_role(): void
    {
        $registerPage = $this->get(route('register'));
        $registerPage->assertStatus(200);
        $registerPage->assertSee('Nama Lengkap');
        $registerPage->assertSee('NIM');
        $registerPage->assertSee('Alamat Email');
        $registerPage->assertSee('Kata Sandi');
        $registerPage->assertSee('Konfirmasi Kata Sandi');
        $registerPage->assertDontSee('name="role"', false);

        // Coba kirim role=sre & xp=9999 — backend wajib mengabaikan
        $response = $this->post(route('register.post'), [
            'name' => 'Siti Rahma',
            'nim' => '1202210123',
            'email' => 'siti.rahma@student.ac.id',
            'password' => 'Rahasia123',
            'password_confirmation' => 'Rahasia123',
            'role' => 'sre',
            'xp' => 9999,
        ]);

        $response->assertRedirect(route('home'));
        $this->assertAuthenticated();

        $user = User::where('email', 'siti.rahma@student.ac.id')->first();
        $this->assertNotNull($user);
        $this->assertSame('Siti Rahma', $user->name);
        $this->assertSame('1202210123', $user->nim);
        $this->assertSame('mahasiswa', $user->role);
        $this->assertSame(0, $user->xp);
        $this->assertTrue(Hash::check('Rahasia123', $user->password));
        $this->assertNotSame('Rahasia123', $user->password);
    }

    public function test_register_validation_rejects_duplicate_email_and_short_or_mismatched_password(): void
    {
        $response = $this->post(route('register.post'), [
            'name' => 'Duplikat',
            'nim' => $this->student->nim,
            'email' => $this->student->email,
            'password' => '1234',
            'password_confirmation' => '5678',
        ]);

        $response->assertSessionHasErrors(['email', 'nim', 'password']);
        $this->assertGuest();
    }

    public function test_login_fails_with_invalid_credentials(): void
    {
        $response = $this->from(route('login'))->post(route('login.post'), [
            'email' => $this->student->email,
            'password' => 'salah-banget',
        ]);

        $response->assertRedirect(route('login'));
        $response->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_student_can_login_sees_authenticated_navbar_and_redirects_to_home(): void
    {
        $response = $this->post(route('login.post'), [
            'email' => $this->student->email,
            'password' => 'Password123!',
        ]);

        $response->assertRedirect(route('home'));
        $this->assertAuthenticatedAs($this->student);

        $home = $this->get(route('home'));
        $home->assertStatus(200);
        $home->assertSee($this->student->name);
        $home->assertSee('Profil');
        $home->assertSee('Logout');
        $home->assertDontSee('Panel SRE');
        $home->assertDontSee('Mode demo');

        // Halaman profil menampilkan NIM bila tersedia
        $profile = $this->get(route('profile.index'));
        $profile->assertStatus(200);
        $profile->assertSee($this->student->nim);
    }

    public function test_sre_admin_can_login_and_redirects_to_admin_dashboard(): void
    {
        $response = $this->post(route('login.post'), [
            'email' => $this->sreAdmin->email,
            'password' => 'AdminPass123!',
        ]);

        $response->assertRedirect(route('admin.materials.index'));
        $this->assertAuthenticatedAs($this->sreAdmin);

        $dashboard = $this->get(route('admin.materials.index'));
        $dashboard->assertStatus(200);
        $dashboard->assertSee($this->sreAdmin->name);
        $dashboard->assertSee('Panel SRE');
        $dashboard->assertSee('Logout');
    }

    public function test_student_cannot_access_sre_admin_dashboard(): void
    {
        $this->actingAs($this->student)->get(route('admin.materials.index'))->assertStatus(403);
        $this->actingAs($this->student)->get(route('admin.badges.index'))->assertStatus(403);
        $this->actingAs($this->student)->get(route('admin.scenarios.index'))->assertStatus(403);
    }

    public function test_student_with_admin_intended_url_redirects_to_home_after_login(): void
    {
        // Guest mencoba mengakses /admin/materials lalu di-redirect ke /login
        $this->get(route('admin.materials.index'))->assertRedirect(route('login'));

        // Login sebagai mahasiswa -> tidak boleh diarahkan ke /admin/materials
        $this->post(route('login.post'), [
            'email' => $this->student->email,
            'password' => 'Password123!',
        ])->assertRedirect(route('home'));
    }

    public function test_logout_ends_session_and_protects_private_pages(): void
    {
        $this->actingAs($this->student);

        $this->post(route('logout'))
            ->assertRedirect(route('home'));

        $this->assertGuest();

        // Setelah logout, halaman khusus pengguna wajib login kembali
        $this->get(route('profile.index'))->assertRedirect(route('login'));
        $this->get(route('learning-progress.index'))->assertRedirect(route('login'));
        $this->get(route('quiz-history.index'))->assertRedirect(route('login'));
        $this->get(route('scenarios.index'))->assertRedirect(route('login'));
        $this->get(route('admin.materials.index'))->assertRedirect(route('login'));
    }
}
