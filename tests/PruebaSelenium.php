<?php

namespace Pruebas;

use Facebook\WebDriver\Chrome\ChromeOptions;
use Facebook\WebDriver\Exception\StaleElementReferenceException;
use Facebook\WebDriver\Remote\DesiredCapabilities;
use Facebook\WebDriver\Remote\RemoteWebDriver;
use Facebook\WebDriver\WebDriverBy;
use Facebook\WebDriver\WebDriverExpectedCondition;
use Facebook\WebDriver\WebDriverWait;
use PHPUnit\Framework\TestCase;

abstract class PruebaSelenium extends TestCase
{
    protected RemoteWebDriver $driver;
    protected string $baseUrl;
    protected string $adminCorreo;
    protected string $adminPassword;

    public static function setUpBeforeClass(): void
    {
        foreach (['ADMIN_CORREO', 'ADMIN_PASSWORD'] as $variable) {
            if (getenv($variable) === false || getenv($variable) === '') {
                throw new \RuntimeException("Falta la variable obligatoria {$variable}. Defínala en el entorno antes de ejecutar las pruebas.");
            }
        }
    }

    protected function setUp(): void
    {
        parent::setUp();
        $this->baseUrl = rtrim(getenv('BASE_URL') ?: 'http://127.0.0.1:8091', '/');
        $this->adminCorreo = (string) getenv('ADMIN_CORREO');
        $this->adminPassword = (string) getenv('ADMIN_PASSWORD');

        $options = new ChromeOptions();
        $options->addArguments(['--headless=new', '--no-sandbox', '--disable-gpu', '--window-size=1366,768']);
        $capabilities = DesiredCapabilities::chrome();
        $capabilities->setCapability(ChromeOptions::CAPABILITY, $options);
        $driverUrl = getenv('CHROMEDRIVER_URL') ?: 'http://127.0.0.1:9515';
        $this->driver = RemoteWebDriver::create($driverUrl, $capabilities, 10000, 120000);
    }

    protected function tearDown(): void
    {
        try {
            if (isset($this->driver) && ($this->status()->isFailure() || $this->status()->isError())) {
                $directory = dirname(__DIR__) . '/reports/screenshots';
                if (!is_dir($directory)) {
                    mkdir($directory, 0777, true);
                }
                $name = preg_replace('/[^A-Za-z0-9_.-]/', '_', $this->name());
                $this->driver->takeScreenshot($directory . '/' . $name . '.png');
            }
        } finally {
            if (isset($this->driver)) {
                $this->driver->quit();
            }
            parent::tearDown();
        }
    }

    protected function esperar(int $segundos = 10): WebDriverWait
    {
        return new WebDriverWait($this->driver, $segundos);
    }

    protected function esperarUrlContiene(string $ruta): void
    {
        $this->esperar()->until(WebDriverExpectedCondition::urlContains($ruta));
    }

    protected function llenar(string $nombre, string $valor): void
    {
        $campo = $this->esperar()->until(
            WebDriverExpectedCondition::presenceOfElementLocated(WebDriverBy::name($nombre))
        );
        $campo->clear();
        $campo->sendKeys($valor);
    }

    protected function clic(string $selectorCss): void
    {
        $this->esperar()->until(
            WebDriverExpectedCondition::elementToBeClickable(WebDriverBy::cssSelector($selectorCss))
        )->click();
    }

    protected function textoVisible(string $texto): bool
    {
        try {
            return str_contains($this->driver->findElement(WebDriverBy::tagName('body'))->getText(), $texto);
        } catch (StaleElementReferenceException) {
            return false;
        }
    }

    protected function esperarTexto(string $texto): void
    {
        $this->esperar()->until(fn () => $this->textoVisible($texto));
    }

    protected function enviarFormulario(string $action): void
    {
        $this->driver->findElement(WebDriverBy::cssSelector("form[action$='{$action}'] button[type='submit']"))->click();
    }

    protected function login(string $correo, string $password): void
    {
        $this->driver->get($this->baseUrl . '/login');
        $this->llenar('correo', $correo);
        $this->llenar('password', $password);
        $this->clic("form[action$='/login'] button[type='submit']");
    }

    protected function registrarCliente(string $correo, string $password = 'Prueba1234'): void
    {
        $this->driver->get($this->baseUrl . '/registro');
        $this->llenar('nombre_completo', 'Cliente de prueba');
        $this->llenar('correo', $correo);
        $this->llenar('password', $password);
        $this->llenar('password_confirmation', $password);
        $this->clic("form[action$='/registro'] button[type='submit']");
    }

    protected function correoUnico(string $tipo): string
    {
        return $tipo . '-' . bin2hex(random_bytes(8)) . '@pruebas.invalid';
    }

    protected function desactivarRequired(string $action): void
    {
        $this->driver->executeScript(
            "document.querySelectorAll(\"form[action$='{$action}'] [required]\").forEach(e => e.removeAttribute('required'));"
        );
    }
}
