<?php

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

function correoSesionProyecto(): string
{
    return strtolower(trim((string) ($_SESSION['user']['email'] ?? $_SESSION['email'] ?? '')));
}

function esLiderSesionProyecto(): bool
{
    return (string) ($_SESSION['tipo'] ?? '') === '0';
}

function correosPropietariosCompartidos(string $correo): array
{
    static $propietariosPorCorreo = null;

    if ($propietariosPorCorreo === null) {
        $rutaUsuarios = __DIR__ . '/../data/usuarios.json';
        $contenido = is_readable($rutaUsuarios) ? file_get_contents($rutaUsuarios) : false;
        $usuarios = $contenido !== false ? json_decode($contenido, true) : [];
        $propietariosPorCorreo = [];

        if (is_array($usuarios)) {
            foreach ($usuarios as $usuario) {
                if (!is_array($usuario) || !isset($usuario['email'])) {
                    continue;
                }

                $propietariosPorCorreo[strtolower(trim((string) $usuario['email']))] = array_values(array_filter(
                    array_map(
                        static fn ($propietario) => strtolower(trim((string) $propietario)),
                        is_array($usuario['shared_by'] ?? null) ? $usuario['shared_by'] : []
                    )
                ));
            }
        }
    }

    return $propietariosPorCorreo[strtolower(trim($correo))] ?? [];
}

function proyectoPerteneceASesion(array $proyecto): bool
{
    $correoSesion = correoSesionProyecto();
    $correoPropietario = strtolower(trim((string) ($proyecto['owner_email'] ?? '')));

    return $correoSesion !== '' && $correoPropietario !== '' && $correoSesion === $correoPropietario;
}

function proyectoVisibleParaSesion(array $proyecto): bool
{
    $correoSesion = correoSesionProyecto();
    $correoPropietario = strtolower(trim((string) ($proyecto['owner_email'] ?? '')));

    if ($correoSesion === '' || $correoPropietario === '') {
        return false;
    }

    return $correoSesion === $correoPropietario
        || in_array($correoPropietario, correosPropietariosCompartidos($correoSesion), true);
}

function proyectoEditableParaSesion(array $proyecto): bool
{
    return esLiderSesionProyecto() && proyectoVisibleParaSesion($proyecto);
}

function filtrarProyectosVisibles(array $proyectos): array
{
    return array_values(array_filter(
        $proyectos,
        static fn ($proyecto) => is_array($proyecto) && proyectoVisibleParaSesion($proyecto)
    ));
}

function filtrarProyectosEditables(array $proyectos): array
{
    return array_values(array_filter(
        $proyectos,
        static fn ($proyecto) => is_array($proyecto) && proyectoEditableParaSesion($proyecto)
    ));
}

function filtrarProyectosPropios(array $proyectos): array
{
    return array_values(array_filter(
        $proyectos,
        static fn ($proyecto) => is_array($proyecto) && proyectoPerteneceASesion($proyecto)
    ));
}
