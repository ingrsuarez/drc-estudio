# DRC Estudio

Plataforma multi-tenant para el estudio contable: conecta ERPs (Labit/Laravel, Bejerman, Tango) y ARCA, normaliza datos y vende tableros a medida por cliente.

## Stack

- Laravel 13 + Livewire (Breeze)
- Spatie Permission (roles / entitlements)
- PostgreSQL (producción)
- Redis (queues/cache en VPS)
- Deploy: VPS Ubuntu propio — ver [docs/deploy-ubuntu-vps.md](docs/deploy-ubuntu-vps.md)

## Roles

| Rol | Uso |
|-----|-----|
| `super_admin` | Estudio: clientes, tableros, entitlements |
| `analyst` | Estudio: operar clientes y tableros |
| `client_admin` | Usuario del cliente |
| `client_viewer` | Solo lectura de tableros asignados |

## Arranque local

```bash
composer install
cp .env.example .env
php artisan key:generate
# Desarrollo: sqlite por defecto en .env.example
# Producción: DB_CONNECTION=pgsql
php artisan migrate --seed
npm install && npm run build
php artisan serve
```

Usuarios demo (password: `password`):

- Estudio: `admin@drc-estudio.test`
- Cliente: `cliente@demo.test`

## Fases

1. Plataforma + auth + clientes + entitlements + shell de tableros (**actual**)
2. Warehouse sync + conector Labit
3. Bejerman + Tango
4. ARCA + plantilla Impuestos + editor de widgets

## Agentes

Las reglas y el ciclo de trabajo de los agentes están en [`.agents/`](.agents/), en particular [`.agents/AgenteProgramador/AGENTE_WORKFLOW.md`](.agents/AgenteProgramador/AGENTE_WORKFLOW.md). La cola de prompts vive en `agent-bootstrap/prompts/`. La rama de integración es `main`.
