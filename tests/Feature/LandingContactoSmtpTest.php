<?php

namespace Tests\Feature;

use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class LandingContactoSmtpTest extends TestCase
{
    private string $docRoot;

    private string $configPath;

    private string $logPath;

    private string $errorLogPath;

    /** @var resource|null */
    private $server = null;

    private int $port = 0;

    protected function setUp(): void
    {
        parent::setUp();

        $this->docRoot = base_path('docs/CFO_Patagonia_v2_preview');
        $this->configPath = sys_get_temp_dir().DIRECTORY_SEPARATOR.'cfo-smtp-test-'.bin2hex(random_bytes(4)).'.php';
        $this->logPath = sys_get_temp_dir().DIRECTORY_SEPARATOR.'cfo-smtp-test-'.bin2hex(random_bytes(4)).'.log';
        $this->errorLogPath = sys_get_temp_dir().DIRECTORY_SEPARATOR.'cfo-smtp-error-'.bin2hex(random_bytes(4)).'.log';
        $this->port = $this->freePort();
        $this->startServer();
    }

    protected function tearDown(): void
    {
        $this->stopServer();
        if (is_file($this->configPath)) {
            unlink($this->configPath);
        }
        if (is_file($this->logPath)) {
            unlink($this->logPath);
        }
        if (is_file($this->errorLogPath)) {
            unlink($this->errorLogPath);
        }

        parent::tearDown();
    }

    #[Test]
    public function get_is_rejected(): void
    {
        $response = $this->request('GET', '/contacto.php');

        $this->assertSame(405, $response['status']);
        $this->assertFalse($response['json']['ok']);
    }

    #[Test]
    public function invalid_payload_keeps_field_validations(): void
    {
        $response = $this->request('POST', '/contacto.php', [
            'nombre' => 'A',
            'empresa' => 'B',
            'email' => 'malo',
            'servicio' => 'CFO Externo',
            'mensaje' => 'corto',
            'consentimiento' => 'acepto',
        ]);

        $this->assertSame(400, $response['status']);
        $this->assertFalse($response['json']['ok']);
        $this->assertArrayHasKey('email', $response['json']['fields']);
        $this->assertArrayHasKey('nombre', $response['json']['fields']);
    }

    #[Test]
    public function honeypot_returns_ok_without_smtp(): void
    {
        $this->writeConfig([
            'host' => '127.0.0.1',
            'port' => 1,
            'encryption' => 'tls',
            'username' => 'usuario',
            'password' => 'secreto',
            'from_email' => 'no-reply@cfopatagonia.com.ar',
            'from_name' => 'CFO Patagonia Web',
            'to_email' => 'alfredo@cfopatagonia.com.ar',
        ]);

        $response = $this->request('POST', '/contacto.php', $this->validPayload([
            'sitio_web' => 'https://spam.test',
        ]));

        $this->assertSame(200, $response['status']);
        $this->assertTrue($response['json']['ok']);
        $log = is_file($this->errorLogPath) ? (string) file_get_contents($this->errorLogPath) : '';
        $this->assertStringNotContainsString('envio SMTP fallido', $log);
    }

    #[Test]
    public function smtp_failure_does_not_return_ok_and_log_omits_inquiry_data(): void
    {
        $this->writeConfig([
            'host' => '127.0.0.1',
            'port' => 1,
            'encryption' => 'tls',
            'username' => 'usuario',
            'password' => 'secreto',
            'from_email' => 'no-reply@cfopatagonia.com.ar',
            'from_name' => 'CFO Patagonia Web',
            'to_email' => 'alfredo@cfopatagonia.com.ar',
        ]);

        $payload = $this->validPayload();
        $response = $this->request('POST', '/contacto.php', $payload);

        $this->assertSame(500, $response['status']);
        $this->assertFalse($response['json']['ok']);
        $this->assertArrayNotHasKey('message', $response['json']);

        $log = is_file($this->errorLogPath) ? (string) file_get_contents($this->errorLogPath) : '';
        $this->assertNotSame('', $log);
        $this->assertStringContainsString('envio SMTP fallido', $log);
        $this->assertStringNotContainsString($payload['nombre'], $log);
        $this->assertStringNotContainsString($payload['email'], $log);
        $this->assertStringNotContainsString($payload['mensaje'], $log);
        $this->assertStringNotContainsString('secreto', $log);
    }

    #[Test]
    public function config_inside_web_folder_is_rejected(): void
    {
        $inside = $this->docRoot.DIRECTORY_SEPARATOR.'smtp-inside-test.php';
        file_put_contents($inside, "<?php\nreturn ['host' => '127.0.0.1'];\n");

        try {
            $this->stopServer();
            $this->configPath = $inside;
            $this->startServer();

            $response = $this->request('POST', '/contacto.php', $this->validPayload());

            $this->assertSame(500, $response['status']);
            $this->assertFalse($response['json']['ok']);
        } finally {
            if (is_file($inside)) {
                unlink($inside);
            }
        }
    }

    #[Test]
    public function example_config_has_no_real_credentials(): void
    {
        $example = base_path('docs/CFO_Patagonia_smtp.example.php');
        $this->assertFileExists($example);

        $cfg = include $example;
        $this->assertIsArray($cfg);
        $this->assertSame('', $cfg['host']);
        $this->assertSame('', $cfg['username']);
        $this->assertSame('', $cfg['password']);
        $this->assertSame('', $cfg['from_email']);
        $this->assertContains($cfg['encryption'], ['tls', 'ssl']);
    }

    /**
     * @param  array<string, string>  $overrides
     * @return array<string, string>
     */
    private function validPayload(array $overrides = []): array
    {
        return array_merge([
            'nombre' => 'Ana Perez',
            'empresa' => 'Empresa Demo',
            'email' => 'ana.perez@empresa.test',
            'telefono' => '+54 9 299 000-0000',
            'servicio' => 'CFO Externo',
            'mensaje' => 'Necesitamos ordenar la caja y el tablero.',
            'consentimiento' => 'acepto',
        ], $overrides);
    }

    /**
     * @param  array<string, mixed>  $cfg
     */
    private function writeConfig(array $cfg): void
    {
        $export = var_export($cfg, true);
        file_put_contents($this->configPath, "<?php\nreturn {$export};\n");
    }

    private function startServer(): void
    {
        $php = PHP_BINARY;
        $cmd = [
            $php,
            '-S',
            '127.0.0.1:'.$this->port,
            '-t',
            $this->docRoot,
        ];
        $descriptor = [
            0 => ['pipe', 'r'],
            1 => ['file', $this->logPath, 'a'],
            2 => ['file', $this->logPath, 'a'],
        ];
        putenv('CFO_SMTP_CONFIG='.$this->configPath);
        putenv('CFO_CONTACTO_ERROR_LOG='.$this->errorLogPath);

        $this->server = proc_open($cmd, $descriptor, $pipes, $this->docRoot);
        $this->assertIsResource($this->server);

        $deadline = microtime(true) + 5;
        do {
            $fp = @fsockopen('127.0.0.1', $this->port, $errno, $errstr, 0.2);
            if (is_resource($fp)) {
                fclose($fp);

                return;
            }
            usleep(50000);
        } while (microtime(true) < $deadline);

        $this->fail('No se pudo levantar el servidor local del formulario.');
    }

    private function stopServer(): void
    {
        if (is_resource($this->server)) {
            proc_terminate($this->server);
            proc_close($this->server);
            $this->server = null;
        }
    }

    private function freePort(): int
    {
        $socket = stream_socket_server('tcp://127.0.0.1:0', $errno, $errstr);
        $this->assertNotFalse($socket);
        $name = stream_socket_get_name($socket, false);
        fclose($socket);
        $this->assertNotFalse($name);

        return (int) substr(strrchr($name, ':'), 1);
    }

    /**
     * @param  array<string, string>  $payload
     * @return array{status:int, json:array<string, mixed>}
     */
    private function request(string $method, string $path, array $payload = []): array
    {
        $headers = "Accept: application/json\r\n";
        $content = '';
        if ($method === 'POST') {
            $content = http_build_query($payload);
            $headers .= "Content-Type: application/x-www-form-urlencoded\r\n";
            $headers .= 'Content-Length: '.strlen($content)."\r\n";
        }

        $context = stream_context_create([
            'http' => [
                'method' => $method,
                'header' => $headers,
                'content' => $content,
                'ignore_errors' => true,
                'timeout' => 10,
            ],
        ]);

        $body = file_get_contents('http://127.0.0.1:'.$this->port.$path, false, $context);
        $this->assertNotFalse($body);

        $status = 0;
        if (isset($http_response_header[0]) && preg_match('/\s(\d{3})\s/', $http_response_header[0], $m) === 1) {
            $status = (int) $m[1];
        }

        $json = json_decode($body, true);
        $this->assertIsArray($json);

        return ['status' => $status, 'json' => $json];
    }
}
