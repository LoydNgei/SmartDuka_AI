# SmartDuka AI 🏪

> AI-powered retail assistant for small African shops via SMS/WhatsApp

[![Laravel](https://img.shields.io/badge/Laravel-12-FF2D20?style=flat-square&logo=laravel)](https://laravel.com)
[![PHP](https://img.shields.io/badge/PHP-8.2+-777BB4?style=flat-square&logo=php)](https://php.net)
[![Docker](https://img.shields.io/badge/Docker-Ready-2496ED?style=flat-square&logo=docker)](https://docker.com)

SmartDuka helps small shop owners (dukas) manage inventory, track sales, and get AI-powered insights — all via SMS. No apps, no dashboards, no training required.

## 🎯 The Problem

Most small African shops:
- Don't use POS systems
- Track stock mentally or in notebooks
- Run out of fast-moving items
- Don't know what sells best

But they all have phones with SMS!

## 💡 The Solution

Turn Africa's Talking APIs into a natural-language retail system:

```
📱 "Sold 3 packets of milk"
📱 "How much stock do I have?"
📱 "What should I restock tomorrow?"
```

SmartDuka:
- ✅ Updates inventory
- ✅ Tracks sales
- ✅ Uses AI to give advice
- ✅ Sends low-stock alerts automatically

## 🏗️ Architecture

```
┌─────────────────┐     ┌──────────────────┐     ┌─────────────────┐
│   Shop Owner    │────▶│ Africa's Talking │────▶│   SmartDuka     │
│     (SMS)       │     │       API        │     │   Laravel API   │
└─────────────────┘     └──────────────────┘     └─────────────────┘
                                                          │
                              ┌───────────────────────────┼───────────────────────────┐
                              │                           ▼                           │
                              │  ┌──────────────────────────────────────────────────┐ │
                              │  │              MessageOrchestrator                 │ │
                              │  └──────────────────────────────────────────────────┘ │
                              │         │           │           │           │         │
                              │  ┌──────┴──┐ ┌──────┴──┐ ┌──────┴──┐ ┌──────┴──────┐ │
                              │  │   AI    │ │  Shop   │ │  Inv    │ │   Insight   │ │
                              │  │ Parser  │ │ Service │ │ Service │ │   Service   │ │
                              │  └─────────┘ └─────────┘ └─────────┘ └─────────────┘ │
                              └─────────────────────────────────────────────────────┘
```

## 🚀 Quick Start

### Prerequisites

- PHP 8.2+
- Composer
- SQLite (default) or MySQL
- [Africa's Talking Account](https://account.africastalking.com/)
- [OpenAI API Key](https://platform.openai.com/api-keys) (optional, for advanced AI)

### Installation

```bash
# Clone the repository
git clone https://github.com/your-username/smartduka-ai.git
cd smartduka-ai

# Install dependencies
composer install

# Setup environment
cp .env.example .env
php artisan key:generate

# Configure your API keys in .env
# OPENAI_API_KEY=sk-...
# AT_USERNAME=sandbox
# AT_API_KEY=your-key

# Run migrations
php artisan migrate

# Start the server
php artisan serve
```

### Using Docker

```bash
# Start all services
docker-compose up -d

# Run migrations
docker-compose exec app php artisan migrate

# View logs
docker-compose logs -f
```

## 📱 Demo Flow

### 1️⃣ Register Shop
```sms
START SMARTDUKA Mama Jane Kiosk
```
→ *Welcome to SmartDuka, Mama Jane Kiosk! Your shop is registered.*

### 2️⃣ Add Stock
```sms
Add 50 loaves of bread
```
→ *Restock recorded: 50 Bread. Stock: 50 units*

### 3️⃣ Record Sales
```sms
Sold 3 loaves of bread
```
→ *Sale recorded: 3 Bread. Stock: 47 units*

### 4️⃣ Check Stock
```sms
Stock
```
→ *📦 Stock Summary: Bread: 47 units ✅*

### 5️⃣ Get Insights
```sms
What sold most today?
```
→ *📊 Today's Sales Summary: 🏆 Top seller: Bread (3 units)*

### 6️⃣ Automatic Alerts
```sms
⚠️ Low stock alert: Bread is below 5 units!
```

## 🔗 API Endpoints

| Endpoint | Method | Description |
|----------|--------|-------------|
| `/api/sms/callback` | POST | Africa's Talking SMS webhook |
| `/api/sms/callback/sync` | POST | Sync endpoint for testing |
| `/api/sms/delivery` | POST | Delivery report webhook |
| `/api/health` | GET | Health check endpoint |

## 🧠 AI Intent Parsing

SmartDuka uses a hybrid approach:

1. **Rule-based parsing** (fast, free) for common patterns
2. **OpenAI fallback** for complex/ambiguous messages

Supported intents:
- `register_shop` - Register a new shop
- `record_sale` - Record a sale
- `restock` - Add stock
- `check_stock` - Check inventory
- `get_insights` - Sales analytics
- `help` - Get help

## 🧪 Testing

```bash
# Run all tests
php artisan test

# Run specific test suite
php artisan test --testsuite=Feature
php artisan test --testsuite=Unit
```

## 📁 Project Structure

```
app/
├── Http/Controllers/
│   └── SmsWebhookController.php    # SMS webhook handler
├── Jobs/
│   ├── ProcessInboundSms.php       # Async SMS processing
│   └── SendLowStockAlerts.php      # Scheduled alerts
├── Models/
│   ├── Shop.php                    # Shop model
│   ├── Product.php                 # Product model
│   └── InventoryLedger.php         # Transaction ledger
└── Services/
    ├── AIParserService.php         # NLU parsing
    ├── InventoryService.php        # Stock management
    ├── MessageOrchestrator.php     # Message routing
    ├── SalesInsightService.php     # Analytics
    ├── ShopService.php             # Shop management
    └── SmsService.php              # AT SMS integration
```

## 🌍 Africa's Talking Setup

1. Create an account at [Africa's Talking](https://account.africastalking.com/)
2. Get your API key from the dashboard
3. Configure your shortcode
4. Set the SMS callback URL to: `https://your-domain.com/api/sms/callback`

For sandbox testing, use the [AT Simulator](https://simulator.africastalking.com/).

## 🔒 Environment Variables

```env
# OpenAI (optional)
OPENAI_API_KEY=sk-...
OPENAI_MODEL=gpt-4o-mini

# Africa's Talking
AT_USERNAME=sandbox
AT_API_KEY=your-api-key
AT_SHORTCODE=12345
AT_ENV=sandbox
```

## 🤝 Contributing

Contributions are welcome! Please feel free to submit a Pull Request.

## 📄 License

This project is open-sourced software licensed under the [MIT license](LICENSE).

---

Built with ❤️ for Africa's Talking Hackathon
