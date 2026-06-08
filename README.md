# Wallet & Order Processing System

## Prerequisites

Before running the project, ensure the following are installed:

Docker
Docker Compose

## Verify installation:

docker --version
docker compose version

## Start Application

# Build and start containers:

docker-compose down
docker-compose up -d --build

or

docker compose down
docker compose up -d --build


# Enter Application Container
docker exec -it fintech_app bash

# Verify Application

Inside container:

php artisan about

# Queue Worker

Start queue worker:

php artisan queue:work

# Application URL
http://localhost

or

http://localhost:8080

depending on docker-compose port mapping.

# Default Admin Credentials
Email: 'admin@test.com' 
Password: 'password'

# Stop Containers
docker-compose down

# Rebuild Containers
docker-compose down
docker-compose up -d --build

-------------------------------------------------------------------------------------------

## Project Structure
project/
├── app/
│   ├── app/
│   ├── bootstrap/
│   ├── config/
│   ├── database/
│   ├── routes/
│   ├── tests/
│   └── ...
│
├── docker/
│   ├── nginx/
│   │   └── default.conf
│   └── php/
│       ├── Dockerfile
│       └── init.sh
│
└── docker-compose.yml

## Overview

A fintech-style wallet system built with Laravel.

Features:

- User Authentication
- Wallet Topup
- Wallet Ledger
- Product Catalog
- Order Placement
- Withdrawal Requests
- Admin Approval/Rejection
- Queue Based Withdrawal Processing
- Idempotency Support
- Concurrency Handling
- Row Level Locking
- Retry Mechanism
- Dockerized Environment

---

## Architecture

- Laravel 13
- MySQL 8
- Redis
- Laravel Queue
- Sanctum Authentication
- Docker

---

## Security

Implemented:

- Request Validation
- API Key Verification
- Sanctum Authentication
- Rate Limiting
- SQL Injection Protection
- Idempotency Keys

---

## Concurrency Handling

### Wallet Operations

# Wallet & Order Processing System

## Overview

A fintech-style wallet system built with Laravel.

Features:

- User Authentication
- Wallet Topup
- Wallet Ledger
- Product Catalog
- Order Placement
- Withdrawal Requests
- Admin Approval/Rejection
- Queue Based Withdrawal Processing
- Idempotency Support
- Concurrency Handling
- Row Level Locking
- Retry Mechanism
- Dockerized Environment

---

## Architecture

- Laravel 13
- MySQL 8
- Redis
- Laravel Queue
- Sanctum Authentication
- Docker

---

## Security

Implemented:

- Request Validation
- API Key Verification
- Sanctum Authentication
- Rate Limiting
- SQL Injection Protection
- Idempotency Keys

---

## Concurrency Handling

### Wallet Operations

Uses:

```php
lockForUpdate()

to prevent:

- Double spending
- Race conditions
- Simultaneous balance updates

Orders

Locks:

- Wallet row
- Product rows

before payment processing.

Withdrawals

Locks:

- Withdrawal record
- Wallet record

during processing.

Idempotency
Supported APIs:

- Wallet Topup
- Create Order
- Withdrawal Request

Header: Idempotency-Key: UUID
Duplicate requests return existing response.

Retry Strategy
Withdrawal Job:

public int $tries = 3;

Failed jobs:

- Retry automatically
- Mark withdrawal FAILED after retries exhausted

Database Indexing

Implemented:

Wallets
- user_id UNIQUE

Wallet Ledgers
- user_id
- created_at
- reference_type
- reference_id

Orders
-user_id

Withdrawals
- status
- created_at

Idempotency Keys
- idempotency_key UNIQUE
- user_id