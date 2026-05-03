# Risk Scoring Engine

A Symfony-based application for real-time risk assessment of financial transactions. This engine evaluates transactions against configurable rules to determine risk levels and make automated decisions. Its purpose is to mimic SEON's logic: accepts transaction data, evaluates risk signals via configurable rules, returns a score, and processes decisions asynchronously with idempotency. The parameters can be configured via the .env file

## Features

- **Real-time Transaction Scoring**: Asynchronous processing of transactions using Symfony Messenger
- **Configurable Risk Rules**: Pluggable rule system with weighted scoring
- **Idempotent Processing**: Prevents duplicate processing with idempotency keys
- **Audit Logging**: Comprehensive logging of all risk decisions
- **RESTful API**: Simple HTTP API for transaction submission and status checking
- **mySQL Database**: Robust data persistence with Doctrine ORM

## Current Rules

- **Velocity Rule** (Weight: 30%): Monitors transaction frequency by email and IP address within the last hour
- **Email Reputation Rule** (Weight: 25%): Checks for disposable email domains and suspicious patterns

## Requirements

- PHP >= 8.4
- mySQL
- Composer
- Symfony CLI (optional, for development)

## Architecture
```txt
POST /api/transactions
    │
    ├─► Idempotency check (Redis, 24hr TTL)
    │
    ▼
[TransactionController]
    │
    ├─► Validate
    ├─► Store as "pending" in PostgreSQL
    ├─► Dispatch to async queue
    │
    ▼
[Redis Queue]
    │
    ▼
[Worker - retry up to 3x with backoff]
    │
    ├─► Rule #1: Email reputation (mock)
    ├─► Rule #2: IP reputation (mock)  
    ├─► Rule #3: Device fingerprint (mock)
    ├─► Rule #4: Velocity (txns in last hour)
    │
    ▼
[Calculate risk score 0-100]
    │
    ├─► Score < 30 → APPROVE
    ├─► Score 30-70 → REVIEW (manual review queue)
    └─► Score > 70 → REJECT
    │
    ▼
[Update transaction status + audit log]
    │
    ▼
[Webhook callback to merchant (if configured)]
```

## Installation

1. **Clone the repository**:
   ```bash
   git clone <repository-url>
   cd risk-scoring-engine
   ```

2. **Install dependencies**:
   ```bash
   composer install
   ```

3. **Set up environment variables**:
   Copy `.env` and configure your database connection:
   ```bash
   cp .env .env.local
   ```
   Edit `.env.local` with your database credentials.

4. **Start the database** (using Docker Compose):
   ```bash
   docker-compose up -d
   ```

5. **Run database migrations**:
   ```bash
   php bin/console doctrine:migrations:migrate
   ```

6. **Load fixtures** (optional):
   ```bash
   php bin/console doctrine:fixtures:load
   ```

7. **Start the Symfony server**:
   ```bash
   symfony server:start
   ```
   Or use PHP's built-in server:
   ```bash
   php -S localhost:8000 -t public
   ```
8. **Start the consumer in a separate tab**
   ```bash
   php bin/console messenger:consume async -vv
   ```
## Usage

### Submit a Transaction

Send a POST request to `/api/transactions` with the following JSON payload:

```json
{
  "amount": 100.50,
  "currency": "USD",
  "email": "user@example.com",
  "ip_address": "192.168.1.1",
  "device_fingerprint": "optional-device-id"
}
```

Include the `Idempotency-Key` header for duplicate prevention.

**Example using curl**:
```bash
curl -X POST http://localhost:8000/api/transactions \
  -H "Content-Type: application/json" \
  -H "Idempotency-Key: unique-key-123" \
  -d '{
    "amount": 100.50,
    "currency": "USD",
    "email": "user@example.com",
    "ip_address": "192.168.1.1"
  }'
```

### Check Transaction Status

GET `/api/transactions/{uuid}` to retrieve the transaction details and risk score.

**Response**:
```json
{
  "uuid": "transaction-uuid",
  "amount": 100.50,
  "currency": "USD",
  "email": "user@example.com",
  "ip_address": "192.168.1.1",
  "status": "processed",
  "risk_score": 15,
  "risk_level": "low",
  "created_at": "2024-01-01T12:00:00+00:00",
  "processed_at": "2024-01-01T12:00:05+00:00"
}
```

## Risk Scoring Logic

- **Score Range**: 0-100 (higher = riskier)
- **Decision Thresholds** (configurable):
  - Low risk (< 20): Approve
  - Medium risk (20-50): Review
  - High risk (> 50): Reject

## Configuration

Risk thresholds can be configured in `src/Service/RiskConfiguration.php`.

## Testing

Run the test suite:
```bash
php bin/phpunit
```

## Development

- **Code Style**: Follow PSR-12 standards
- **Static Analysis**: Run PHPStan with `composer phpstan`
- **Migrations**: Use Doctrine migrations for database schema changes

## Architecture

- **Controllers**: Handle HTTP requests and responses
- **Entities**: Doctrine ORM entities for data persistence
- **Services**: Business logic and risk scoring engine
- **Rules**: Individual risk evaluation rules
- **Message Handlers**: Asynchronous processing with Symfony Messenger
- **Repositories**: Data access layer

## Contributing

1. Fork the repository
2. Create a feature branch
3. Add tests for new functionality
4. Ensure all tests pass
5. Submit a pull request
