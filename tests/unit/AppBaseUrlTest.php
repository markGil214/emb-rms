<?php

use CodeIgniter\Test\CIUnitTestCase;
use Config\App;

class AppBaseUrlTest extends CIUnitTestCase
{
    public function testBaseUrlFindsSubdirectoryWhenScriptNameIsRooted(): void
    {
        $this->assertSame(
            'http://192.168.2.228/emb-rms/',
            $this->detectBaseUrl([
                'HTTP_HOST' => '192.168.2.228',
                'SERVER_PORT' => '80',
                'SCRIPT_NAME' => '/index.php',
                'SCRIPT_FILENAME' => 'C:/xampp/htdocs/emb-rms/public/index.php',
                'DOCUMENT_ROOT' => 'C:/xampp/htdocs',
            ])
        );
    }

    public function testBaseUrlOmitsPublicDirectoryFromUrlPath(): void
    {
        $this->assertSame(
            'http://192.168.2.228/emb-rms/',
            $this->detectBaseUrl([
                'HTTP_HOST' => '192.168.2.228',
                'SERVER_PORT' => '80',
                'SCRIPT_NAME' => '/emb-rms/public/index.php',
            ])
        );
    }

    public function testNamedRouteUrlIncludesApplicationBasePath(): void
    {
        $this->assertSame(
            parse_url(base_url('shelfmap'), PHP_URL_PATH),
            parse_url(url_to('shelfmap'), PHP_URL_PATH)
        );
    }

    private function detectBaseUrl(array $serverVariables): string
    {
        $originalServer = $_SERVER;
        $_SERVER = $serverVariables;

        try {
            $config = (new ReflectionClass(App::class))->newInstanceWithoutConstructor();
            $method = new ReflectionMethod(App::class, 'detectBaseURL');

            return $method->invoke($config);
        } finally {
            $_SERVER = $originalServer;
        }
    }
}
