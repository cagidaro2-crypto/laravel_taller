<?php

namespace Tests\Feature;

use App\Mail\RecuperarPasswordMail;
use App\Models\Admin\Factura;
use App\Models\Admin\Rol;
use App\Models\Admin\Usuario;
use App\Models\Cliente\Cliente;
use Database\Seeders\ProductionSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class DeploymentSecurityTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
        DB::purge('sqlite');
        $this->artisan('migrate', ['--database' => 'sqlite', '--force' => true])->assertExitCode(0);
        $this->seed(ProductionSeeder::class);
        $this->withSession(['_token' => 'security-test'])->withHeader('X-CSRF-TOKEN', 'security-test');
    }

    private function usuario(string $role): Usuario
    {
        return Usuario::create([
            'id_rol' => Rol::where('nombre_rol', $role)->value('id_rol'),
            'nombre' => $role, 'correo' => strtolower($role).'@example.test',
            'password' => Hash::make('Inicial123!'), 'activo' => true,
        ]);
    }

    public function test_production_seed_can_repeat_without_creating_demo_accounts(): void
    {
        $this->seed(ProductionSeeder::class);
        $this->assertDatabaseCount('roles', 3);
        $this->assertDatabaseCount('estados_ot', 6);
        $this->assertDatabaseCount('estado_vehiculo', 4);
        $this->assertDatabaseCount('usuarios', 0);
    }

    public function test_public_diagnostics_and_get_logout_are_unavailable(): void
    {
        $this->get('/debug/login-test')->assertNotFound();
        $this->post('/debug/login-test')->assertNotFound();
        $this->get('/logout')->assertStatus(405);
    }

    public function test_deactivated_account_cannot_keep_using_an_existing_session(): void
    {
        $user = $this->usuario('Administrador');
        $this->actingAs($user);
        $user->update(['activo' => false]);
        $this->get('/admin/dashboard')->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_recovery_sends_private_single_use_link_and_hides_unknown_addresses(): void
    {
        Mail::fake();
        $user = $this->usuario('Cliente');
        $this->post('/recuperar-contrasena', ['correo' => $user->correo])->assertSessionHas('success');
        $message = session('success');
        $link = null;
        Mail::assertSent(RecuperarPasswordMail::class, function ($mail) use (&$link, $user) {
            $link = $mail->resetLink;
            return $mail->hasTo($user->correo);
        });
        $this->assertStringNotContainsString('/reset-contrasena/', $message);
        $this->get($link)->assertOk();
        $token = rawurldecode(basename(parse_url($link, PHP_URL_PATH)));
        $payload = ['id' => $user->id_usuario, 'token' => $token, 'password' => 'Recuperada123!', 'password_confirmation' => 'Recuperada123!'];
        $this->post('/reset-contrasena', $payload)->assertRedirect(route('login'));
        $this->assertTrue(Hash::check('Recuperada123!', $user->fresh()->password));
        $this->post('/reset-contrasena', $payload)->assertSessionHas('error');
        $this->post('/recuperar-contrasena', ['correo' => 'desconocido@example.test'])->assertSessionHas('success', $message);
        Mail::assertSentCount(1);
    }

    public function test_admin_abonos_cannot_exceed_balance_or_modify_cancelled_invoices(): void
    {
        $user = $this->usuario('Cliente');
        $client = Cliente::create(['id_usuario' => $user->id_usuario, 'documento' => 'TEST']);
        $invoice = Factura::create(['id_cliente' => $client->id_cliente, 'numero_factura' => 'SEC-1', 'fecha' => now()->toDateString(), 'subtotal' => 100, 'impuesto' => 19, 'total' => 119, 'estado' => 'Pendiente']);
        $this->actingAs($this->usuario('Administrador'));
        $payload = ['monto' => 120, 'metodo_pago' => 'Efectivo', 'fecha_pago' => now()->toDateString()];
        $url = '/admin/facturas/'.$invoice->id_factura.'/pago';
        $this->post($url, $payload)->assertSessionHasErrors('monto');
        $this->assertDatabaseCount('pagos', 0);
        $payload['monto'] = 19;
        $this->post($url, $payload)->assertSessionHas('success');
        $payload['monto'] = 100;
        $this->post($url, $payload)->assertSessionHas('success');
        $this->assertSame('Pagada', $invoice->fresh()->estado);
        $this->post($url, $payload)->assertSessionHasErrors('monto');
        $this->assertEquals(119, $invoice->pagos()->sum('monto'));
        $invoice->update(['estado' => 'Anulada']);
        $this->post($url, $payload)->assertSessionHasErrors('monto');
    }
}
