## Laravel Boost Usage Restrictions

- Do not call Laravel Boost MCP tools unnecessarily.
- Do not fetch complete application information for every task.
- Do not inspect the entire database schema.
- Inspect only relevant tables and relationships.
- Do not read complete application logs.
- Read only relevant errors when troubleshooting.
- Do not search Laravel documentation for basic Laravel functionality.
- Use Search Docs only when API/version-specific information is needed.
- Avoid unnecessary Tinker executions.
- Prefer inspecting existing source code over repeated MCP calls.

## Command Execution Restrictions

### Composer
- Never run composer update automatically.
- Never run composer install unless explicitly requested.
- Never run composer require without approval.
- Do not modify composer.json or composer.lock unless requested.

### NPM
- Never run npm install or npm update automatically.
- Never modify package.json or package-lock.json unless requested.
- Do not run npm run build after every frontend change.
- Assume the Vite development server is already running.
- Run npm run build only when explicitly requested.

### Artisan
- Do not run migrations automatically.
- Do not run seeders automatically.
- Do not run optimize:clear automatically.
- Do not run unnecessary Artisan commands.

### General
- Do not execute dependency installation or update commands without approval.
- Avoid repeating commands that have already completed successfully.
- Ask before executing commands that modify dependencies or production data.