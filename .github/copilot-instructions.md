# Guía para agentes AI en panas-landing

## Arquitectura general
- Proyecto de landing page con integración multi-blockchain, APIs de IA, dashboard, pagos y analytics.
- Frontend: React/Next.js (`package.json`, `pages/`, `components/` si existen).
- Backend: API externa en https://panas-landing-backend.herokuapp.com (ver documentación en `/docs`).
- Base de datos: PostgreSQL (gestionada por el backend).
- Despliegue: Vercel y/o GitHub Pages. Para despliegue manual, usa `./scripts/master-deploy.sh`.

## Flujos críticos de desarrollo
- Instala dependencias con `npm install`.
- Copia variables de entorno: `cp .env.example .env`.
- Inicia desarrollo local: `npm run dev`.
- Para despliegue completo, ejecuta: `./scripts/master-deploy.sh`.
- Las credenciales y variables sensibles deben configurarse en `.env`.

## Convenciones y patrones
- El frontend sigue patrones estándar de React/Next.js.
- El backend no está en este repo, pero la comunicación es vía API REST documentada.
- Los scripts de despliegue están en `scripts/`.
- Los tests y monitoreo se mencionan en el README, pero no hay carpetas dedicadas visibles.

## Integraciones y dependencias
- APIs de IA: OpenAI, HuggingFace (HF).
- Blockchain: integración multi-chain (detalles en componentes específicos).
- Analytics y pagos: módulos integrados en el frontend.

## Ejemplo de flujo de trabajo
1. Clona el repo y ejecuta `npm install`.
2. Configura `.env` según el ejemplo.
3. Desarrolla en local con `npm run dev`.
4. Para producción, usa el script de despliegue.

## Archivos clave
- `package.json`: dependencias y scripts.
- `README.md`: visión general y pasos principales.
- `scripts/master-deploy.sh`: despliegue automatizado.
- `.env.example`: variables de entorno requeridas.

## Notas
- El backend y la base de datos no están en este repo, pero son esenciales para la funcionalidad.
- Consulta la documentación de la API para endpoints y ejemplos.
- Sigue los pasos del README para configuración y despliegue.
