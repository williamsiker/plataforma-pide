# Plataforma PIDE

Este repositorio contiene el backend en Laravel y el frontend en Vue para la plataforma PIDE.

## Pruebas automatizadas

Para ejecutar las pruebas del frontend que validan los clientes API y los flujos de publicador/administrador/consumidor:

```bash
npm install --prefix frontend
npm test --prefix frontend
```

Para las pruebas de Laravel se necesita instalar las dependencias del backend. En entornos sin acceso a GitHub se puede interrumpir `composer install` cuando solicite un token; en una máquina con acceso completo basta con ejecutar:

```bash
cd backend
composer install
php artisan test
```

Las suites de Laravel cubren el ciclo completo de solicitud, aprobación, publicación y consumo de servicios, además de verificar que las rutas protegidas respondan con `401` cuando no hay usuarios autenticados.
