# Agenda Saúde

Plataforma de agendamento para consultas de saúde e sessões com consultores de negócios.

## Stack

- Backend: PHP 8.1+ (API REST + PostgreSQL)
- Frontend: React + Vite

A extensão `pdo_pgsql` precisa estar habilitada no PHP.

## Banco de dados

Suba o PostgreSQL (Docker) e copie o arquivo de ambiente:

```bash
docker compose up -d
copy backend\.env.example backend\.env
```

Ajuste `backend/.env` se o host, a porta ou as credenciais forem diferentes. Na primeira requisição a API cria as tabelas e os dados de demonstração.

## Como executar

Em um terminal:

```bash
cd backend
php -S 127.0.0.1:8080 -t public public/router.php
```

Em outro terminal:

```bash
cd frontend
npm install
npm run dev
```

Abra http://localhost:5173

## Contas de demonstração

Senha de todas: `senha123`

| Perfil | E-mail |
| --- | --- |
| Paciente | [email protected] |
| Saúde | [email protected] |
| Consultoria | [email protected] |

## Fluxos

- Paciente: busca perfis, escolhe horário, confirma consulta, paga, mantém prontuário e configura lembretes (e-mail, SMS e push).
- Prestador: agenda, gestão de clientes e pagamentos.

O envio de lembretes pode ser disparado em **Lembretes → Enviar lembretes pendentes** (ou `POST /api/reminders/dispatch`). Em produção, coloque isso em um cron.
