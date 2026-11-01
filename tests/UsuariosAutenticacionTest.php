<?php

namespace Pruebas;

use Facebook\WebDriver\WebDriverBy;
use Facebook\WebDriver\WebDriverSelect;

final class UsuariosAutenticacionTest extends PruebaSelenium
{
    public function testAdministradorIniciaSesionYElPanelLoLlevaAlListado(): void
    {
        $this->login($this->adminCorreo, $this->adminPassword);
        $this->esperarUrlContiene('/admin/usuarios');
        $filaAdmin = $this->driver->findElement(WebDriverBy::xpath("//tr[.//span[@class='person-email' and text()='" . $this->adminCorreo . "']]"));
        $this->assertNotSame('', $filaAdmin->findElement(WebDriverBy::cssSelector('.person-name'))->getText());
        $this->assertSame('administrador', strtolower($filaAdmin->findElement(WebDriverBy::cssSelector('.badge'))->getText()));
        $this->assertStringContainsString('Administración de equipo', $this->driver->getTitle());
    }

    public function testLoginConPasswordIncorrectoMuestraCredencialesIncorrectas(): void
    {
        $correo = $this->correoUnico('password-incorrecto');
        $this->registrarCliente($correo);
        $this->esperarUrlContiene('/mi-cuenta');
        $this->clic("form[action$='/logout'] button[type='submit']");
        $this->esperarUrlContiene('/login');
        $this->login($correo, 'Incorrecta-' . bin2hex(random_bytes(4)));
        $this->esperarTexto('Credenciales incorrectas');
        $this->assertTrue($this->textoVisible('Credenciales incorrectas'));
    }

    public function testLoginVacioMuestraErroresPorCampo(): void
    {
        $this->driver->get($this->baseUrl . '/login');
        $this->desactivarRequired('/login');
        $this->clic("form[action$='/login'] button[type='submit']");
        $this->esperarTexto('El correo es obligatorio.');
        $this->assertTrue($this->textoVisible('El correo es obligatorio.'));
        $this->assertTrue($this->textoVisible('La contraseña es obligatoria.'));
    }

    public function testRegistroValidoAutenticaCliente(): void
    {
        $correo = $this->correoUnico('cliente');
        $this->registrarCliente($correo);
        $this->esperarUrlContiene('/mi-cuenta');
        $this->assertTrue($this->textoVisible($correo));
        $this->assertTrue($this->textoVisible('Tu cuenta'));
        $this->assertSame('Cliente', $this->driver->findElement(WebDriverBy::cssSelector('.account small'))->getText());
    }

    public function testRegistroConCorreoExistenteMuestraError(): void
    {
        $this->driver->get($this->baseUrl . '/registro');
        $this->llenar('nombre_completo', 'Prueba duplicado');
        $this->llenar('correo', $this->adminCorreo);
        $this->llenar('password', 'Prueba1234');
        $this->llenar('password_confirmation', 'Prueba1234');
        $this->clic("form[action$='/registro'] button[type='submit']");
        $this->esperarTexto('El correo ya está registrado.');
        $this->assertTrue($this->textoVisible('El correo ya está registrado.'));
    }

    public function testRegistroConPasswordDebilYMalaConfirmacionMuestraErrores(): void
    {
        $this->driver->get($this->baseUrl . '/registro');
        $this->llenar('nombre_completo', 'Prueba validación');
        $this->llenar('correo', $this->correoUnico('debil'));
        $this->llenar('password', 'debil');
        $this->llenar('password_confirmation', 'distinta');
        $this->clic("form[action$='/registro'] button[type='submit']");
        $this->esperarTexto('La contraseña debe tener al menos 8 caracteres.');
        $this->assertTrue($this->textoVisible('La contraseña debe tener al menos 8 caracteres.'));
        $this->assertTrue($this->textoVisible('Las contraseñas no coinciden.'));
    }

    public function testRegistroVacioMuestraErroresObligatorios(): void
    {
        $this->driver->get($this->baseUrl . '/registro');
        $this->desactivarRequired('/registro');
        $this->clic("form[action$='/registro'] button[type='submit']");
        $this->esperarTexto('El nombre completo es obligatorio.');
        $this->assertTrue($this->textoVisible('El nombre completo es obligatorio.'));
        $this->assertTrue($this->textoVisible('El correo es obligatorio.'));
        $this->assertTrue($this->textoVisible('La contraseña es obligatoria.'));
        $this->assertTrue($this->textoVisible('La confirmación de la contraseña es obligatoria.'));
    }

    public function testInvitadoEsEnviadoALoginDesdePanelYAdministracion(): void
    {
        foreach (['/panel', '/admin/usuarios'] as $ruta) {
            $this->driver->get($this->baseUrl . $ruta);
            $this->esperarUrlContiene('/login');
            $this->assertStringContainsString('/login', $this->driver->getCurrentURL());
        }
    }

    public function testAdministradorNavegaDelListadoAlFormularioDeNuevoUsuario(): void
    {
        $this->login($this->adminCorreo, $this->adminPassword);
        $this->esperarUrlContiene('/admin/usuarios');
        $this->assertTrue($this->textoVisible('Personas y accesos'));
        $this->clic("a[href$='/admin/usuarios/create']");
        $this->esperarUrlContiene('/admin/usuarios/create');
        $this->assertTrue($this->textoVisible('Crear cuenta'));
    }

    public function testAdministradorCreaUsuarioInterno(): void
    {
        $correo = $this->correoUnico('mesero');
        $this->login($this->adminCorreo, $this->adminPassword);
        $this->esperarUrlContiene('/admin/usuarios');
        $this->driver->get($this->baseUrl . '/admin/usuarios/create');
        $this->llenar('nombre_completo', 'Mesero automatizado');
        $this->llenar('correo', $correo);
        $this->llenar('password', 'Interno1234');
        (new WebDriverSelect($this->driver->findElement(WebDriverBy::name('rol'))))->selectByValue('mesero');
        $this->clic("form[action$='/admin/usuarios'] button[type='submit']");
        $this->esperarUrlContiene('/admin/usuarios');
        $this->assertTrue($this->textoVisible('Usuario creado correctamente.'));
        $this->assertTrue($this->textoVisible($correo));
        $this->assertTrue($this->textoVisible('mesero'));
    }

    public function testClienteNoPuedeEntrarAAdministracion(): void
    {
        $this->registrarCliente($this->correoUnico('sin-acceso'));
        $this->esperarUrlContiene('/mi-cuenta');
        $this->driver->get($this->baseUrl . '/admin/usuarios');
        $this->esperar()->until(fn () => str_contains($this->driver->getPageSource(), '403'));
        $this->assertStringContainsString('403', $this->driver->getPageSource());
    }

    public function testCerrarSesionImpideVolverAlPanel(): void
    {
        $this->login($this->adminCorreo, $this->adminPassword);
        $this->esperarUrlContiene('/admin/usuarios');
        $this->driver->get($this->baseUrl . '/panel');
        $this->esperarUrlContiene('/admin/usuarios');
        $this->driver->get($this->baseUrl . '/panel');
        $this->esperar()->until(fn () => $this->driver->findElements(WebDriverBy::cssSelector("form[action$='/logout'] button[type='submit']")) !== []);
        $this->clic("form[action$='/logout'] button[type='submit']");
        $this->esperarUrlContiene('/login');
        $this->driver->get($this->baseUrl . '/panel');
        $this->esperarUrlContiene('/login');
        $this->assertStringContainsString('/login', $this->driver->getCurrentURL());
    }
}
