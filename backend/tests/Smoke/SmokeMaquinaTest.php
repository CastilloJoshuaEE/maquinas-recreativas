<?php
// tests/Smoke/SmokeMaquinaTest.php

require_once __DIR__ . '/SmokeTestCase.php';

class SmokeMaquinaTest extends SmokeTestCase
{
    private ?string $comercioId = null;
    private string $comercioError = '';
    private ?string $ensambladorId = null;
    private ?string $comprobadorId = null;

protected function setUp(): void
    {
        parent::setUp();

        // 1. Login como técnico ensamblador (usa el nuevo método)
        if (!$this->loginAsTecnicoEnsamblador()) {
            $this->markTestSkipped('No se pudo loguear como técnico ensamblador');
            return;
        }
        
        // Guardar el ID del ensamblador para usarlo después
        $this->ensambladorId = $this->testUserId;

        // 3. Crear un técnico comprobador para asignarlo a la máquina
        // Primero cerramos sesión del ensamblador
        $this->makeRequest('POST', '/usuario/logout', []);
        $this->clearCookies();
        
        // Crear técnico comprobador usando el método correcto
        $comprobadorData = $this->createTecnicoUserData('Comprobador');
        
        // Login como admin para crear usuario
        $this->loginAsAdmin();

        // Crear comercio (requiere rol Logistica o Administrador)
        $response = $this->makeRequest('POST', '/comercio/register', [
            'nombre'    => 'Comercio Smoke ' . uniqid(),
            'tipo'      => 'Minorista',
            'direccion' => 'Calle Smoke 123',
            'telefono'  => '0999' . rand(100000, 999999),
        ]);

        if ($this->isSuccessResponse($response)) {
            $this->comercioId = $response['idComercio'] ?? null;
        } else {
            $this->comercioError = json_encode($response);
        }
        
        $registerResp = $this->makeRequest('POST', '/administrador/usuarios', $comprobadorData);
        
        if ($this->isSuccessResponse($registerResp)) {
            $this->comprobadorId = $registerResp['id'];
            
            // Cerrar sesión de admin
            $this->makeRequest('POST', '/usuario/logout', []);
            $this->clearCookies();
        }
        
        // Volvemos a loguear como ensamblador para continuar
        $this->loginAsTecnicoEnsamblador();
    }


    /** @test */
    public function sePuedeGenerarUnaPlaca()
    {
        $response = $this->makeRequest('POST', '/maquina/generar-placa', []);

        $this->assertEquals(200, $this->getLastHttpCode());
        $this->assertTrue($this->isSuccessResponse($response));
        $this->assertArrayHasKey('placa', $response);
        $this->assertArrayHasKey('idComponente', $response);
    }

    /**
     * @test
     */
    public function sePuedeRegistrarUnaMaquina()
    {
        $this->assertNotNull($this->comercioId, 'Comercio no creado: ' . $this->comercioError);
        $this->assertNotNull($this->ensambladorId, 'Ensamblador no creado en setUp');
        $this->assertNotNull($this->comprobadorId, 'Comprobador no creado en setUp');

        // Generar placa
        $placaResp = $this->makeRequest('POST', '/maquina/generar-placa', []);
        if (!$this->isSuccessResponse($placaResp)) {
            $this->markTestSkipped(
                'No se pudo generar la placa: ' . json_encode($placaResp)
            );
            return;
        }
        $placaId = $placaResp['idComponente'];
        $this->assertNotNull($placaId, 'No se recibió ID de placa');

        // Generar carcasa
        $carcasaResp = $this->makeRequest('POST', '/maquina/generar-placa', []);
        if (!$this->isSuccessResponse($carcasaResp)) {
            $this->markTestSkipped(
                'No se pudo generar la carcasa: ' . json_encode($carcasaResp)
            );
            return;
        }
        $carcasaId = $carcasaResp['idComponente'];
        $this->assertNotNull($carcasaId, 'No se recibió ID de carcasa');

        // Registrar la máquina - INCLUYENDO idEnsamblador e idComprobador
        // El registro lo hace Logistica o Administrador, no el técnico
        $this->loginAsAdmin();
        $response = $this->makeRequest('POST', '/maquina/register', [
            'nombre'         => 'Maquina Smoke ' . time(),
            'tipo'           => 'Arcade',
            'idComercio'     => $this->comercioId,
            'idPlaca'        => $placaId,
            'idCarcasa'      => $carcasaId,
            'idEnsamblador'  => $this->ensambladorId,
            'idComprobador'  => $this->comprobadorId
        ]);

        // Verificar código HTTP y contenido
        $httpCode = $this->getLastHttpCode();
        if ($httpCode !== 201) {
            $errorMsg = isset($response['message']) ? $response['message'] : 
                       (isset($response['error']) ? $response['error'] : json_encode($response));
            $this->fail("Se esperaba código 201 pero se obtuvo {$httpCode}. Error: {$errorMsg}");
        }
        
        $this->assertTrue($this->isSuccessResponse($response), "La respuesta no indica success: true");
        $this->assertArrayHasKey('idMaquina', $response);
    }

    /** @test */
    public function sePuedenObtenerMaquinasPorEstado()
    {
        $response = $this->makeRequest('GET', '/maquina/estado/Ensamblandose');

        $this->assertEquals(200, $this->getLastHttpCode());
        $this->assertTrue($this->isSuccessResponse($response));
        $this->assertArrayHasKey('maquinas', $response);
        $this->assertIsArray($response['maquinas']);
    }

    /**
     * @test
     */
    public function sePuedenObtenerMaquinasPorEtapa()
    {
        $response = $this->makeRequest('GET', '/maquina/etapa/Montaje');

        $this->assertEquals(200, $this->getLastHttpCode(),
            'El endpoint /maquina/etapa/:etapa debe responder HTTP 200');

        $this->assertIsArray($response,
            'La respuesta debe ser un array JSON');
    }

    /** @test */
    public function sePuedenObtenerComponentes()
    {
        $response = $this->makeRequest('GET', '/componentes');

        $this->assertEquals(200, $this->getLastHttpCode());
        $this->assertTrue($this->isSuccessResponse($response));
        $this->assertArrayHasKey('componentes', $response);
        $this->assertArrayHasKey('total', $response);
    }

    /** @test */
    public function sePuedenObtenerComponentesDisponibles()
    {
        $response = $this->makeRequest('GET', '/componentes/disponibles');

        $this->assertEquals(200, $this->getLastHttpCode());
        $this->assertTrue($this->isSuccessResponse($response));
        $this->assertArrayHasKey('componentes', $response);
    }
}